<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
checkAdmin();
$userId = currentUserId();
$message = '';
$error = '';
$stmt = $db->prepare('SELECT username, email FROM admin_users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$profile = $stmt->fetch();
if (!$profile) { http_response_code(404); exit('Hesap bulunamadı.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $question = trim((string)($_POST['security_question'] ?? ''));
    $answer = trim(preg_replace('/\s+/u', ' ', (string)($_POST['security_answer'] ?? '')) ?? (string)($_POST['security_answer'] ?? ''));
    $answer = strtr($answer, ['İ'=>'i','I'=>'ı','Ş'=>'ş','Ğ'=>'ğ','Ü'=>'ü','Ö'=>'ö','Ç'=>'ç']);
    $answer = function_exists('mb_strtolower') ? mb_strtolower($answer, 'UTF-8') : strtolower($answer);
    $questionLength = function_exists('mb_strlen') ? mb_strlen($question, 'UTF-8') : strlen($question);
    $answerLength = function_exists('mb_strlen') ? mb_strlen($answer, 'UTF-8') : strlen($answer);
    if (!preg_match('/^[\p{L}\p{N}_.-]{3,50}$/u', $username)) $error = 'Kullanıcı adı 3–50 karakter olmalı.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Geçerli e-posta adresi girin.';
    elseif ($newPassword !== '' && strlen($newPassword) < 12) $error = 'Yeni şifre en az 12 karakter olmalı.';
    elseif (($question !== '' || $answer !== '') && ($question === '' || $answer === '' || $questionLength < 8 || $questionLength > 255 || $answerLength < 3 || $answerLength > 255)) $error = 'Güvenlik sorusu 8–255, cevabı 3–255 karakter olmalı; ikisi birlikte girilmelidir.';
    elseif (($newPassword !== '' || $question !== '' || $answer !== '') && $currentPassword === '') $error = 'Şifre veya güvenlik bilgisini değiştirmek için mevcut şifrenizi girin.';
    if ($error === '') {
        try {
            $stmt = $db->prepare('SELECT password FROM admin_users WHERE id = ?'); $stmt->execute([$userId]);
            if (($newPassword !== '' || $question !== '' || $answer !== '') && !password_verify($currentPassword, (string)$stmt->fetchColumn())) $error = 'Mevcut şifre doğru değil.';
            else {
                $sql = 'UPDATE admin_users SET username = ?, email = ?'; $params = [$username, $email];
                if ($newPassword !== '') { $sql .= ', password = ?'; $params[] = password_hash($newPassword, PASSWORD_DEFAULT); }
                if ($question !== '' && $answer !== '') { $sql .= ', security_question = ?, security_answer_hash = ?'; $params[] = $question; $params[] = password_hash($answer, PASSWORD_DEFAULT); }
                $sql .= ' WHERE id = ?'; $params[] = $userId;
                $db->prepare($sql)->execute($params);
                $_SESSION['admin_username'] = $username;
                $profile = ['username' => $username, 'email' => $email];
                $message = 'Profil bilgileri kaydedildi.';
            }
        } catch (PDOException $e) { error_log('Profile update failed: '.$e->getMessage()); $error = $e->getCode() === '23000' ? 'Kullanıcı adı veya e-posta başka hesapta kayıtlı.' : 'Profil güncellenemedi.'; }
    }
}
?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Profilim</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></head><body>
<?php require __DIR__.'/_admin-header.php'; ?><main class="main-content"><div class="container" style="max-width:760px"><section class="domain-panel"><div class="panel-header"><h1 class="panel-title"><i class="fas fa-user-gear"></i> Profilim</h1></div><div style="padding:2rem">
<?php if($message): ?><div class="alert alert-success"><?= htmlspecialchars($message, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></div><?php endif; ?><?php if($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(),ENT_QUOTES,'UTF-8') ?>"><div class="form-group"><label class="form-label" for="username">Kullanıcı adı</label><input class="form-control" id="username" name="username" maxlength="50" value="<?= htmlspecialchars($profile['username'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>" required></div><div class="form-group"><label class="form-label" for="email">E-posta</label><input class="form-control" id="email" name="email" type="email" maxlength="100" value="<?= htmlspecialchars($profile['email'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8') ?>" required></div><hr><h2>Şifre ve güvenlik bilgileri</h2><p class="text-muted">Bu alanları değiştirirken mevcut şifrenizi doğrulayın. Güvenlik cevabı şifreli hash olarak saklanır.</p><div class="form-group"><label class="form-label" for="current_password">Mevcut şifre</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password"></div><div class="form-group"><label class="form-label" for="new_password">Yeni şifre (isteğe bağlı)</label><input class="form-control" id="new_password" name="new_password" type="password" minlength="12" autocomplete="new-password"></div><div class="form-group"><label class="form-label" for="security_question">Güvenlik sorusu (isteğe bağlı)</label><input class="form-control" id="security_question" name="security_question" maxlength="255" placeholder="Örn. En sevdiğiniz hayvan nedir?"></div><div class="form-group"><label class="form-label" for="security_answer">Yeni güvenlik cevabı</label><input class="form-control" id="security_answer" name="security_answer" type="password" autocomplete="new-password"></div><button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> Değişiklikleri Kaydet</button></form></div></section></div></main><?php require __DIR__.'/../includes/site-footer.php'; ?><script src="../assets/js/theme.js" defer></script></body></html>
