<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

checkAdmin();
$userId = currentUserId();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
}

$message = '';
$error = '';
$settings = ['telegram_enabled' => 0, 'telegram_bot_token' => null, 'telegram_chat_id' => null];
$telegramTokenMask = '';
$telegramChatIdMask = '';
$mailSettings = null;
$telegramSchemaReady = false;

try {
    $mailSettings = $db->query('SELECT notification_days FROM mail_settings ORDER BY id ASC LIMIT 1')->fetch();
    $settingsTableCheck = $db->query("SHOW TABLES LIKE 'telegram_user_settings'");
    $hasTelegramSettingsTable = (bool)$settingsTableCheck->fetchColumn();
    $tableCheck = $db->query("SHOW TABLES LIKE 'telegram_logs'");
    $telegramSchemaReady = $hasTelegramSettingsTable && (bool)$tableCheck->fetchColumn();
    if ($hasTelegramSettingsTable) {
        $stmt = $db->prepare('SELECT telegram_enabled, telegram_bot_token, telegram_chat_id FROM telegram_user_settings WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $settings = $stmt->fetch() ?: $settings;
        $tokenSecret = (string)($settings['telegram_bot_token'] ?? '');
        $chatSecret = (string)($settings['telegram_chat_id'] ?? '');
        $telegramTokenMask = $tokenSecret !== '' ? str_repeat('*', strlen($tokenSecret) > 5 ? strlen($tokenSecret) - 5 : 3) . (strlen($tokenSecret) > 5 ? substr($tokenSecret, -5) : '') : '';
        $telegramChatIdMask = $chatSecret !== '' ? str_repeat('*', strlen($chatSecret) > 5 ? strlen($chatSecret) - 5 : 3) . (strlen($chatSecret) > 5 ? substr($chatSecret, -5) : '') : '';
    }
} catch (PDOException $e) {
    error_log('Telegram settings initialization failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Telegram ayarları şu anda yüklenemiyor.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$telegramSchemaReady) {
        $error = 'Önce Domain/migrations/telegram-per-user.sql dosyasını uygulamanın kullandığı veritabanında çalıştırın.';
    } else {
        $submittedToken = trim((string)($_POST['telegram_bot_token'] ?? ''));
        $token = $submittedToken !== ''
            ? $submittedToken
            : (string)($settings['telegram_bot_token'] ?? '');
        $submittedChatId = trim((string)($_POST['telegram_chat_id'] ?? ''));
        $chatId = $submittedChatId !== '' ? $submittedChatId : (string)($settings['telegram_chat_id'] ?? '');
        $enabled = isset($_POST['telegram_enabled']) ? 1 : 0;

        if ($enabled && !preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) {
            $error = 'Telegram etkinleştirmek için geçerli bir bot tokenı girin.';
        } elseif ($enabled && !preg_match('/^-?\d+$/', $chatId) && !preg_match('/^@[A-Za-z0-9_]{5,}$/', $chatId)) {
            $error = 'Telegram etkinleştirmek için geçerli bir sohbet kimliği girin.';
        } else {
            try {
                $stmt = $db->prepare('INSERT INTO telegram_user_settings (user_id, telegram_enabled, telegram_bot_token, telegram_chat_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE telegram_enabled = VALUES(telegram_enabled), telegram_bot_token = VALUES(telegram_bot_token), telegram_chat_id = VALUES(telegram_chat_id)');
                $stmt->execute([$userId, $enabled, $token, $chatId]);
                $message = 'Telegram ayarları kaydedildi.';

                if (isset($_POST['send_telegram_test'])) {
                    require_once __DIR__ . '/../includes/mail-functions.php';
                    $result = sendTelegramMessage('✅ Gurbetselis Domain Takip Telegram test bildirimi. Kurulum başarılı.', $db, $userId);
                    if ($result['success']) {
                        $message .= ' Test bildirimi gönderildi.';
                    } else {
                        $error = 'Telegram testi başarısız: ' . $result['error'];
                    }
                }

                $stmt = $db->prepare('SELECT telegram_enabled, telegram_bot_token, telegram_chat_id FROM telegram_user_settings WHERE user_id = ? LIMIT 1');
                $stmt->execute([$userId]);
                $settings = $stmt->fetch() ?: $settings;
                $tokenSecret = (string)($settings['telegram_bot_token'] ?? '');
                $chatSecret = (string)($settings['telegram_chat_id'] ?? '');
                $telegramTokenMask = $tokenSecret !== '' ? str_repeat('*', strlen($tokenSecret) > 5 ? strlen($tokenSecret) - 5 : 3) . (strlen($tokenSecret) > 5 ? substr($tokenSecret, -5) : '') : '';
                $telegramChatIdMask = $chatSecret !== '' ? str_repeat('*', strlen($chatSecret) > 5 ? strlen($chatSecret) - 5 : 3) . (strlen($chatSecret) > 5 ? substr($chatSecret, -5) : '') : '';
            } catch (Throwable $e) {
                error_log('Telegram settings save failed: ' . $e->getMessage());
                $error = 'Telegram ayarları kaydedilemedi. Veritabanı migration durumunu kontrol edin.';
            }
        }
    }
}

$configuredDays = array_values(array_unique(array_filter(
    array_map('intval', explode(',', (string)($mailSettings['notification_days'] ?? '30,15,7,5,4,3,2,1'))),
    static fn (int $days): bool => $days > 0 && $days <= 30
)));
rsort($configuredDays);
$scheduleText = $configuredDays ? implode(', ', $configuredDays) : 'Cron takviminde gün ayarı yok';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram Ayarları - Gurbetselis Domain Takip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    
    <?php require __DIR__ . '/_admin-header.php'; ?>

    <main class="main-content">
        <div class="container" style="max-width: 860px;">
            <section class="domain-panel" aria-labelledby="telegram-title">
                <div class="panel-header">
                    <h1 id="telegram-title" class="panel-title"><i class="fab fa-telegram"></i> Telegram Ayarları</h1>
                </div>
                <div style="padding: 2rem;">
                    <?php if ($message !== ''): ?>
                        <div class="alert alert-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <?php if (!$telegramSchemaReady): ?>
                        <div class="alert alert-warning" role="status">
                            <i class="fas fa-database"></i>
                            Kullanıcıya özel Telegram tablosu hazır değil. <code>Domain/migrations/telegram-per-user.sql</code> dosyasını uygulamanın kullandığı veritabanında çalıştırın.
                        </div>
                    <?php endif; ?>

                    <p class="text-muted">Bu hesap kendi Telegram botuna ve sohbetine bildirim alır. Diğer kullanıcıların Telegram bilgileri size karışmaz. Bot tokenı güvenlik için formda tekrar gösterilmez.</p>

                    <form method="POST" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                            <label class="form-label" for="telegram_bot_token">Telegram Bot Tokenı</label>
                            <?php if ($telegramTokenMask !== ''): ?><div class="form-text">Kayıtlı token: <code><?= htmlspecialchars($telegramTokenMask, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></div><?php endif; ?>
                            <input type="password" id="telegram_bot_token" name="telegram_bot_token" class="form-control" autocomplete="new-password" placeholder="Boş bırakırsanız kayıtlı token korunur" <?= !$telegramSchemaReady ? 'disabled' : '' ?>>
                            <div class="form-text">BotFather’dan aldığınız tokenı girin. Tokenı kimseyle paylaşmayın.</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="telegram_chat_id">Sohbet Kimliği (Chat ID)</label>
                            <?php if ($telegramChatIdMask !== ''): ?><div class="form-text">Kayıtlı kimlik: <code><?= htmlspecialchars($telegramChatIdMask, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></div><?php endif; ?>
                            <input type="text" id="telegram_chat_id" name="telegram_chat_id" class="form-control" value="" placeholder="<?= $telegramChatIdMask !== '' ? 'Değiştirmek için yeni sohbet kimliği girin' : 'Örn. 123456789 veya -100...' ?>" <?= !$telegramSchemaReady ? 'disabled' : '' ?>>
                            <div class="form-text">Önce bot tokenını Kaydet’e basın. Kişisel sohbet için bota /start gönderin. Grup veya kanal için botu ekleyip gerekli izinleri verin, sonra sohbet kimliğini bulun.</div>
                            <button type="button" id="findTelegramChatId" class="btn btn-secondary" style="margin-top: .5rem;" <?= !$telegramSchemaReady ? 'disabled' : '' ?>>Sohbet Kimliğini Bul</button>
                            <span id="telegramChatIdStatus" class="form-text" role="status" aria-live="polite"></span>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <input type="checkbox" name="telegram_enabled" value="1" <?= !empty($settings['telegram_enabled']) ? 'checked' : '' ?> <?= !$telegramSchemaReady ? 'disabled' : '' ?>>
                                Telegram bildirimleri aktif
                            </label>
                        </div>

                        <div class="panel-header" style="margin: 1.5rem 0; border-radius: var(--radius-sm);">
                            <h2 class="panel-title">Bildirim Takvimi</h2>
                        </div>
                        <p><strong>Otomatik bildirim günleri:</strong> <?= htmlspecialchars($scheduleText, ENT_QUOTES, 'UTF-8') ?> gün kala.</p>
                        <p class="form-text">Bildirim günleri sistemin ortak takvimini kullanır. Günlük cron en fazla 30 günlük pencereyi tarar; bu nedenle 30’dan büyük değerler gönderim oluşturmaz. Domain bilgisi elle güncellendiğinde, 7 gün veya daha az kalmışsa ek uyarı gönderilebilir. Süresi bugün dolan kayıtlar için ayrıca bildirim yapılır.</p>

                        <div class="panel-actions" style="margin-top: 1.5rem;">
                            <button type="submit" class="btn btn-primary" <?= !$telegramSchemaReady ? 'disabled' : '' ?>><i class="fas fa-save"></i> Kaydet</button>
                            <button type="submit" name="send_telegram_test" value="1" class="btn btn-success" <?= !$telegramSchemaReady ? 'disabled' : '' ?>><i class="fab fa-telegram"></i> Test Bildirimi Gönder</button>
                            <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Panele Dön</a>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </main>

    <script>window.CSRF_TOKEN = <?= json_encode(csrfToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script>
    document.getElementById('findTelegramChatId')?.addEventListener('click', async function () {
        const status = document.getElementById('telegramChatIdStatus');
        status.textContent = 'Telegram güncellemeleri kontrol ediliyor…';
        this.disabled = true;
        try {
            const response = await fetch('../api/telegram-chat-id.php', {
                method: 'POST',
                headers: { 'X-CSRF-Token': window.CSRF_TOKEN || '' }
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Sohbet kimliği bulunamadı.');
            document.getElementById('telegram_chat_id').value = result.chat_id;
            status.textContent = 'Sohbet kimliği bulundu. Şimdi Kaydet’e basın.';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            this.disabled = false;
        }
    });
    </script>
    <script src="../assets/js/theme.js" defer></script>
    <?php require __DIR__ . '/../includes/site-footer.php'; ?>
</body>
</html>
