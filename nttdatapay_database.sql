-- Run once per Ramom database. No changes to existing fee records.
CREATE TABLE IF NOT EXISTS payment_gateway_settings (
 branch_id INT PRIMARY KEY, enabled TINYINT NOT NULL DEFAULT 0,
 environment ENUM('uat','production') NOT NULL DEFAULT 'uat',
 product ENUM('NSE','BSE') NOT NULL DEFAULT 'NSE',
 updated_by INT NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 branch_id INT NOT NULL, enroll_id INT NOT NULL, allocation_id INT NOT NULL, type_id INT NOT NULL,
 environment ENUM('uat','production') NOT NULL, merchant_id VARCHAR(15) NOT NULL,
 merchant_ref VARCHAR(50) NOT NULL UNIQUE, atom_id VARCHAR(25), product VARCHAR(10) NOT NULL,
 amount DECIMAL(12,2) NOT NULL, fine DECIMAL(12,2) NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'INR',
 candidate_atom_id VARCHAR(25),
 status ENUM('pending','success','failed','cancelled','review') DEFAULT 'pending' NOT NULL,
 code VARCHAR(30), receipt_id INT UNIQUE, created_at DATETIME NOT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 next_check DATETIME, UNIQUE(environment,merchant_id,atom_id),
 INDEX(branch_id,environment,status,created_at), INDEX(status,next_check),
 FOREIGN KEY(branch_id) REFERENCES payment_gateway_settings(branch_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_fee_items (
 transaction_id BIGINT UNSIGNED NOT NULL, allocation_id INT NOT NULL, type_id INT NOT NULL,
 amount DECIMAL(12,2) NOT NULL, fine DECIMAL(12,2) NOT NULL, receipt_id INT UNIQUE,
 PRIMARY KEY(transaction_id,allocation_id,type_id),
 FOREIGN KEY(transaction_id) REFERENCES payment_transactions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_callbacks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, transaction_id BIGINT UNSIGNED NULL,
 digest CHAR(64) NOT NULL, result VARCHAR(40) NOT NULL, received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(digest), FOREIGN KEY(transaction_id) REFERENCES payment_transactions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_refunds (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, transaction_id BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(45) NOT NULL UNIQUE, gateway_ref VARCHAR(50), amount DECIMAL(12,2) NOT NULL,
 status VARCHAR(100) NOT NULL DEFAULT 'unknown', code VARCHAR(30), requested_by INT NOT NULL,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(transaction_id) REFERENCES payment_transactions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_settlements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, transaction_id BIGINT UNSIGNED NOT NULL,
 utr VARCHAR(100) NOT NULL, settled_at DATETIME NOT NULL, state VARCHAR(40) NOT NULL,
 refund_ref VARCHAR(50) NOT NULL, gross DECIMAL(14,2) NOT NULL, net DECIMAL(14,2) NOT NULL,
 status VARCHAR(60) NOT NULL, UNIQUE(transaction_id,utr,state,refund_ref), INDEX(settled_at),
 FOREIGN KEY(transaction_id) REFERENCES payment_transactions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_gateway_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, transaction_id BIGINT UNSIGNED NULL,
 branch_id INT NOT NULL, environment VARCHAR(12) NOT NULL, operation VARCHAR(24) NOT NULL,
 result VARCHAR(150) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(branch_id,environment,id), FOREIGN KEY(transaction_id) REFERENCES payment_transactions(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_reconciliation_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, transaction_id BIGINT UNSIGNED NOT NULL,
 result VARCHAR(50) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(transaction_id) REFERENCES payment_transactions(id)
) ENGINE=InnoDB;

INSERT INTO payment_types(name,branch_id)
SELECT 'NTT DATA',0 WHERE NOT EXISTS (SELECT 1 FROM payment_types WHERE name='NTT DATA' AND branch_id=0);
