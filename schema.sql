-- สคริปต์สร้างตารางฐานข้อมูล MySQL / MariaDB
-- สำหรับ Dashboard ระยะเวลารอพบแพทย์ของผู้ป่วยนัดหมาย
-- นำเข้าไฟล์นี้ผ่าน phpMyAdmin หรือ MySQL CLI

CREATE TABLE IF NOT EXISTS `dashboard_daily` (
  `service_date` DATE NOT NULL,
  `total_count` INT NOT NULL DEFAULT 0,
  `rows_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`service_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dashboard_daily_all` (
  `service_date` DATE NOT NULL,
  `total_count` INT NOT NULL DEFAULT 0,
  `rows_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`service_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dashboard_config` (
  `config_key` VARCHAR(64) NOT NULL,
  `value_json` LONGTEXT NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dashboard_uploads` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `file_name` VARCHAR(255) NOT NULL,
  `file_size` BIGINT NOT NULL DEFAULT 0,
  `sheet_name` VARCHAR(255) DEFAULT NULL,
  `mode` VARCHAR(32) NOT NULL DEFAULT 'append',
  `date_from` DATE DEFAULT NULL,
  `date_to` DATE DEFAULT NULL,
  `days_count` INT NOT NULL DEFAULT 0,
  `total_rows` INT NOT NULL DEFAULT 0,
  `used_rows` INT NOT NULL DEFAULT 0,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_uploads_name` (`file_name`),
  INDEX `idx_uploads_at` (`uploaded_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
