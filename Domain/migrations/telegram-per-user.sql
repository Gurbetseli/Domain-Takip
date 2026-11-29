-- Repeatable: run this in the application's selected database.
-- Existing shared Telegram settings are copied to the first owner account once.
CREATE TABLE IF NOT EXISTS telegram_user_settings (
    user_id INT NOT NULL,
    telegram_enabled TINYINT(1) NOT NULL DEFAULT 0,
    telegram_bot_token VARCHAR(255) DEFAULT NULL,
    telegram_chat_id VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    KEY telegram_user_enabled (telegram_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT IGNORE INTO telegram_user_settings (user_id, telegram_enabled, telegram_bot_token, telegram_chat_id)
SELECT owner_account.id, old_settings.telegram_enabled, old_settings.telegram_bot_token, old_settings.telegram_chat_id
FROM admin_users AS owner_account
CROSS JOIN (
    SELECT telegram_enabled, telegram_bot_token, telegram_chat_id
    FROM mail_settings
    ORDER BY id ASC
    LIMIT 1
) AS old_settings
WHERE owner_account.account_role = 'owner'
ORDER BY owner_account.id ASC
LIMIT 1;
