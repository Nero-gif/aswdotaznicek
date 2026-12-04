-- Databázové schéma pro webový dotazník (kompatibilní s MySQL 8.0+ i MariaDB 10.6+)
-- Kódování: utf8mb4 (podpora české diakritiky i emoji)

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS responses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_hash CHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    PRIMARY KEY (id),
    INDEX idx_responses_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS response_answers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    response_id BIGINT UNSIGNED NOT NULL,
    question_key VARCHAR(64) NOT NULL,
    question_type VARCHAR(32) NOT NULL,
    answer_text TEXT NULL,
    answer_number INT NULL,
    answer_json LONGTEXT NULL,
    PRIMARY KEY (id),
    INDEX idx_answers_response_id (response_id),
    INDEX idx_answers_question_key (question_key),
    CONSTRAINT fk_answers_response
        FOREIGN KEY (response_id) REFERENCES responses (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
