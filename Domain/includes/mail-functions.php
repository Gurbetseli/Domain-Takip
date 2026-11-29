<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// PHPMailer autoload - composer kullanmıyorsak manuel yükle
require_once dirname(__DIR__) . '/vendor/PHPMailer/src/Exception.php';
require_once dirname(__DIR__) . '/vendor/PHPMailer/src/PHPMailer.php';
require_once dirname(__DIR__) . '/vendor/PHPMailer/src/SMTP.php';

// Mail ayarlarını al
function getMailSettings($db) {
    $stmt = $db->query("SELECT * FROM mail_settings WHERE enabled = 1 LIMIT 1");
    return $stmt->fetch();
}

function getTelegramSettings($db, int $userId): ?array {
    $stmt = $db->prepare('SELECT telegram_enabled, telegram_bot_token, telegram_chat_id FROM telegram_user_settings WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function sendTelegramMessage(string $message, $db, int $userId): array {
    $settings = getTelegramSettings($db, $userId);
    if (!$settings || empty($settings['telegram_enabled'])) {
        return ['success' => false, 'error' => 'Telegram bildirimleri etkin değil.'];
    }

    $token = trim((string)($settings['telegram_bot_token'] ?? ''));
    $chatId = trim((string)($settings['telegram_chat_id'] ?? ''));
    if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)
        || (!preg_match('/^-?\d+$/', $chatId) && !preg_match('/^@[A-Za-z0-9_]{5,}$/', $chatId))) {
        return ['success' => false, 'error' => 'Bot tokenı veya sohbet kimliği geçersiz.'];
    }
    if (!function_exists('curl_init')) {
        return ['success' => false, 'error' => 'Sunucuda PHP cURL eklentisi etkin değil.'];
    }

    $payload = json_encode(
        ['chat_id' => $chatId, 'text' => $message],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($payload === false) {
        return ['success' => false, 'error' => 'Telegram mesajı hazırlanamadı.'];
    }

    $curl = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        error_log('Telegram API connection failed: ' . $curlError);
        return ['success' => false, 'error' => 'Telegram servisine bağlanılamadı. Sunucu loglarını kontrol edin.'];
    }

    $result = json_decode($response, true);
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($result) || empty($result['ok'])) {
        $description = is_array($result) ? (string)($result['description'] ?? '') : '';
        error_log('Telegram API rejected a notification (HTTP ' . $httpCode . '): ' . $description);
        return ['success' => false, 'error' => $description !== '' ? $description : 'Telegram mesajı kabul etmedi.'];
    }

    return ['success' => true, 'error' => null];
}

function fetchTelegramLatestChatId($db, int $userId): array {
    $settings = getTelegramSettings($db, $userId);
    $token = trim((string)($settings['telegram_bot_token'] ?? ''));
    if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) {
        return ['success' => false, 'error' => 'Önce geçerli bot tokenını kaydedin.'];
    }
    if (!function_exists('curl_init')) {
        return ['success' => false, 'error' => 'Sunucuda PHP cURL eklentisi etkin değil.'];
    }

    $curl = curl_init('https://api.telegram.org/bot' . $token . '/getUpdates?limit=100');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        error_log('Telegram getUpdates connection failed: ' . $curlError);
        return ['success' => false, 'error' => 'Telegram servisine bağlanılamadı.'];
    }
    $result = json_decode($response, true);
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($result) || empty($result['ok'])) {
        return ['success' => false, 'error' => is_array($result) ? (string)($result['description'] ?? 'Telegram yanıtı geçersiz.') : 'Telegram yanıtı okunamadı.'];
    }

    foreach (array_reverse($result['result'] ?? []) as $update) {
        foreach (['message', 'edited_message', 'channel_post', 'edited_channel_post'] as $key) {
            if (isset($update[$key]['chat']['id'])) {
                return ['success' => true, 'chat_id' => (string)$update[$key]['chat']['id']];
            }
        }
    }

    return ['success' => false, 'error' => 'Sohbet bulunamadı. Telegram’da botunuza /start gönderip tekrar deneyin.'];
}

