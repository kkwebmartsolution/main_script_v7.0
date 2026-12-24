-- WhatsApp and fees update for an existing Ramom installation (MySQL / MariaDB).
-- Select the school database in phpMyAdmin, then import this file.
-- No credentials, message history or wallet balances are copied from another school.
-- Deploy the updated PHP files too. The approved templates and rates are defined
-- in Whatsapp_broadcast_model.php and Whatsapp_wallet_model.php, not in SQL.
-- fees_reminder = 25 paise, school_announcement = 95 paise per accepted message.
-- The legacy whatsapp_broadcast_templates table is unused and left untouched.

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'branch' AND column_name = 'whatsapp_status'
), 'DO 0', 'ALTER TABLE `branch` ADD COLUMN `whatsapp_status` TINYINT(1) NOT NULL DEFAULT 1');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'branch' AND column_name = 'whatsapp_api_url'
), 'DO 0', 'ALTER TABLE `branch` ADD COLUMN `whatsapp_api_url` VARCHAR(255) NULL');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'branch' AND column_name = 'whatsapp_api_key'
), 'DO 0', 'ALTER TABLE `branch` ADD COLUMN `whatsapp_api_key` VARCHAR(255) NULL');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'branch' AND column_name = 'whatsapp_template_name'
), 'DO 0', 'ALTER TABLE `branch` ADD COLUMN `whatsapp_template_name` VARCHAR(100) NULL');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'branch' AND column_name = 'whatsapp_student_notification'
), 'DO 0', 'ALTER TABLE `branch` ADD COLUMN `whatsapp_student_notification` TINYINT(1) NOT NULL DEFAULT 0');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'branch' AND column_name = 'whatsapp_parent_notification'
), 'DO 0', 'ALTER TABLE `branch` ADD COLUMN `whatsapp_parent_notification` TINYINT(1) NOT NULL DEFAULT 0');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

CREATE TABLE IF NOT EXISTS whatsapp_queue (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    branch_id INT NULL,
    recipient VARCHAR(64) NOT NULL,
    template_name VARCHAR(255) NOT NULL,
    parameters MEDIUMTEXT NULL,
    api_url TEXT NULL,
    api_key TEXT NULL,
    status TINYINT UNSIGNED NOT NULL DEFAULT 0,
    response MEDIUMTEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    KEY pending_messages (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Select the existing school database before importing in phpMyAdmin.
-- WhatsApp wallet, AI settings and payment gateway tables.
-- Amounts are in paise. Configure credentials in the Superadmin wallet.
CREATE TABLE IF NOT EXISTS wa_ai_settings (
 branch_id INT NOT NULL PRIMARY KEY, model VARCHAR(64) NOT NULL,
 wa_key TEXT NOT NULL, ai_key TEXT NOT NULL, auto_reply TINYINT NOT NULL DEFAULT 0,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wa_ai_hooks (
 branch_id INT NOT NULL PRIMARY KEY,
 account_id VARCHAR(80) NOT NULL UNIQUE,
 hook_id VARCHAR(80) NOT NULL UNIQUE,
 signing_key TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wa_ai_inbox (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 branch_id INT NOT NULL, hook_id VARCHAR(80) NOT NULL,
 message_hash CHAR(64) NOT NULL, payload TEXT NULL,
 status VARCHAR(64) NOT NULL, phone_tail CHAR(4) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY dedupe (branch_id,message_hash),
 KEY pending (status,id), KEY history (branch_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wa_ai_exam_menu (
 chat_key CHAR(64) NOT NULL PRIMARY KEY,
 selection TEXT NOT NULL,
 expires_at TIMESTAMP NOT NULL,
 KEY expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wa_ai_wallet (
 branch_id INT PRIMARY KEY, paise BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wa_ai_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, branch_id INT NOT NULL,
 reference VARCHAR(64) NOT NULL UNIQUE, paise INT NOT NULL,
 state VARCHAR(16) NOT NULL, mode VARCHAR(12) NOT NULL DEFAULT '',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY history(branch_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS wa_ai_cashfree (
 id INT PRIMARY KEY, mode VARCHAR(12) NOT NULL, credentials TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS wa_ai_payu (
 id INT PRIMARY KEY, mode VARCHAR(12) NOT NULL, credentials TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @wa_ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'wa_ai_transactions' AND column_name = 'mode'
), 'DO 0', 'ALTER TABLE `wa_ai_transactions` ADD COLUMN `mode` VARCHAR(12) NOT NULL DEFAULT ''''');
PREPARE wa_stmt FROM @wa_ddl;
EXECUTE wa_stmt;
DEALLOCATE PREPARE wa_stmt;

-- Use the local auto-increment ID. Existing payment references stay unchanged.
INSERT INTO payment_types (name, branch_id)
SELECT 'UPI', 0 FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM payment_types WHERE branch_id = 0 AND LOWER(TRIM(name)) = 'upi'
);

SET @wa_ddl = NULL;
