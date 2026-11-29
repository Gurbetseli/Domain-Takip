<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mail-functions.php';

checkAdmin();
$userId = currentUserId();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}
verifyCsrfToken();

$result = fetchTelegramLatestChatId($db, $userId);
if (!$result['success']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $result['error']]);
    exit;
}

echo json_encode(['success' => true, 'chat_id' => $result['chat_id']]);