function sendTelegramExpiryNotification(string $type, int $entityId, int $daysRemaining, string $message, $db, int $userId, bool $isTest = false): bool {
    $settings = getTelegramSettings($db, $userId);
    if (!$settings || empty($settings['telegram_enabled'])) {
        return false;
    }

    if (!$isTest) {
        $stmt = $db->prepare("SELECT id FROM telegram_logs WHERE notification_type = ? AND entity_id = ? AND days_remaining = ? AND notified_on = CURDATE() AND status = 'sent' LIMIT 1");
        $stmt->execute([$type, $entityId, $daysRemaining]);
        if ($stmt->fetch()) {
            return false;
        }
    }

    $result = sendTelegramMessage($message, $db, $userId);
    if (!$isTest) {
        $stmt = $db->prepare("INSERT INTO telegram_logs (notification_type, entity_id, days_remaining, notified_on, status, error_message) VALUES (?, ?, ?, CURDATE(), ?, ?) ON DUPLICATE KEY UPDATE sent_at = CURRENT_TIMESTAMP, status = VALUES(status), error_message = VALUES(error_message)");
        $stmt->execute([$type, $entityId, $daysRemaining, $result['success'] ? 'sent' : 'failed', $result['error']]);
    }

    return $result['success'];
}

// Mail gönder
function sendMail($subject, $body, $db) {
    $settings = getMailSettings($db);
    
    if (!$settings) {
        return ['success' => false, 'error' => 'Mail ayarları bulunamadı'];
    }
    
    $mail = new PHPMailer(true);
    
    try {
        // Sunucu ayarları
        $mail->isSMTP();
        $mail->Host       = $settings['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $settings['smtp_username'];
        $mail->Password   = $settings['smtp_password'];
        $mail->SMTPSecure = $settings['smtp_secure'];
        $mail->Port       = $settings['smtp_port'];
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 20;
        $mail->Timelimit  = 60;
        
        // Alıcılar
        $mail->setFrom($settings['from_email'], $settings['from_name']);
        $mail->addAddress($settings['to_email']);
        
        // İçerik
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        
        $mail->send();
        return ['success' => true];
        
    } catch (Exception $e) {
        $error = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
        error_log('SMTP delivery failed: ' . $error);
        return ['success' => false, 'error' => $error];
    }
}

// Domain için bildirim maili gönder
function sendDomainExpiryNotification($domain, $daysRemaining, $db) {
    // Mail kanalı mevcut günlük tekrar davranışını korur; Telegram ayrı loglanır.
    $stmt = $db->prepare("
        SELECT id FROM mail_logs 
        WHERE domain_id = ? 
        AND days_remaining = ? 
        AND DATE(sent_at) = CURDATE()
    ");
    $stmt->execute([$domain['id'], $daysRemaining]);
    $mailAlreadyLogged = (bool)$stmt->fetch();
    
    // Mail içeriği hazırla
    $subject = "⚠️ Domain Süresi Uyarısı: {$domain['domain_name']} - {$daysRemaining} Gün Kaldı!";
    
    $statusColor = getStatusColor($daysRemaining);
    $statusText = getStatusText($daysRemaining);
    
    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
            .alert { padding: 15px; border-radius: 5px; margin: 20px 0; }
            .alert-danger { background: #fee; color: #c33; border: 1px solid #fcc; }
            .alert-warning { background: #ffeaa7; color: #856404; border: 1px solid #ffeaa7; }
            .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .info-table td { padding: 10px; border-bottom: 1px solid #eee; }
            .info-table td:first-child { font-weight: bold; width: 150px; }
            .button { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2 style='margin: 0; color: #333;'>🌐 Domain Süresi Bildirimi</h2>
            </div>
            
            <div class='alert " . ($daysRemaining <= 7 ? 'alert-danger' : 'alert-warning') . "'>
                <strong>Dikkat!</strong> Aşağıdaki domainin süresi dolmak üzere:
            </div>
            
            <table class='info-table'>
                <tr>
                    <td>Domain Adı:</td>
                    <td><strong>{$domain['domain_name']}</strong></td>
                </tr>
                <tr>
                    <td>Kalan Süre:</td>
                    <td><strong style='color: " . ($daysRemaining <= 7 ? '#c33' : '#856404') . ";'>{$statusText}</strong></td>
                </tr>
                <tr>
                    <td>Bitiş Tarihi:</td>
                    <td>" . date('d.m.Y', strtotime($domain['expiry_date'])) . "</td>
                </tr>
                <tr>
                    <td>Kayıt Firması:</td>
                    <td>" . ($domain['registrar'] ?: 'Bilinmiyor') . "</td>
                </tr>
            </table>
            
            <p>Domain sürenizin dolmasına <strong>{$daysRemaining} gün</strong> kaldı. Lütfen yenileme işlemini zamanında yapınız.</p>
            
            <center>
                <a href='https://tasrimlarim.site/domain/' class='button'>Panele Git</a>
            </center>
            
            <div class='footer'>
                <p>Bu mail Domain Takip Sistemi tarafından otomatik olarak gönderilmiştir.</p>
                <p>Bildirim ayarlarını yönetim panelinden değiştirebilirsiniz.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $mailSent = false;
    if (!$mailAlreadyLogged && getMailSettings($db)) {
        $result = sendMail($subject, $body, $db);
        $mailSent = $result['success'];
        $stmt = $db->prepare("INSERT INTO mail_logs (domain_id, days_remaining, status, error_message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$domain['id'], $daysRemaining, $mailSent ? 'sent' : 'failed', $result['error'] ?? null]);
    }

    $telegramText = "⚠️ Domain süre uyarısı\nDomain: {$domain['domain_name']}\nKalan süre: {$daysRemaining} gün\nBitiş: " . date('d.m.Y', strtotime($domain['expiry_date']));
    $telegramSent = sendTelegramExpiryNotification('domain', (int)$domain['id'], (int)$daysRemaining, $telegramText, $db, (int)$domain['owner_user_id']);

    return $mailSent || $telegramSent;
}

// Tüm domainler için bildirimleri kontrol et
function checkAndSendNotifications($db) {
    $settings = $db->query("SELECT notification_days, enabled FROM mail_settings ORDER BY id ASC LIMIT 1")->fetch() ?: ['notification_days' => '30,15,7,5,4,3,2,1', 'enabled' => 0];
    $telegramEnabled = (int)$db->query('SELECT COUNT(*) FROM telegram_user_settings WHERE telegram_enabled = 1')->fetchColumn() > 0;
    if (!$settings || (empty($settings['enabled']) && !$telegramEnabled)) {
        return ['success' => false, 'error' => 'Mail ve Telegram bildirimleri devre dışı veya yapılandırılmamış'];
    }
    
    // Bildirim günlerini al
    $notificationDays = explode(',', $settings['notification_days']);
    $notificationDays = array_map('intval', $notificationDays);
    
    // Süresi yaklaşan domainleri al
    $stmt = $db->query("
        SELECT * FROM domains 
        WHERE expiry_date IS NOT NULL 
        AND expiry_date > CURDATE()
        AND DATEDIFF(expiry_date, CURDATE()) <= 30
    ");
    
    $domains = $stmt->fetchAll();
    $sentCount = 0;
    
    foreach ($domains as $domain) {
        $daysRemaining = calculateDaysRemaining($domain['expiry_date']);
        
        // Bu gün bildirim gönderilmeli mi?
        if (in_array($daysRemaining, $notificationDays)) {
            if (sendDomainExpiryNotification($domain, $daysRemaining, $db)) {
                $sentCount++;
            }
        }
    }
    
    return ['success' => true, 'sent' => $sentCount];
}

// Yeni domain eklendiğinde kontrol et
function checkNewDomainExpiry($domainId, $db) {
    $stmt = $db->prepare("SELECT * FROM domains WHERE id = ?");
    $stmt->execute([$domainId]);
    $domain = $stmt->fetch();
    
    if (!$domain || !$domain['expiry_date']) {
        return false;
    }
    
    $daysRemaining = calculateDaysRemaining($domain['expiry_date']);
    
    // 7 gün veya daha az kaldıysa hemen bildirim gönder
    if ($daysRemaining <= 7 && $daysRemaining >= 0) {
        return sendDomainExpiryNotification($domain, $daysRemaining, $db);
    }
    
    return false;
}

// Hosting için bildirim maili gönder
function sendHostingExpiryNotification($hosting, $daysRemaining, $db, $isTest = false) {
    $mailAlreadyLogged = false;
    // Mail kanalı mevcut günlük tekrar davranışını korur; Telegram ayrı loglanır.
    if (!$isTest) {
        $stmt = $db->prepare("
            SELECT id FROM hosting_mail_logs 
            WHERE hosting_id = ? 
            AND days_remaining = ? 
            AND DATE(sent_at) = CURDATE()
        ");
        $stmt->execute([$hosting['id'], $daysRemaining]);
        $mailAlreadyLogged = (bool)$stmt->fetch();
    }
    
    // Mail içeriği hazırla
    $subject = "⚠️ Hosting Süresi Uyarısı: {$hosting['hosting_name']} - {$daysRemaining} Gün Kaldı!";
    
    $statusColor = getHostingStatusColor($daysRemaining);
    $statusText = getHostingStatusText($daysRemaining);
    
    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
            .alert { padding: 15px; border-radius: 5px; margin: 20px 0; }
            .alert-danger { background: #fee; color: #c33; border: 1px solid #fcc; }
            .alert-warning { background: #ffeaa7; color: #856404; border: 1px solid #ffeaa7; }
            .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .info-table td { padding: 10px; border-bottom: 1px solid #eee; }
            .info-table td:first-child { font-weight: bold; width: 150px; }
            .button { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2 style='margin: 0; color: #333;'>☁️ Hosting Süresi Bildirimi</h2>
            </div>
            
            <div class='alert " . ($daysRemaining <= 7 ? 'alert-danger' : 'alert-warning') . "'>
                <strong>Dikkat!</strong> Aşağıdaki hostingin süresi dolmak üzere:
            </div>
            
            <table class='info-table'>
                <tr>
                    <td>Müşteri:</td>
                    <td><strong>{$hosting['customer_name']}</strong></td>
                </tr>
                <tr>
                    <td>Hosting Adı:</td>
                    <td><strong>{$hosting['hosting_name']}</strong></td>
                </tr>
                <tr>
                    <td>Kalan Süre:</td>
                    <td><strong style='color: " . ($daysRemaining <= 7 ? '#c33' : '#856404') . ";'>{$statusText}</strong></td>
                </tr>
                <tr>
                    <td>Bitiş Tarihi:</td>
                    <td>" . date('d.m.Y', strtotime($hosting['expiry_date'])) . "</td>
                </tr>
                <tr>
                    <td>Başlangıç Tarihi:</td>
                    <td>" . date('d.m.Y', strtotime($hosting['start_date'])) . "</td>
                </tr>
                <tr>
                    <td>Süre:</td>
                    <td>{$hosting['duration_months']} ay</td>
                </tr>";
    
    if ($hosting['provider']) {
        $body .= "
                <tr>
                    <td>Sağlayıcı:</td>
                    <td>{$hosting['provider']}</td>
                </tr>";
    }
    
    if ($hosting['price']) {
        $body .= "
                <tr>
                    <td>Fiyat:</td>
                    <td>" . number_format($hosting['price'], 2) . " ₺</td>
                </tr>";
    }
    
    if ($hosting['notes']) {
        $body .= "
                <tr>
                    <td>Notlar:</td>
                    <td>{$hosting['notes']}</td>
                </tr>";
    }
    
    $body .= "
            </table>
            
            <p>Hosting sürenizin dolmasına <strong>{$daysRemaining} gün</strong> kaldı. Lütfen yenileme işlemini zamanında yapınız.</p>
            
            <center>
                <a href='https://tasarimlarim.site/domain/admin/hosting-takip.php' class='button'>Hosting Paneline Git</a>
            </center>
            
            <div class='footer'>
                <p>Bu mail Domain Takip Sistemi tarafından otomatik olarak gönderilmiştir.</p>
                <p>Bildirim ayarlarını yönetim panelinden değiştirebilirsiniz.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $mailSent = false;
    if (!$mailAlreadyLogged && getMailSettings($db)) {
        $result = sendMail($subject, $body, $db);
        $mailSent = $result['success'];
        // Test maili değilse log kaydet.
        if (!$isTest) {
        $stmt = $db->prepare("
            INSERT INTO hosting_mail_logs (hosting_id, days_remaining, status, error_message) 
            VALUES (?, ?, ?, ?)
        ");
            $stmt->execute([$hosting['id'], $daysRemaining, $mailSent ? 'sent' : 'failed', $result['error'] ?? null]);
        }
    }

    $telegramSent = false;
    if (!$isTest) {
        $telegramText = "⚠️ Hosting süre uyarısı\nHosting: {$hosting['hosting_name']}\nMüşteri: {$hosting['customer_name']}\nKalan süre: {$daysRemaining} gün\nBitiş: " . date('d.m.Y', strtotime($hosting['expiry_date']));
        $telegramSent = sendTelegramExpiryNotification('hosting', (int)$hosting['id'], (int)$daysRemaining, $telegramText, $db, (int)$hosting['owner_user_id']);
    }

    return $mailSent || $telegramSent;
}

// Tüm hostingler için bildirimleri kontrol et
function checkAndSendHostingNotifications($db) {
    $settings = $db->query("SELECT notification_days, enabled FROM mail_settings ORDER BY id ASC LIMIT 1")->fetch() ?: ['notification_days' => '30,15,7,5,4,3,2,1', 'enabled' => 0];
    $telegramEnabled = (int)$db->query('SELECT COUNT(*) FROM telegram_user_settings WHERE telegram_enabled = 1')->fetchColumn() > 0;
    if (!$settings || (empty($settings['enabled']) && !$telegramEnabled)) {
        return ['success' => false, 'error' => 'Mail ve Telegram bildirimleri devre dışı veya yapılandırılmamış'];
    }
    
    // Bildirim günlerini al
    $notificationDays = explode(',', $settings['notification_days']);
    $notificationDays = array_map('intval', $notificationDays);
    
    // Süresi yaklaşan hostingleri al
    $stmt = $db->query("
        SELECT * FROM hostings 
        WHERE expiry_date IS NOT NULL 
        AND expiry_date > CURDATE()
        AND DATEDIFF(expiry_date, CURDATE()) <= 30
        AND status = 'active'
    ");
    
    $hostings = $stmt->fetchAll();
    $sentCount = 0;
    
    foreach ($hostings as $hosting) {
        $daysRemaining = calculateHostingDaysRemaining($hosting['expiry_date']);
        
        // Bu gün bildirim gönderilmeli mi?
        if (in_array($daysRemaining, $notificationDays)) {
            if (sendHostingExpiryNotification($hosting, $daysRemaining, $db)) {
                $sentCount++;
            }
        }
    }
    
    return ['success' => true, 'sent' => $sentCount];
}

// Yeni hosting eklendiğinde kontrol et
function checkNewHostingExpiry($hostingId, $db) {
    $stmt = $db->prepare("SELECT * FROM hostings WHERE id = ?");
    $stmt->execute([$hostingId]);
    $hosting = $stmt->fetch();
    
    if (!$hosting || !$hosting['expiry_date']) {
        return false;
    }
    
    $daysRemaining = calculateHostingDaysRemaining($hosting['expiry_date']);
    
    // 7 gün veya daha az kaldıysa hemen bildirim gönder
    if ($daysRemaining <= 7 && $daysRemaining >= 0) {
        return sendHostingExpiryNotification($hosting, $daysRemaining, $db);
    }
    
    return false;
}
?>
