-- Run once in phpMyAdmin with the etawid database selected.

CREATE TABLE IF NOT EXISTS port_turnover_settings (
    id TINYINT UNSIGNED NOT NULL,
    anilao_origin ENUM('Anilao', 'Talaga') NOT NULL DEFAULT 'Anilao',
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

INSERT IGNORE INTO port_turnover_settings (id, anilao_origin) VALUES (1, 'Anilao');
