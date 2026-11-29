-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Anamakine: localhost
-- Üretim Zamanı: 29 Kas 2026, 22:06:32
-- Sunucu sürümü: 8.4.13
-- PHP Sürümü: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `tasarimlarim_domaintakip`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `account_role` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'owner',
  `parent_admin_id` int DEFAULT NULL,
  `security_question` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `security_answer_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `failed_login_attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `locked_until` datetime DEFAULT NULL,
  `security_failed_attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `security_locked_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password`, `email`, `created_at`, `account_role`, `parent_admin_id`, `security_question`, `security_answer_hash`, `is_active`, `failed_login_attempts`, `locked_until`, `security_failed_attempts`, `security_locked_until`) VALUES
(1, 'Admin', '$2y$10$xTgOyAdltyBCJCt86MHDSuB98iOACRK3IfXoBOsf2G17bceTZzK1u', 'admin@admin.com', '2025-05-26 21:58:00', 'owner', NULL, 'en sevdiğim kuş', '$2y$10$pjY2GxJU1ZIXi5WtymBg.ewE9gu4BsLYjJb2x44/Z1Oa3I/T8LB5K', 1, 0, NULL, 0, NULL),
(2, 'Demoalt', '$2y$10$ybChIP3hkQuPtLMEgWMOQerwUv06S29ex8y5VQMwW0HGbJBLHB0uS', 'demo@demo.com', '2026-11-29 20:04:41', 'member', 1, 'cevap 1020304050', '$2y$10$MU8gR.SDExTAyG9X/JZm2uEAGC54F7iFx3EPL21gpX8SL6fnz1Z/W', 1, 0, NULL, 0, NULL);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `app_settings`
--

CREATE TABLE `app_settings` (
  `id` tinyint UNSIGNED NOT NULL,
  `support_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `app_settings`
--

INSERT INTO `app_settings` (`id`, `support_enabled`, `updated_at`) VALUES
(1, 1, '2026-11-29 21:24:39');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `domains`
--

