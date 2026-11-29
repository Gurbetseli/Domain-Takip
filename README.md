<img width="1024" height="750" alt="domain1" src="https://github.com/user-attachments/assets/40f3e521-1c91-4036-9fa8-e21b49966385" />
<img width="1024" height="750" alt="domain2" src="https://github.com/user-attachments/assets/b61b8214-7b50-4fc0-a827-3ec99bdbee20" />


Demo: [[[Domain Takip]([https://tasarimlarim.site/domain/](https://tasarimlarim.site/domain/))]](https://tasarimlarim.site/domain/)

# Domain Takip

PHP 8.2 ve üzeri sürümler için hazırlanmış; domain, hosting ve müşteri borçlarını tek panelden takip etmeye yarayan çok kullanıcılı web uygulaması.

## Önemli kaynak ve lisans bilgisi

Bu proje sıfırdan yazılmış değildir. Temel aldığı **BD Domain ve Hosting Takip Sistemi**, BatuhanCLSKN tarafından R10’da ücretsiz olarak paylaşılmıştır. Bu depodaki çalışma, söz konusu script üzerinde yapılan düzenleme ve geliştirmeleri içerir.
Scripti kendi kullanımım için kullanırken bazı bölümlerinde düzenlemeler ve geliştirmeler yaptım. Ortaya çıkan bu sürümü de ücretsiz olarak paylaşıyorum. Yazılımın ilk sürümünü hazırlayıp toplulukla paylaşan Batuhan Bey’e teşekkür ederim.
[BatuhanCLSKN’in R10 paylaşımını](https://www.r10.net/ucretsiz-scriptler/4541039-ucretsiz-gelismis-bd-domain-ve-hosting-takip-sistemi-v2-borc-takip-ve-hatirlatma-ozelligi.html)

İlk sürümü hazırlayıp ücretsiz paylaşan Batuhan Bey’e teşekkür ederim. [BatuhanCLSKN’in R10 profili](https://www.r10.net/profil/102836-batuhanclskn.html)

## Ana özellikler

- Domain kaydı, bitiş tarihi, kalan süre ve durum takibi.
- WHOIS bilgilerini görüntüleme ve domain kontrolü.
- Hosting paketleri, müşteri, sağlayıcı, başlangıç/bitiş tarihi ve ücret takibi.
- Müşteri borç kayıtları ve toplam borç görünümü.
- SMTP e-posta **(düzeltildi)** ve her kullanıcıya özel **Telegram botu/sohbeti** ile süre bildirimleri.
- Yönetici tarafından **alt kullanıcı oluşturma, bilgilerini düzenleme, üyeliği etkinleştirme/pasifleştirme ve silme.**
- Kullanıcı verilerinin hesap bazında ayrılması; **yöneticinin alt kullanıcıların domain ve hosting kayıtlarını görüntüleyebilmesi.**
- **Panel içi duyurular: tüm etkin alt kullanıcılara veya seçilen tek bir kullanıcıya bildirim gönderme.**
- **Yönetici tarafından açılıp kapatılabilen teknik destek talepleri ve yanıtları.**
- **Profil ve güvenlik sorusu yönetimi, parola hashleme, CSRF koruması ve hatalı giriş sınırlaması.**
- **Mobil uyumlu görünüm ve saklanan açık/koyu tema tercihi.**
- **Kayıtlı SMTP parolası, Telegram bot tokenı ve Chat ID’nin ayar ekranlarında maskelenmesi. Gizli alan boş bırakıldığında kayıtlı değer korunur. Son5 karekter görünür**
- **PHP 7.0 üstü destekliyordu bunu php 8.2 ve üstü yaptım**

## Sistem gereksinimleri

- **PHP 8.2 veya üzeri.** PHP7.0 dan yükseltildi
- MySQL 8 veya InnoDB ve `utf8mb4` destekleyen uyumlu bir MariaDB sürümü.
- PHP `PDO MySQL` eklentisi.
- E-posta ve Telegram bağlantıları için PHP `cURL` ve `OpenSSL` eklentileri.
- PHP oturumlarının etkin olması.
- `mbstring` önerilir; uygulamanın bazı metin işlemlerinde alternatif kullanım bulunur.
- Apache kullanılıyorsa `.htaccess` desteği; Nginx için eşdeğer erişim kuralları.
- Canlı kullanımda HTTPS.

## Yeni kurulum

### 1. Veritabanını oluşturun

Hosting kontrol panelinden boş bir MySQL veritabanı ve yalnızca bu veritabanına erişebilen bir kullanıcı oluşturun.

### 2. Kurulum SQL dosyasını içe aktarın

phpMyAdmin’de yeni veritabanını seçin, **İçe Aktar** bölümünü açın, `Database/install-schema.sql` **Sorun yaşarsanız hazır domaintakip.sql içeri aktarın bu sql için admin: Admin Şifre: Admin10203040 Gizli Soru: serce olarak girebilirsiniz.** iç dosyasını seçip içe aktarın. Bu dosya yalnızca tablo yapısını içerir; canlı domain, kullanıcı veya e-posta ayarı verisi içermez.

### 3. Veritabanı bağlantısını yapılandırın

`Domain/config/database.example.php` dosyasını `Domain/config/database.php` adıyla kopyalayın ve hosting sağlayıcınızın verdiği veritabanı sunucusu, adı, kullanıcı adı ve parolasını girin. Gerçek `database.php` dosyası gizli bilgiler içerdiği için GitHub’a eklenmez.

### 4. Dosyaları yükleyin

Proje dosyalarını sitenizin ana dizinine veya bir alt klasöre yükleyin. Uygulamanın kök dizini `Domain` klasörüdür. Örneğin bu klasör `public_html/domain` altındaysa uygulama adresi `https://alanadiniz.com/domain/` olur.

### 5. İlk yönetici hesabını oluşturun

SSH/terminal üzerinden proje ana dizininde şu komutu çalıştırın:

```sh
php Domain/install/create-admin.php
```

Bu araç yalnızca komut satırından çalışır ve veritabanında zaten bir kullanıcı varsa yeni hesap oluşturmaz.

**İlk giriş bilgileri:**

- Kullanıcı adı: `Admin`
- Şifre: `Admin10203040`
- Gizli soru: `En sevdiğiniz hayvan nedir?`
- Gizli soru cevabı: `serce`

İlk girişinizden sonra şifreyi ve e-posta adresini **Profilim** sayfasından değiştirin. Şifre ve gizli soru cevabı veritabanına hash’lenerek kaydedilir.

### 6. Bildirimleri ve zamanlanmış görevleri ayarlayın

SMTP ayarlarını **Mail Ayarları** sayfasından, Telegram botu ve sohbet bilgisini **Telegram Ayarları** sayfasından girin. Süre kontrolünün her gün çalışması için hosting zamanlayıcısına aşağıdaki iki görevi ekleyin:

```sh
php /tam/yol/Domain/cron/check-notifications.php
php /tam/yol/Domain/cron/check-hosting-notifications.php
```

Alt kullanıcıların destek talebi açabilmesi için yönetici panelindeki **Teknik Destek** sayfasından destek alanını etkinleştirin.

## Mevcut kurulumu güncelleme

`Database/install-schema.sql` yalnızca **boş ve yeni** veritabanına yüklenmelidir. Mevcut veritabanına bu dosyayı yüklemeyin. Önce yedek alın; ardından phpMyAdmin’de `Domain/config/database.php` dosyasında tanımlı olan veritabanını seçip aşağıdaki migration dosyalarını sırayla içe aktarın:
**NOT eğer domaintakip.sql yüklediyseniz alttaki dosyaları yüklemenize gerek yok**
1. `Domain/migrations/accounts-and-tenant-isolation.sql`
2. `Domain/migrations/telegram-notifications.sql` — eksik eski Telegram sütunlarını ekler.
3. `Domain/migrations/telegram-per-user.sql`
4. `Domain/migrations/member-center.sql`

Migration işlemleri tamamlandıktan sonra uygulama dosyalarını yükleyin. Sunucudaki `Domain/config/database.php` dosyasının üzerine yazmayın. Canlı veri veya gizli bilgi içerebilecek eski SQL yedekleri depoya eklenmez.

## phpMyAdmin ile SQL yükleme

**Yeni kurulum:** Boş veritabanını oluşturup seçin → **İçe Aktar** → `Database/install-schema.sql` dosyasını seçin → SQL biçimini koruyup **İçe aktar** düğmesine basın. Ardından bağlantı dosyasını yapılandırın ve ilk yönetici oluşturma komutunu çalıştırın.

**Mevcut kurulum:** Önce veritabanı yedeği alın → uygulamanın kullandığı veritabanını seçin → yukarıdaki dört migration dosyasını sırayla içe aktarın. Tam veritabanı yedeğini veya yeni kurulum şemasını mevcut veritabanına yüklemeyin.

## Hesap ve bildirim davranışı

- Yönetici alt kullanıcıları yönetir; her alt kullanıcı kendi domain, hosting, borç, Telegram ayarı, duyuru ve destek kayıtlarına erişir.
- Kullanıcı silindiğinde o kullanıcıya ait domain, hosting ve borç kayıtları ile Telegram ayarı ve destek görüşmesi de silinir.
- Yönetici tüm etkin alt kullanıcılara veya yalnızca seçtiği kullanıcıya panel bildirimi gönderebilir.
- Otomatik bildirim günleri merkezi ayardan belirlenir. Telegram gönderimi, ilgili kaydın sahibinin Telegram ayarını kullanır.

## Özelleştirilebilir dosyalar

- Ana sayfa tasarımı ve mobil stiller: `Domain/assets/css/style.css`
- Genel sayfa üstbilgisi ve altbilgisi: `Domain/includes/site-header.php`, `Domain/includes/site-footer.php`
- Yönetim paneli menüsü: `Domain/admin/_admin-header.php`
- Tema ve arayüz davranışları: `Domain/assets/js/`
- Yönetim sayfaları ve işlevler: `Domain/admin/`, `Domain/api/`, `Domain/includes/`, `Domain/cron/`

Veritabanı sütunlarını, kullanıcı sahipliği kontrollerini, URL’leri ve entegrasyon adlarını değiştirmeden önce bunların bağlı olduğu kodu ve mevcut verileri birlikte değerlendirin.

## Üçüncü taraf kütüphane

E-posta gönderiminde kullanılan PHPMailer, kendi LGPL-2.1 lisansı ve GPL Cooperation Commitment koşullarına tabidir. Ayrıntılar için [`THIRD-PARTY-NOTICES.md`](THIRD-PARTY-NOTICES.md) dosyasına ve [PHPMailer lisansına](https://github.com/PHPMailer/PHPMailer/blob/master/LICENSE) bakın.
