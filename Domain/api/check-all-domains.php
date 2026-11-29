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

// Zaman aşımını artır
set_time_limit(300); // 5 dakika

try {
    // Tüm domainleri al
    $stmt = $db->prepare("SELECT id, domain_name FROM domains WHERE owner_user_id = ? ORDER BY last_checked ASC");
    $stmt->execute([$ownerId]);
    $domains = $stmt->fetchAll();
    
    $checked = 0;
    $failed = 0;
    
    foreach ($domains as $domain) {
        // Her domain arasında 2 saniye bekle (rate limiting)
        if ($checked > 0) {
            sleep(2);
        }
        
        // Whois bilgilerini çek
        $whoisInfo = getWhoisInfo($domain['domain_name']);
        
        if ($whoisInfo) {
            // Domain bilgilerini güncelle
            $updateStmt = $db->prepare("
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
            
            $updateStmt->execute([
                $whoisInfo['registrar'],
                $whoisInfo['creation_date'] ?: null,
                $whoisInfo['expiry_date'] ?: null,
                $whoisInfo['updated_date'] ?: null,
                $whoisInfo['status'],
                implode(', ', $whoisInfo['name_servers']),
                $domain['id'],
                $ownerId
            ]);
            
            // Whois log kaydı ekle
            $logStmt = $db->prepare("INSERT INTO whois_logs (domain_id, whois_data) VALUES (?, ?)");
            $logStmt->execute([$domain['id'], json_encode($whoisInfo)]);
            
            $checked++;
        } else {
            $failed++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Kontrol tamamlandı. Başarılı: $checked, Başarısız: $failed",
        'checked' => $checked,
        'failed' => $failed,
        'total' => count($domains)
    ]);
    
} catch (Exception $e) {
    error_log('Bulk domain check failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Kontrol sırasında bir hata oluştu.']);
}
?>
