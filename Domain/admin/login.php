<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (($_SESSION['security_verified'] ?? false) === true && isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}
unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_role'], $_SESSION['security_verified']);

$error = '';
$stage = isset($_SESSION['pending_login_user_id']) ? 'security' : 'password';
$pendingUser = null;
$normalizeAnswer = static function (string $answer): string {
    $answer = trim(preg_replace('/\s+/u', ' ', $answer) ?? $answer);
    $answer = strtr($answer, ['İ' => 'i', 'I' => 'ı', 'Ş' => 'ş', 'Ğ' => 'ğ', 'Ü' => 'ü', 'Ö' => 'ö', 'Ç' => 'ç']);
    return function_exists('mb_strtolower') ? mb_strtolower($answer, 'UTF-8') : strtolower($answer);
};
$textLength = static fn (string $value): int => function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
$completeLogin = static function (array $user): never {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
    $_SESSION['admin_role'] = (string) $user['role'];
    $_SESSION['security_verified'] = true;
    unset($_SESSION['pending_login_user_id'], $_SESSION['pending_login_username']);
    header('Location: index.php');
    exit;
};

if ($stage === 'security') {
    $stmt = $db->prepare('SELECT id, username, account_role AS role, security_question, security_answer_hash, security_failed_attempts, security_locked_until, is_active FROM admin_users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['pending_login_user_id']]);
    $pendingUser = $stmt->fetch();
    if (!$pendingUser || !(bool) $pendingUser['is_active']) {
        unset($_SESSION['pending_login_user_id'], $_SESSION['pending_login_username']);
        $stage = 'password';
        $error = 'Oturum doğrulaması tamamlanamadı. Tekrar giriş yapın.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();
    $action = (string) ($_POST['action'] ?? 'login');
    if ($action === 'login') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = $db->prepare('SELECT id, username, password, account_role AS role, failed_login_attempts, locked_until, is_active FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        $isLocked = $user && !empty($user['locked_until']) && strtotime((string) $user['locked_until']) > time();
        if ($user && !(bool) $user['is_active'] || $isLocked) {
            $error = 'Giriş bilgileri hatalı veya hesap geçici olarak kilitli.';
        } elseif ($user && password_verify($password, (string) $user['password'])) {
            $db->prepare('UPDATE admin_users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?')->execute([(int) $user['id']]);
            session_regenerate_id(true);
            $_SESSION['pending_login_user_id'] = (int) $user['id'];
            $_SESSION['pending_login_username'] = (string) $user['username'];
            $stage = 'security';
            $stmt = $db->prepare('SELECT id, username, account_role AS role, security_question, security_answer_hash, security_failed_attempts, security_locked_until, is_active FROM admin_users WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $user['id']]);
            $pendingUser = $stmt->fetch();
        } else {
            if ($user) {
                $db->prepare('UPDATE admin_users SET failed_login_attempts = failed_login_attempts + 1, locked_until = IF(failed_login_attempts + 1 >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until) WHERE id = ?')->execute([(int) $user['id']]);
            }
            $error = 'Giriş bilgileri hatalı veya hesap geçici olarak kilitli.';
        }
    } elseif ($action === 'verify_security' && $pendingUser) {
        $locked = !empty($pendingUser['security_locked_until']) && strtotime((string) $pendingUser['security_locked_until']) > time();
        if ($locked) {
            $error = 'Hesap güvenlik nedeniyle geçici olarak kilitli. 15 dakika sonra tekrar deneyin.';
        } elseif (empty($pendingUser['security_answer_hash'])) {
            $question = trim((string) ($_POST['security_question'] ?? ''));
            $answer = $normalizeAnswer((string) ($_POST['security_answer'] ?? ''));
            if ($textLength($question) < 8 || $textLength($question) > 255 || $textLength($answer) < 3 || $textLength($answer) > 255) {
                $error = 'Güvenlik sorusu en az 8, cevabı en az 3 karakter olmalıdır.';
            } else {
                $stmt = $db->prepare('UPDATE admin_users SET security_question = ?, security_answer_hash = ?, security_failed_attempts = 0, security_locked_until = NULL WHERE id = ? AND security_answer_hash IS NULL');
                $stmt->execute([$question, password_hash($answer, PASSWORD_DEFAULT), (int) $pendingUser['id']]);
                if ($stmt->rowCount() === 1) {
                    $completeLogin($pendingUser);
                } else {
                    $error = 'Güvenlik sorusu kaydedilemedi. Yeniden deneyin.';
                }
            }
        } else {
            $answer = $normalizeAnswer((string) ($_POST['security_answer'] ?? ''));
            if (password_verify($answer, (string) $pendingUser['security_answer_hash'])) {
                $db->prepare('UPDATE admin_users SET security_failed_attempts = 0, security_locked_until = NULL WHERE id = ?')->execute([(int) $pendingUser['id']]);
                $completeLogin($pendingUser);
            }
            $db->prepare('UPDATE admin_users SET security_failed_attempts = security_failed_attempts + 1, security_locked_until = IF(security_failed_attempts + 1 >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), security_locked_until) WHERE id = ?')->execute([(int) $pendingUser['id']]);
            $error = 'Güvenlik cevabı hatalı.';
        }
    } elseif ($action === 'cancel_security') {
        unset($_SESSION['pending_login_user_id'], $_SESSION['pending_login_username']);
        $stage = 'password';
    }
}
$isSignedIn = false;
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Üye Girişi - Gurbetselis Domain Takip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="site-auth-page">
    <?php require __DIR__ . '/../includes/site-header.php'; ?>
    <main class="site-auth-main">
        <section class="site-auth-card">
            <div class="site-auth-emblem"><i class="fas <?= $stage === 'password' ? 'fa-user-lock' : 'fa-shield-halved' ?>" aria-hidden="true"></i></div>
            <span class="eyebrow eyebrow-light"><?= $stage === 'password' ? 'Güvenli hesap erişimi' : 'Ek güvenlik doğrulaması' ?></span>
            <h1><?= $stage === 'password' ? 'Hesabınıza giriş yapın' : (empty($pendingUser['security_answer_hash']) ? 'Güvenlik sorunuzu oluşturun' : 'Güvenliğinizi doğrulayın') ?></h1>
            <p class="site-auth-intro"><?= $stage === 'password' ? 'Yönetim panelinize devam etmek için bilgilerinizi girin.' : 'Panel erişimi için kişisel güvenlik adımını tamamlayın.' ?></p>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><i class="fas fa-circle-exclamation" aria-hidden="true"></i><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($stage === 'password'): ?>
                <form method="post" class="site-auth-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="login">
                    <label for="username">Kullanıcı adı</label><input id="username" name="username" class="form-control" autocomplete="username" required autofocus>
                    <label for="password">Şifre</label><input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                    <button class="site-button site-button-primary" type="submit">Giriş Yap <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </form>
            <?php elseif ($pendingUser): ?>
                <form method="post" class="site-auth-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="verify_security">
                    <?php if (empty($pendingUser['security_answer_hash'])): ?>
                        <label for="security_question">Güvenlik sorunuz</label><input id="security_question" name="security_question" class="form-control" placeholder="Örn. En sevdiğiniz hayvan nedir?" minlength="8" maxlength="255" required autofocus>
                        <label for="security_answer">Cevabınız</label><input id="security_answer" name="security_answer" class="form-control" autocomplete="off" minlength="3" maxlength="255" required>
                        <small class="site-auth-hint">Cevap büyük/küçük harfe duyarsız saklanır; güvenliğiniz için cevabı unutmayın.</small>
                    <?php else: ?>
                        <p class="security-question-display"><?= htmlspecialchars((string) $pendingUser['security_question'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                        <label for="security_answer">Güvenlik cevabı</label><input id="security_answer" name="security_answer" class="form-control" autocomplete="off" required autofocus>
                    <?php endif; ?>
                    <button class="site-button site-button-primary" type="submit">Doğrula ve Devam Et <i class="fas fa-shield-halved" aria-hidden="true"></i></button>
                </form>
                <form method="post" class="site-auth-cancel"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="cancel_security"><button type="submit">Başka hesapla giriş yap</button></form>
            <?php endif; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../includes/site-footer.php'; ?>
    <script src="../assets/js/theme.js" defer></script><script src="../assets/js/site-nav.js" defer></script>
</body>
</html>
