-- PharmaStock schema. Import in phpMyAdmin (Import tab) or run: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS pharmastock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmastock;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,            -- bcrypt, salted by password_hash()
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change TINYINT(1) NOT NULL DEFAULT 0,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS medicines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  generic_name VARCHAR(100) NULL,
  category VARCHAR(40) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  reorder_level INT UNSIGNED NOT NULL DEFAULT 20,
  expiry_date DATE NOT NULL,
  supplier_name VARCHAR(100) NULL,
  supplier_contact_enc TEXT NULL,                 -- AES-256-GCM encrypted
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_movements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medicine_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  movement ENUM('IN','OUT') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  remarks VARCHAR(200) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  username VARCHAR(30) NULL,
  action VARCHAR(40) NOT NULL,
  details VARCHAR(500) NULL,
  ip_address VARCHAR(45) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (action, ip_address, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_alerts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  alert_type VARCHAR(40) NOT NULL,
  details VARCHAR(500) NOT NULL,
  username VARCHAR(30) NULL,
  ip_address VARCHAR(45) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
