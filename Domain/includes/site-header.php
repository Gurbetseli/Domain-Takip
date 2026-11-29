<?php $siteRootPrefix = str_contains(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/') ? '../' : ''; ?>
<header class="site-header">
    <div class="container site-header-inner">
        <a class="site-brand" href="<?= $siteRootPrefix ?>index.php" aria-label="Gurbetselis Domain Takip ana sayfa"><span class="site-brand-mark"><i class="fas fa-globe" aria-hidden="true"></i></span><span>Gurbetselis<strong>Domain Takip</strong></span></a>
        <button class="site-menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" aria-label="Menüyü aç"><span></span><span></span><span></span></button>
        <nav class="site-navigation" id="site-navigation" aria-label="Ana menü"><a href="<?= $siteRootPrefix ?>index.php#home">Ana Sayfa</a><a href="<?= $siteRootPrefix ?>index.php#ozellikler">Özellikler</a><a href="<?= $siteRootPrefix ?>index.php#iletisim">İletişim</a></nav>
        <div class="site-header-actions">
            <?php if (!empty($isSignedIn)): ?><a class="site-login-link" href="<?= $siteRootPrefix ?>admin/index.php"><i class="fas fa-gauge-high" aria-hidden="true"></i> Yönetim Paneli</a><?php else: ?><a class="site-login-link" href="<?= $siteRootPrefix ?>admin/login.php"><i class="fas fa-user" aria-hidden="true"></i> Üye Girişi</a><?php endif; ?>
            <button class="theme-toggle site-theme-toggle" type="button" data-theme-toggle aria-label="Gece temasına geç" aria-pressed="false"><i class="fas fa-moon" aria-hidden="true"></i></button>
        </div>
    </div>
</header>
