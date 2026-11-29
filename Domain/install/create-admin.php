<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found. Run this installer from the command line.\n");
}

require_once __DIR__ . '/../config/database.php';

$existingUsers = (int) $db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
if ($existingUsers > 0) {
    fwrite(STDERR, "An administrator account already exists; no changes were made.\n");
    exit(1);
}

$answer = 'serce';
$answer = trim(preg_replace('/\s+/u', ' ', $answer) ?? $answer);
$answer = strtr($answer, ['İ'=>'i', 'I'=>'ı', 'Ş'=>'ş', 'Ğ'=>'ğ', 'Ü'=>'ü', 'Ö'=>'ö', 'Ç'=>'ç']);
$answer = function_exists('mb_strtolower') ? mb_strtolower($answer, 'UTF-8') : strtolower($answer);

$insert = $db->prepare(
    "INSERT INTO admin_users (username, password, email, account_role, security_question, security_answer_hash, is_active)
     VALUES (?, ?, ?, 'owner', ?, ?, 1)"
);
$insert->execute([
    'Admin',
    password_hash('Admin10203040', PASSWORD_DEFAULT),
    'admin@example.invalid',
    'En sevdiğiniz hayvan nedir?',
    password_hash($answer, PASSWORD_DEFAULT),
]);
$db->exec('INSERT IGNORE INTO app_settings (id, support_enabled) VALUES (1, 0)');

fwrite(STDOUT, "Initial owner account created. Change the password and email after first sign-in.\n");