CREATE TABLE `domains` (
  `id` int NOT NULL,
  `domain_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registrar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creation_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `updated_date` date DEFAULT NULL,
  `status` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_servers` text COLLATE utf8mb4_unicode_ci,
  `last_checked` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `owner_user_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `hostings`
--

CREATE TABLE `hostings` (
  `id` int NOT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hosting_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `duration_months` int NOT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `owner_user_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `hostings`
--

INSERT INTO `hostings` (`id`, `customer_name`, `hosting_name`, `provider`, `start_date`, `expiry_date`, `duration_months`, `price`, `status`, `notes`, `created_at`, `updated_at`, `owner_user_id`) VALUES
(9, 'Osman', 'osmandomain.com', 'noktaweb', '2026-11-29', '2027-05-29', 6, 15.50, 'active', 'test hosting', '2026-11-29 20:06:57', '2026-11-29 20:06:57', 1),
(10, 'Osman', 'heposman.com', 'noktaweb', '2026-10-27', '2026-11-27', 1, 949.97, 'active', 'host', '2026-11-29 20:08:01', '2026-11-29 20:08:01', 1),
(11, 'yineosman', 'osmannnn.com', 'Noktaweb', '2026-09-29', '2026-10-29', 1, 5500.00, 'active', 'Hosting', '2026-11-29 20:08:50', '2026-11-29 20:08:50', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `hosting_mail_logs`
--

CREATE TABLE `hosting_mail_logs` (
  `id` int NOT NULL,
  `hosting_id` int NOT NULL,
  `days_remaining` int NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'sent',
  `error_message` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `mail_logs`
--

CREATE TABLE `mail_logs` (
  `id` int NOT NULL,
  `domain_id` int NOT NULL,
  `days_remaining` int NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'sent',
  `error_message` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `mail_settings`
--

CREATE TABLE `mail_settings` (
  `id` int NOT NULL,
  `smtp_host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_port` int NOT NULL DEFAULT '587',
  `smtp_secure` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'tls',
  `smtp_username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'Domain Takip Sistemi',
  `to_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_days` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '30,15,7,5,4,3,2,1',
  `enabled` tinyint(1) DEFAULT '1',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `telegram_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `telegram_bot_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telegram_chat_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `mail_settings`
--

INSERT INTO `mail_settings` (`id`, `smtp_host`, `smtp_port`, `smtp_secure`, `smtp_username`, `smtp_password`, `from_email`, `from_name`, `to_email`, `notification_days`, `enabled`, `updated_at`, `telegram_enabled`, `telegram_bot_token`, `telegram_chat_id`) VALUES
(1, 'mail.tasarimlarim.site', 587, 'tls', 'mailim@tasarimlarim.site', 'mailim1020', 'mailim@tasarimlarim.site', 'Domain Takip Sİstemi', 'benimmailim@gmail.com', '60,30,15,7,5,4,3,2,1', 1, '2026-11-29 22:02:13', 1, '45852354699:AAKjsalURHJrVuVq0rsL4', '854558466');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `simple_debts`
--

CREATE TABLE `simple_debts` (
  `id` int NOT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `owner_user_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `simple_debts`
--

INSERT INTO `simple_debts` (`id`, `customer_name`, `amount`, `reason`, `created_at`, `updated_at`, `owner_user_id`) VALUES
(8, 'Osman', 15500.00, 'borc verdim sonra veririrm dedi :)', '2026-11-29 20:05:55', '2026-11-29 20:05:55', 1);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `support_messages`
--

CREATE TABLE `support_messages` (
  `id` bigint UNSIGNED NOT NULL,
  `thread_id` bigint UNSIGNED NOT NULL,
  `sender_user_id` int NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `support_messages`
--

INSERT INTO `support_messages` (`id`, `thread_id`, `sender_user_id`, `is_admin`, `message`, `created_at`) VALUES
(1, 1, 2, 0, 'Test destek mesajı yazıyourm testTest destek mesajı yazıyourm testTest destek mesajı yazıyourm testTest destek mesajı yazıyourm testTest destek mesajı yazıyourm testTest destek mesajı yazıyourm test', '2026-11-29 21:23:15'),
(2, 1, 1, 1, 'deneme admin cevaplanadı', '2026-11-29 21:24:03'),
(3, 1, 2, 0, 'saddd', '2026-11-29 21:25:17');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `support_threads`
--

CREATE TABLE `support_threads` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` int NOT NULL,
  `subject` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('open','answered','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `support_threads`
--

INSERT INTO `support_threads` (`id`, `user_id`, `subject`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 'Test destek talebi baslıgı', 'closed', '2026-11-29 21:23:15', '2026-11-29 21:25:30');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `telegram_logs`
--

CREATE TABLE `telegram_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `notification_type` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` int NOT NULL,
  `days_remaining` int NOT NULL,
  `notified_on` date NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `error_message` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `telegram_user_settings`
--

CREATE TABLE `telegram_user_settings` (
  `user_id` int NOT NULL,
  `telegram_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `telegram_bot_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telegram_chat_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `telegram_user_settings`
--

INSERT INTO `telegram_user_settings` (`user_id`, `telegram_enabled`, `telegram_bot_token`, `telegram_chat_id`, `updated_at`) VALUES
(1, 1, '7854625878:545CgezuC1ADWFuVqasdDrfGS99', '9966442211', '2026-11-29 22:03:23');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `user_announcements`
--

CREATE TABLE `user_announcements` (
  `id` bigint UNSIGNED NOT NULL,
  `target_user_id` int NOT NULL,
  `sender_user_id` int NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Tablo döküm verisi `user_announcements`
--

INSERT INTO `user_announcements` (`id`, `target_user_id`, `sender_user_id`, `title`, `body`, `created_at`, `read_at`) VALUES
(1, 2, 1, 'Test Bildirim Başlık', 'Test bildirimi gönderiyorum Test bildirimi gönderiyorum', '2026-11-29 21:18:09', '2026-11-30 00:21:51'),
(2, 2, 1, 'Test2 baslık', 'Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum Test bildirimi gönderiyorum', '2026-11-29 21:18:23', '2026-11-30 00:21:51');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `whois_logs`
--

CREATE TABLE `whois_logs` (
  `id` int NOT NULL,
  `domain_id` int NOT NULL,
  `whois_data` text COLLATE utf8mb4_unicode_ci,
  `checked_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `admin_parent` (`parent_admin_id`);

--
-- Tablo için indeksler `app_settings`
--
ALTER TABLE `app_settings`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `domains`
--
ALTER TABLE `domains`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `domain_owner_name` (`owner_user_id`,`domain_name`),
  ADD KEY `expiry_date` (`expiry_date`),
  ADD KEY `domain_owner_expiry` (`owner_user_id`,`expiry_date`);

--
-- Tablo için indeksler `hostings`
--
ALTER TABLE `hostings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_name` (`customer_name`),
  ADD KEY `expiry_date` (`expiry_date`),
  ADD KEY `hosting_owner_expiry` (`owner_user_id`,`expiry_date`);

--
-- Tablo için indeksler `hosting_mail_logs`
--
ALTER TABLE `hosting_mail_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hosting_id` (`hosting_id`),
  ADD KEY `sent_at` (`sent_at`);

--
-- Tablo için indeksler `mail_logs`
--
ALTER TABLE `mail_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `domain_id` (`domain_id`),
  ADD KEY `sent_at` (`sent_at`);

--
-- Tablo için indeksler `mail_settings`
--
ALTER TABLE `mail_settings`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `simple_debts`
--
ALTER TABLE `simple_debts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_name` (`customer_name`),
  ADD KEY `debt_owner_created` (`owner_user_id`,`created_at`);

--
-- Tablo için indeksler `support_messages`
--
ALTER TABLE `support_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_message_thread` (`thread_id`,`created_at`),
  ADD KEY `support_message_sender` (`sender_user_id`);

--
-- Tablo için indeksler `support_threads`
--
ALTER TABLE `support_threads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_user_updated` (`user_id`,`updated_at`),
  ADD KEY `support_status_updated` (`status`,`updated_at`);

--
-- Tablo için indeksler `telegram_logs`
--
ALTER TABLE `telegram_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `telegram_daily_notice` (`notification_type`,`entity_id`,`days_remaining`,`notified_on`),
  ADD KEY `telegram_sent_at` (`sent_at`);

--
-- Tablo için indeksler `telegram_user_settings`
--
ALTER TABLE `telegram_user_settings`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `telegram_user_enabled` (`telegram_enabled`);

--
-- Tablo için indeksler `user_announcements`
--
ALTER TABLE `user_announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `announcement_target_created` (`target_user_id`,`created_at`),
  ADD KEY `announcement_sender` (`sender_user_id`);

--
-- Tablo için indeksler `whois_logs`
--
ALTER TABLE `whois_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `domain_id` (`domain_id`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `domains`
--
ALTER TABLE `domains`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- Tablo için AUTO_INCREMENT değeri `hostings`
--
ALTER TABLE `hostings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Tablo için AUTO_INCREMENT değeri `hosting_mail_logs`
--
ALTER TABLE `hosting_mail_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `mail_logs`
--
ALTER TABLE `mail_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Tablo için AUTO_INCREMENT değeri `mail_settings`
--
ALTER TABLE `mail_settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `simple_debts`
--
ALTER TABLE `simple_debts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Tablo için AUTO_INCREMENT değeri `support_messages`
--
ALTER TABLE `support_messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Tablo için AUTO_INCREMENT değeri `support_threads`
--
ALTER TABLE `support_threads`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Tablo için AUTO_INCREMENT değeri `telegram_logs`
--
ALTER TABLE `telegram_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `user_announcements`
--
ALTER TABLE `user_announcements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `whois_logs`
--
ALTER TABLE `whois_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=413;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `hosting_mail_logs`
--
ALTER TABLE `hosting_mail_logs`
  ADD CONSTRAINT `hosting_mail_logs_ibfk_1` FOREIGN KEY (`hosting_id`) REFERENCES `hostings` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `mail_logs`
--
ALTER TABLE `mail_logs`
  ADD CONSTRAINT `mail_logs_ibfk_1` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE CASCADE;

--
-- Tablo kısıtlamaları `whois_logs`
--
ALTER TABLE `whois_logs`
  ADD CONSTRAINT `whois_logs_ibfk_1` FOREIGN KEY (`domain_id`) REFERENCES `domains` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
