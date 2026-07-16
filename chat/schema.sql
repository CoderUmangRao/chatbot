-- ═══════════════════════════════════════
-- LIVE CHAT SYSTEM — DATABASE SCHEMA
-- ═══════════════════════════════════════

CREATE TABLE IF NOT EXISTS `chat_sessions` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` VARCHAR(64) NOT NULL UNIQUE,
  `name`       VARCHAR(100) NOT NULL,
  `phone`      VARCHAR(20) NOT NULL,
  `page_url`   VARCHAR(500) DEFAULT '',
  `status`     ENUM('waiting','active','closed') DEFAULT 'waiting',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `session_id` VARCHAR(64) NOT NULL,
  `sender`     ENUM('user','agent') NOT NULL,
  `message`    TEXT NOT NULL,
  `is_read`    TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_session` (`session_id`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
