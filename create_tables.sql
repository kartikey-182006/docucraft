-- Run this in phpMyAdmin or mysql CLI to create DocuCraft DB schema
CREATE DATABASE IF NOT EXISTS docucraft CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE docucraft;

-- users
CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','staff','viewer') NOT NULL DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- documents
CREATE TABLE IF NOT EXISTS documents (
  doc_id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  uploaded_by INT NOT NULL,
  status ENUM('pending','approved','rejected','signed') DEFAULT 'pending',
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  meta JSON NULL,
  FOREIGN KEY (uploaded_by) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- approvals (multi-step)
CREATE TABLE IF NOT EXISTS approvals (
  approval_id INT AUTO_INCREMENT PRIMARY KEY,
  doc_id INT NOT NULL,
  user_id INT NOT NULL,
  step_order INT DEFAULT 0,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  approved_at TIMESTAMP NULL DEFAULT NULL,
  comment TEXT,
  FOREIGN KEY (doc_id) REFERENCES documents(doc_id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX (doc_id),
  INDEX (user_id)
) ENGINE=InnoDB;

-- versions
CREATE TABLE IF NOT EXISTS versions (
  version_id INT AUTO_INCREMENT PRIMARY KEY,
  doc_id INT NOT NULL,
  changed_by INT NOT NULL,
  change_note TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  snapshot JSON NULL,
  FOREIGN KEY (doc_id) REFERENCES documents(doc_id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX (doc_id)
) ENGINE=InnoDB;

-- downloads (audit for PDF downloads / signatures)
CREATE TABLE IF NOT EXISTS downloads (
  download_id INT AUTO_INCREMENT PRIMARY KEY,
  doc_id INT NOT NULL,
  user_id INT NOT NULL,
  action ENUM('download','signed') NOT NULL,
  ip_address VARCHAR(45),
  user_agent VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (doc_id) REFERENCES documents(doc_id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX (doc_id),
  INDEX (user_id)
) ENGINE=InnoDB;
