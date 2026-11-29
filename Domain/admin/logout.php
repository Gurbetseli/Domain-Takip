<?php
require_once __DIR__ . '/../config/session.php';

// Oturumu temizle
$_SESSION = array();

// Session cookie'sini sil
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Oturumu sonlandır
session_destroy();

// Login sayfasına yönlendir
header('Location: login.php');
exit;
?>
