<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Admin kontrolü
checkAdmin();
$ownerId = currentUserId();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
verifyCsrfToken();

header('Content-Type: application/json');

$domainId = $_GET['id'] ?? null;

if (!$domainId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Domain ID gereklidir.']);
    exit;
}

try {
    // Domain bilgisini al
    $stmt = $db->prepare("SELECT * FROM domains WHERE id = ? AND owner_user_id = ?");
    $stmt->execute([$domainId, $ownerId]);
    $domain = $stmt->fetch();
    
    if (!$domain) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Domain bulunamadı.']);
        exit;
    }
    
    // Whois bilgilerini çek
    $whoisInfo = getWhoisInfo($domain['domain_name']);
    
    if ($whoisInfo) {
        // Domain bilgilerini güncelle
        $stmt = $db->prepare("
            UPDATE domains SET 
                registrar = ?,
                creation_date = ?,
                expiry_date = ?,
                updated_date = ?,
                status = ?,
                name_servers = ?,
                last_checked = NOW()
            WHERE id = ? AND owner_user_id = ?
        ");
        
        $stmt->execute([
            $whoisInfo['registrar'],
            $whoisInfo['creation_date'] ?: null,
            $whoisInfo['expiry_date'] ?: null,
            $whoisInfo['updated_date'] ?: null,
            $whoisInfo['status'],
            implode(', ', $whoisInfo['name_servers']),
            $domainId,
            $ownerId
        ]);
        
        // Whois log kaydı ekle
        $stmt = $db->prepare("INSERT INTO whois_logs (domain_id, whois_data) VALUES (?, ?)");
        $stmt->execute([$domainId, json_encode($whoisInfo)]);
        
        // Mail bildirimi kontrolü
        if (is_file(dirname(__DIR__) . '/vendor/PHPMailer/src/PHPMailer.php')) {
            require_once '../includes/mail-functions.php';
        } else {
            require_once '../includes/simple-mail.php';
        }
        checkNewDomainExpiry($domainId, $db);
        
        echo json_encode([
            'success' => true,
            'message' => 'Whois kontrolü başarıyla tamamlandı.',
            'data' => $whoisInfo
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Whois bilgileri alınamadı. Domain adını kontrol edin veya daha sonra tekrar deneyin.'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    error_log('Domain check failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Kontrol sırasında bir hata oluştu.']);
}
?>
