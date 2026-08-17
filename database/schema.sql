-- PDF to Word Converter Database Schema
-- MySQL 5.7+ / MariaDB 10.3+

CREATE DATABASE IF NOT EXISTS `pdf_converter`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pdf_converter`;

-- Uploaded PDF files
CREATE TABLE IF NOT EXISTS `uploads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `filename` VARCHAR(255) NOT NULL COMMENT 'Stored encrypted/hashed filename',
  `original_name` VARCHAR(255) NOT NULL,
  `filesize` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `pages` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'uploading', 'ready', 'queued', 'converting', 'completed', 'failed', 'expired', 'deleted') NOT NULL DEFAULT 'pending',
  `mime_type` VARCHAR(100) DEFAULT 'application/pdf',
  `encryption_iv` VARCHAR(64) DEFAULT NULL,
  `error_message` TEXT DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Conversion history
CREATE TABLE IF NOT EXISTS `history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `upload_id` INT UNSIGNED NOT NULL,
  `output_file` VARCHAR(255) NOT NULL,
  `output_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `conversion_time` DECIMAL(10, 3) NOT NULL DEFAULT 0 COMMENT 'Seconds',
  `status` ENUM('success', 'failed') NOT NULL DEFAULT 'success',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_upload` (`upload_id`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `fk_history_upload`
    FOREIGN KEY (`upload_id`) REFERENCES `uploads` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Conversion queue for batch processing
CREATE TABLE IF NOT EXISTS `queue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `upload_id` INT UNSIGNED NOT NULL,
  `priority` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `status` ENUM('waiting', 'processing', 'done', 'failed') NOT NULL DEFAULT 'waiting',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `started_at` DATETIME DEFAULT NULL,
  `finished_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_priority` (`status`, `priority`),
  KEY `idx_upload` (`upload_id`),
  CONSTRAINT `fk_queue_upload`
    FOREIGN KEY (`upload_id`) REFERENCES `uploads` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Application settings (key-value)
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('theme', 'light'),
  ('auto_delete', '1'),
  ('expiration_hours', '24'),
  ('max_file_size_mb', '100'),
  ('notifications', '1')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
