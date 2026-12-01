-- Visitor Photo Slideshow - import via phpMyAdmin (Import tab)
CREATE DATABASE IF NOT EXISTS visitor_slideshow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE visitor_slideshow;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visitors (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  consent_given TINYINT(1) NOT NULL DEFAULT 0,
  consent_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_visit_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visitor_id INT UNSIGNED NOT NULL,
  batch_id VARCHAR(32) NOT NULL,
  filename VARCHAR(64) NOT NULL UNIQUE,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(50) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  consent TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  CONSTRAINT fk_photos_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
  INDEX idx_status_consent (status, consent),
  INDEX idx_visitor (visitor_id),
  INDEX idx_batch (batch_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
 ('slideshow_duration','7'),('slideshow_enabled','1'),('auto_approve','1'),('poll_interval','10');

-- Default admin: username "admin", password "ChangeMe@123"  (CHANGE IT after first login: Admin > Settings)
INSERT IGNORE INTO admins (username, password_hash) VALUES ('admin', '$2y$10$DbviKAGTlzzRDKFe7krOFeDPDEaMpGb2LA8BpRHZcnL4lk/hV2yda');
