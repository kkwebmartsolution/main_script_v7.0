-- Select the existing school database before importing in phpMyAdmin.
-- WhatsApp AI and Cashfree wallet. Existing tables and balances are preserved.
-- Amounts are in paise. Configure credentials in the Superadmin wallet.
CREATE TABLE IF NOT EXISTS wa_ai_settings (
 branch_id INT NOT NULL PRIMARY KEY, model VARCHAR(64) NOT NULL,
 wa_key TEXT NOT NULL, ai_key TEXT NOT NULL, auto_reply TINYINT NOT NULL DEFAULT 0,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS wa_ai_hooks (
 branch_id INT NOT NULL PRIMARY KEY,
 account_id VARCHAR(80) NOT NULL UNIQUE,
 hook_id VARCHAR(80) NOT NULL UNIQUE,
 signing_key TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS wa_ai_inbox (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 branch_id INT NOT NULL, hook_id VARCHAR(80) NOT NULL,
 message_hash CHAR(64) NOT NULL, payload TEXT NULL,
 status VARCHAR(64) NOT NULL, phone_tail CHAR(4) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY dedupe (branch_id,message_hash),
 KEY pending (status,id), KEY history (branch_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS wa_ai_exam_menu (
 chat_key CHAR(64) NOT NULL PRIMARY KEY,
 selection TEXT NOT NULL,
 expires_at TIMESTAMP NOT NULL,
 KEY expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wa_ai_wallet (
 branch_id INT PRIMARY KEY, paise BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS wa_ai_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, branch_id INT NOT NULL,
 reference VARCHAR(64) NOT NULL UNIQUE, paise INT NOT NULL,
 state VARCHAR(16) NOT NULL, mode VARCHAR(12) NOT NULL DEFAULT '',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY history(branch_id,id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS wa_ai_cashfree (
 id INT PRIMARY KEY, mode VARCHAR(12) NOT NULL, credentials TEXT NOT NULL
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS wa_ai_payu (
 id INT PRIMARY KEY, mode VARCHAR(12) NOT NULL, credentials TEXT NOT NULL
) ENGINE=InnoDB;
