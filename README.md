## Önemli Bilgilendirme

Bu yazılımı sıfırdan ben geliştirmedim. Temel aldığı script, R10 platformunda BatuhanCLSKN tarafından ücretsiz olarak paylaşılmıştır.
Scripti kendi kullanımım için kullanırken bazı bölümlerinde düzenlemeler ve geliştirmeler yaptım. Ortaya çıkan bu sürümü de ücretsiz olarak paylaşıyorum. Yazılımın ilk sürümünü hazırlayıp toplulukla paylaşan Batuhan Bey’e teşekkür ederim.

[BatuhanCLSKN’in R10 profili](https://www.r10.net/profil/102836-batuhanclskn.html)



# Gurbetseli Domain Takip / Domain & Hosting Tracker

**Türkçe:** PHP 8.2+ ile hazırlanmış, çok kullanıcılı domain, hosting ve borç takip uygulaması. SMTP ve kullanıcıya özel Telegram uyarıları, yönetici duyuruları ve teknik destek alanı içerir.

**English:** A multi-user domain, hosting, and debt tracking application built for PHP 8.2+. Includes SMTP and per-user Telegram alerts, admin announcements, and a support center.

## Özellikler / Features

### Türkçe

- Domain bitiş tarihleri, durumları ve WHOIS bilgilerinin takibi.
- Hosting paketleri, sağlayıcı, başlangıç/bitiş tarihi ve ücret takibi.
- Müşteri borç kayıtları.
- Süre uyarılarının SMTP e-postası veya kullanıcıya ait Telegram botu/sohbeti ile gönderilmesi.
- Yönetici tarafından alt kullanıcı oluşturma, bilgilerini düzenleme, üyeliği açma/kapatma ve silme.
- Her alt kullanıcının domain, hosting ve borç verisinin diğer hesaplardan ayrılması.
- Panel içi duyurular: yönetici tüm etkin kullanıcılara veya tek bir üyeye duyuru gönderebilir.
- Teknik destek talepleri ve yanıtları. Yönetici özelliği panelden açıp kapatabilir.
- Kişisel profil ve güvenlik sorusu yönetimi; CSRF koruması, parola hashleme ve başarısız giriş sınırlaması.
- Mobil uyumlu arayüz ve saklanan açık/koyu tema tercihi.
- Kaydedilmiş SMTP parolası ile Telegram tokenı/Chat ID ekranda maskelenir. Gizli bilgi alanı boş bırakılırsa kayıtlı değer korunur.

### English

- Track domain expiration dates, status, and WHOIS data.
- Track hosting plans, providers, start/end dates, and prices.
- Maintain customer debt records.
- Send expiry alerts by SMTP email or each user's own Telegram bot/chat.
- Admin controls for creating, editing, activating/deactivating, and deleting sub-users.
- Isolated domain, hosting, and debt records for each account.
- In-app announcements: admins can notify all active members or one selected member.
- Support tickets and replies; the admin can enable or disable the support area.
- Profile and security-question management, CSRF protection, password hashing, and failed-login throttling.
- Responsive interface with a saved light/dark theme preference.
- Saved SMTP passwords and Telegram tokens/chat IDs are masked in settings. Leaving a secret field empty keeps its saved value.

## Requirements / Gereksinimler

- PHP 8.2 or newer / PHP 8.2 veya üzeri.
- MySQL-compatible database with InnoDB and `utf8mb4` support.
- PHP extensions: PDO MySQL, cURL, OpenSSL, and Sessions. `mbstring` is recommended.
- Apache hosting that permits `.htaccess`, or equivalent web-server rules.
- HTTPS is strongly recommended for production.

## Fresh installation / Yeni kurulum

1. Create an empty MySQL database and a database user with privileges for that database.
2. Select that database in phpMyAdmin, open **Import**, and import `Database/install-schema.sql`. This file contains the table structure only; it has no live domain records, user records, or mail settings.
3. Copy `Domain/config/database.example.php` to `Domain/config/database.php`. Add the database host, database name, user, and password from your hosting control panel. `database.php` is intentionally excluded from Git.
4. Upload the project files to the web root or a subfolder. The `Domain` folder is the application root; point the site to it or open its URL, for example `/domain/`.
5. Run the one-time administrator creator from a terminal/SSH session at the project root:

   ```sh
   php Domain/install/create-admin.php
   ```

   The script is CLI-only and refuses to run if any account already exists.
6. Sign in at `Domain/admin/login.php`, then immediately change the initial password and replace the placeholder email from **Profilim**.
7. Add SMTP settings in **Mail Ayarları** and/or configure a bot and chat in **Telegram Ayarları**. Configure the hosting scheduler to run both scripts daily:

   ```sh
   php /absolute/path/to/Domain/cron/check-notifications.php
   php /absolute/path/to/Domain/cron/check-hosting-notifications.php
   ```

8. Enable the support center in **Teknik Destek** if sub-users should be able to open tickets.

### Initial owner credentials / İlk yönetici bilgileri

- Username / Kullanıcı adı: `Admin`
- Password / Şifre: `Admin10203040`
- Security question / Gizli soru: `En sevdiğiniz hayvan nedir?`
- Security answer / Gizli cevap: `serce`

The installer stores the password and answer as hashes. Change the initial password and email immediately after the first sign-in. Do not reuse these initial credentials on an internet-facing production site.

## Updating an existing installation / Mevcut kurulumu güncelleme

Do **not** import `Database/install-schema.sql` into an existing database. It is only for a new, empty database. Back up the current database first, then select the exact database used by `Domain/config/database.php` in phpMyAdmin and run these migrations one by one:

1. `Domain/migrations/accounts-and-tenant-isolation.sql`
2. `Domain/migrations/telegram-notifications.sql` (repeatable; adds legacy Telegram columns only if they are missing)
3. `Domain/migrations/telegram-per-user.sql`
4. `Domain/migrations/member-center.sql`

Upload the updated application files after the migrations complete. Do not upload `Domain/config/database.php` over your server's configuration. The SQL backups in the project root and `Domain/migrations/Komple-1.sql` are intentionally excluded because historical exports may contain live records or credentials.

### SQL import in phpMyAdmin / phpMyAdmin ile SQL yükleme

**Fresh database:** Create/select an empty database → **Import** → choose `Database/install-schema.sql` → keep the default SQL format → **Import/Go**. Then configure `database.php` and run the CLI owner creator.

**Existing database:** Create a backup first → select the application's current database → use **Import** for each migration file in the order above, or open the SQL tab and paste one migration at a time. Do not import the full schema dump on an existing database, and do not run historical full backups as migrations.

## Account behavior / Hesap davranışı

- The owner creates and manages sub-users. Each sub-user can access only their own domain, hosting, debt, Telegram settings, announcements, and support tickets.
- Deleting a sub-user permanently deletes that account's domain, hosting, and debt records as well as its Telegram settings and support conversation.
- Announcements are shown in the user's panel and notification count. Support is available only while enabled by the owner.
- Notification days are configured centrally in **Mail Ayarları**. Telegram delivery uses the settings belonging to the record owner.

## Customization / Özelleştirme

- Main theme and responsive styles: `Domain/assets/css/style.css`.
- Public site header/footer: `Domain/includes/site-header.php` and `Domain/includes/site-footer.php`.
- Signed-in navigation: `Domain/admin/_admin-header.php`.
- Front-end behavior and theme preference: `Domain/assets/js/`.
- Domain/hosting pages and server logic: `Domain/admin/`, `Domain/api/`, `Domain/includes/`, and `Domain/cron/`.

Before customizing, keep the database column names, ownership checks, URLs, and migration order intact unless all dependent code and existing data are updated together.

## License / Lisans

The application code is licensed under the MIT License; see [`LICENSE`](LICENSE). Bundled PHPMailer is a separate dependency under LGPL-2.1 with the GPL Cooperation Commitment. See [`THIRD-PARTY-NOTICES.md`](THIRD-PARTY-NOTICES.md) and the upstream [PHPMailer license](https://github.com/PHPMailer/PHPMailer/blob/master/LICENSE). The MIT license does not change PHPMailer's license.
