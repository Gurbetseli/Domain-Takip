<?php
$adminCurrentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$adminActivePage = match ($adminCurrentPage) {
    'edit-domain.php' => 'index.php',
    'test-hosting-mail.php' => 'mail-settings.php',
    default => $adminCurrentPage,
};
$adminNavigation = [
    'index.php' => ['label' => 'Domain Kontrol', 'icon' => 'fas fa-server'],
    'hosting-takip.php' => ['label' => 'Hosting Takip', 'icon' => 'fas fa-cloud'],
    'borc-takip.php' => ['label' => 'Borç Takip', 'icon' => 'fas fa-money-bill-wave'],
    'telegram-settings.php' => ['label' => 'Telegram Ayarları', 'icon' => 'fab fa-telegram'],
    'announcements.php' => ['label' => 'Bildirimler', 'icon' => 'fas fa-bullhorn'],
    'support.php' => ['label' => 'Teknik Destek', 'icon' => 'fas fa-headset'],
];
if (($_SESSION['admin_role'] ?? '') === 'owner') {
    $adminNavigation['mail-settings.php'] = ['label' => 'Mail Ayarları', 'icon' => 'fas fa-envelope'];
    $adminNavigation['users.php'] = ['label' => 'Alt Kullanıcılar', 'icon' => 'fas fa-users'];
}
$adminNavigation['profile.php'] = ['label' => 'Profilim', 'icon' => 'fas fa-user-gear'];
$unreadAnnouncements = 0;
try {
    $tableReady = $db->query("SHOW TABLES LIKE 'user_announcements'")->fetchColumn();
    if ($tableReady) {
        $unreadStmt = $db->prepare('SELECT COUNT(*) FROM user_announcements WHERE target_user_id = ? AND read_at IS NULL');
        $unreadStmt->execute([currentUserId()]);
        $unreadAnnouncements = (int)$unreadStmt->fetchColumn();
    }
} catch (Throwable $e) { error_log('Announcement badge unavailable: '.$e->getMessage()); }
$adminUsername = htmlspecialchars((string) ($_SESSION['admin_username'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<header class="site-header admin-site-header">
    <div class="container site-header-inner">
        <a class="site-brand" href="index.php" aria-label="Gurbetselis Domain Takip ana sayfa"><span class="site-brand-mark"><i class="fas fa-globe" aria-hidden="true"></i></span><span>Gurbetselis<strong>Domain Takip</strong></span></a>
        <button class="site-menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" aria-label="Menüyü aç"><span></span><span></span><span></span></button>
        <nav class="site-navigation admin-site-navigation" id="site-navigation" aria-label="Yönetim menüsü">
            <?php foreach ($adminNavigation as $page => $item): ?>
                <a class="<?= $adminActivePage === $page ? 'is-active' : '' ?>" href="<?= htmlspecialchars($page, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $adminActivePage === $page ? ' aria-current="page"' : '' ?>><i class="<?= htmlspecialchars($item['icon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-hidden="true"></i> <?= htmlspecialchars($item['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= $page === 'announcements.php' && $unreadAnnouncements > 0 ? ' ('.$unreadAnnouncements.')' : '' ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="site-header-actions admin-site-actions">
            <span class="admin-site-user"><i class="fas fa-user-circle" aria-hidden="true"></i> <?= $adminUsername ?></span>
            <a class="site-login-link" href="profile.php"><i class="fas fa-user-gear" aria-hidden="true"></i> Profilim</a>
            <a class="site-login-link" href="change-password.php"><i class="fas fa-key" aria-hidden="true"></i> Şifre Değiştir</a>
            <a class="site-login-link" href="logout.php"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i> Çıkış</a>
            <button class="theme-toggle site-theme-toggle" type="button" data-theme-toggle aria-label="Gece temasına geç" aria-pressed="false"><i class="fas fa-moon" aria-hidden="true"></i></button>
        </div>
    </div>
</header>
<script src="../assets/js/site-nav.js" defer></script>
