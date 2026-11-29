<?php
declare(strict_types=1);
require_once __DIR__ . '/config/session.php';
$isSignedIn = isset($_SESSION['admin_id'], $_SESSION['security_verified']);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Domain ve hosting sürelerini, yenileme tarihlerini ve bildirimleri tek bir güvenli panelden takip edin.">
    <meta name="theme-color" content="#101c3c">
    <title>Gurbetselis Domain Takip | Domain ve Hosting Yönetimi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="site-home">
    <?php require __DIR__ . '/includes/site-header.php'; ?>
    <main id="home">
        <section class="hero-section">
            <div class="hero-orb hero-orb-one" aria-hidden="true"></div><div class="hero-orb hero-orb-two" aria-hidden="true"></div>
            <div class="container hero-grid">
                <div class="hero-copy">
                    <span class="eyebrow"><i class="fas fa-shield-halved" aria-hidden="true"></i> Takip sizde, kontrol sizde</span>
                    <h1>Domainlerinizi ve hostinglerinizi <span>tek yerde</span> yönetin.</h1>
                    <p>Yenileme tarihlerini kaçırmayın. Domain, hosting ve bildirimlerinizi sade bir panelden takip edin; önemli tarihler yaklaşırken haberdar olun.</p>
                    <div class="hero-actions">
                        <a class="site-button site-button-primary" href="<?= $isSignedIn ? 'admin/index.php' : 'admin/login.php' ?>"><i class="fas fa-arrow-right-to-bracket" aria-hidden="true"></i> <?= $isSignedIn ? 'Panele Git' : 'Üye Girişi' ?></a>
                        <a class="site-button site-button-ghost" href="#ozellikler">Özellikleri Keşfet <i class="fas fa-arrow-down" aria-hidden="true"></i></a>
                    </div>
                    <div class="hero-trust"><span><i class="fas fa-circle-check" aria-hidden="true"></i> Güvenli giriş</span><span><i class="fas fa-bell" aria-hidden="true"></i> Zamanında bildirim</span></div>
                </div>
                <div class="hero-visual" aria-label="Domain takip paneli örnek görünümü">
                    <div class="orbit orbit-a" aria-hidden="true"><i class="fas fa-globe"></i></div><div class="orbit orbit-b" aria-hidden="true"><i class="fas fa-cloud"></i></div>
                    <div class="preview-card">
                        <div class="preview-top"><span class="preview-dots"><i></i><i></i><i></i></span><span>Kontrol Paneli</span><i class="fas fa-ellipsis" aria-hidden="true"></i></div>
                        <div class="preview-welcome"><div><small>GENEL DURUM</small><h2>Her şey yolunda</h2></div><span class="preview-check"><i class="fas fa-check" aria-hidden="true"></i></span></div>
                        <div class="preview-stats"><div><span class="preview-icon purple"><i class="fas fa-globe"></i></span><small>Domain</small><strong>Takip altında</strong></div><div><span class="preview-icon cyan"><i class="fas fa-cloud"></i></span><small>Hosting</small><strong>Takip altında</strong></div></div>
                        <div class="preview-reminder"><span class="reminder-icon"><i class="fas fa-bell" aria-hidden="true"></i></span><span><small>Akıllı hatırlatmalar</small><strong>Yenileme tarihleri gözünüzden kaçmasın</strong></span><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i></div>
                    </div>
                    <span class="float-icon float-lock" aria-hidden="true"><i class="fas fa-lock"></i></span><span class="float-icon float-spark" aria-hidden="true"><i class="fas fa-wand-magic-sparkles"></i></span>
                </div>
            </div>
            <a class="scroll-cue" href="#ozellikler" aria-label="Özelliklere ilerle"><span></span></a>
        </section>
        <section class="site-section features-section" id="ozellikler">
            <div class="container">
                <div class="section-heading"><span class="eyebrow eyebrow-light">İşlerinizi kolaylaştırın</span><h2>İhtiyacınız olan takip,<br><span>tek bir panelde.</span></h2><p>Dağınık notları ve unutulan yenilemeleri geride bırakın.</p></div>
                <div class="feature-grid">
                    <article class="feature-card"><span class="feature-icon feature-purple"><i class="fas fa-globe" aria-hidden="true"></i></span><h3>Domain takibi</h3><p>Domainlerinizi, kayıt firmalarını ve bitiş tarihlerini düzenli biçimde yönetin.</p><a href="<?= $isSignedIn ? 'admin/index.php' : 'admin/login.php' ?>" aria-label="Domain takibine git"><i class="fas fa-arrow-right" aria-hidden="true"></i></a></article>
                    <article class="feature-card"><span class="feature-icon feature-blue"><i class="fas fa-cloud" aria-hidden="true"></i></span><h3>Hosting takibi</h3><p>Hosting paketlerinin başlangıç ve yenileme bilgilerini tek listede görün.</p><a href="<?= $isSignedIn ? 'admin/hosting-takip.php' : 'admin/login.php' ?>" aria-label="Hosting takibine git"><i class="fas fa-arrow-right" aria-hidden="true"></i></a></article>
                    <article class="feature-card"><span class="feature-icon feature-orange"><i class="fas fa-bell" aria-hidden="true"></i></span><h3>Zamanında bildirim</h3><p>E-posta ve Telegram bildirimleriyle yaklaşan sürelerden haberdar olun.</p><a href="<?= $isSignedIn ? 'admin/mail-settings.php' : 'admin/login.php' ?>" aria-label="Bildirim ayarlarına git"><i class="fas fa-arrow-right" aria-hidden="true"></i></a></article>
                    <article class="feature-card"><span class="feature-icon feature-green"><i class="fas fa-user-shield" aria-hidden="true"></i></span><h3>Kişisel çalışma alanı</h3><p>Kullanıcı hesapları kendi takip kayıtlarını birbirinden ayrı tutar.</p><a href="<?= $isSignedIn ? 'admin/index.php' : 'admin/login.php' ?>" aria-label="Güvenli panele git"><i class="fas fa-arrow-right" aria-hidden="true"></i></a></article>
                </div>
            </div>
        </section>
        <section class="site-cta" id="iletisim"><div class="container cta-inner"><div><span class="eyebrow">Hazır olduğunuzda</span><h2>Takibinizi kolaylaştırmaya başlayın.</h2><p>Güvenli hesabınızla panele giriş yapın.</p></div><a class="site-button site-button-light" href="<?= $isSignedIn ? 'admin/index.php' : 'admin/login.php' ?>">Panele Giriş Yap <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div></section>
    </main>
    <?php require __DIR__ . '/includes/site-footer.php'; ?>
    <script src="assets/js/theme.js" defer></script><script src="assets/js/site-nav.js" defer></script>
</body>
</html>
