-- Import into the school application's MySQL/MariaDB database.
CREATE TABLE IF NOT EXISTS question_papers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id INT UNSIGNED NOT NULL,
    session_id INT UNSIGNED NOT NULL,
    staff_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    section_id INT UNSIGNED NOT NULL,
    exam_title VARCHAR(200) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    questions MEDIUMTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY staff_papers (branch_id, session_id, staff_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
