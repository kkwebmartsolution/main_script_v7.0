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
