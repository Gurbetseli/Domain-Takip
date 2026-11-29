-- Safe to rerun against the database used by Domain/config/database.php.
-- Each column is added only when it is missing from the selected database.
SET @telegram_add_enabled = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mail_settings' AND COLUMN_NAME = 'telegram_enabled') = 0,
    'ALTER TABLE `mail_settings` ADD COLUMN `telegram_enabled` TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE telegram_stmt FROM @telegram_add_enabled;
EXECUTE telegram_stmt;
DEALLOCATE PREPARE telegram_stmt;

SET @telegram_add_token = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mail_settings' AND COLUMN_NAME = 'telegram_bot_token') = 0,
    'ALTER TABLE `mail_settings` ADD COLUMN `telegram_bot_token` VARCHAR(255) DEFAULT NULL',
    'SELECT 1'
);
PREPARE telegram_stmt FROM @telegram_add_token;
EXECUTE telegram_stmt;
DEALLOCATE PREPARE telegram_stmt;

SET @telegram_add_chat = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mail_settings' AND COLUMN_NAME = 'telegram_chat_id') = 0,
    'ALTER TABLE `mail_settings` ADD COLUMN `telegram_chat_id` VARCHAR(255) DEFAULT NULL',
    'SELECT 1'
);
PREPARE telegram_stmt FROM @telegram_add_chat;
EXECUTE telegram_stmt;
DEALLOCATE PREPARE telegram_stmt;

CREATE TABLE IF NOT EXISTS telegram_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    notification_type VARCHAR(16) NOT NULL,
    entity_id INT NOT NULL,
    days_remaining INT NOT NULL,
    notified_on DATE NOT NULL,
    sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(16) NOT NULL,
    error_message TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY telegram_daily_notice (notification_type, entity_id, days_remaining, notified_on),
    KEY telegram_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
