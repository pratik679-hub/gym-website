-- ============================================================
-- UNIVERSAL POWER HOUSE GYM — Complete Database Schema
-- Version: 1.0.0
-- Compatible: MySQL 5.7+ / MySQL 8.0+
-- Run: mysql -u root -p < database/schema.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `universal_powerhouse`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `universal_powerhouse`;

-- ── admins ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admins` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(100)    NOT NULL,
  `email`        VARCHAR(150)    NOT NULL UNIQUE,
  `password_hash`VARCHAR(255)    NOT NULL,
  `role`         ENUM('super_admin','admin','staff') NOT NULL DEFAULT 'admin',
  `is_active`    TINYINT(1)      NOT NULL DEFAULT 1,
  `last_login`   DATETIME                DEFAULT NULL,
  `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin: email=admin@uphgym.com  password=Admin@123 (CHANGE IMMEDIATELY)
INSERT INTO `admins` (`name`, `email`, `password_hash`, `role`) VALUES
('Super Admin', 'admin@uphgym.com',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'super_admin');

-- ── trainers ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `trainers` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`              VARCHAR(100)  NOT NULL,
  `specialization`    VARCHAR(100)  DEFAULT NULL,
  `experience_years`  TINYINT UNSIGNED DEFAULT 0,
  `phone`             VARCHAR(15)   DEFAULT NULL,
  `email`             VARCHAR(150)  DEFAULT NULL,
  `photo`             VARCHAR(255)  DEFAULT NULL,
  `bio`               TEXT          DEFAULT NULL,
  `instagram`         VARCHAR(100)  DEFAULT NULL,
  `is_active`         TINYINT(1)    NOT NULL DEFAULT 1,
  `sort_order`        TINYINT UNSIGNED DEFAULT 0,
  `created_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trainers` (`name`, `specialization`, `experience_years`, `sort_order`) VALUES
('Arjun Sharma',   'Strength & Conditioning',       8, 1),
('Rohan Patil',    'CrossFit & Functional Training', 6, 2),
('Priya Deshmukh', 'Weight Loss & HIIT',             5, 3),
('Vikram Joshi',   'Nutrition & Body Transformation',7, 4);

-- ── plans ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `plans` (
  `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `plan_name`       VARCHAR(100)  NOT NULL,
  `duration_months` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `price`           DECIMAL(10,2) NOT NULL,
  `description`     TEXT          DEFAULT NULL,
  `features`        JSON          DEFAULT NULL,
  `is_active`       TINYINT(1)    NOT NULL DEFAULT 1,
  `sort_order`      TINYINT UNSIGNED DEFAULT 0,
  `created_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `plans` (`plan_name`, `duration_months`, `price`, `description`, `features`, `sort_order`) VALUES
('Monthly',   1,  1500.00, 'Perfect for trying out our facilities',
 '["Full gym access","Locker facility","Basic workout plan","Cardio zone access","Free Wi-Fi"]', 1),
('Quarterly', 3,  3999.00, 'Most popular — great value for committed members',
 '["Everything in Monthly","Personal trainer (2x/week)","Nutrition consultation","Body composition analysis","Group classes included","Priority equipment access"]', 2),
('Yearly',    12, 11999.00,'Best value for serious athletes',
 '["Everything in Quarterly","Unlimited personal training","Monthly progress tracking","Diet plan included","Guest passes (2/month)","Free merchandise","Supplement discounts"]', 3);

-- ── members ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `members` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`             VARCHAR(100)  NOT NULL,
  `phone`            VARCHAR(15)   NOT NULL UNIQUE,
  `email`            VARCHAR(150)  DEFAULT NULL,
  `password_hash`    VARCHAR(255)  DEFAULT NULL,
  `date_of_birth`    DATE          DEFAULT NULL,
  `gender`           ENUM('male','female','other') DEFAULT NULL,
  `address`          TEXT          DEFAULT NULL,
  `emergency_contact`VARCHAR(100)  DEFAULT NULL,
  `emergency_phone`  VARCHAR(15)   DEFAULT NULL,
  `profile_photo`    VARCHAR(255)  DEFAULT NULL,
  `join_date`        DATE          NOT NULL,
  `status`           ENUM('active','inactive','suspended','expired') NOT NULL DEFAULT 'active',
  `assigned_trainer` INT UNSIGNED  DEFAULT NULL,
  `fitness_goal`     VARCHAR(50)   DEFAULT NULL,
  `notes`            TEXT          DEFAULT NULL,
  `last_login`       DATETIME      DEFAULT NULL,
  `created_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_members_phone`  (`phone`),
  KEY `idx_members_email`  (`email`),
  KEY `idx_members_status` (`status`),
  CONSTRAINT `fk_members_trainer` FOREIGN KEY (`assigned_trainer`)
    REFERENCES `trainers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── member_plans ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `member_plans` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `member_id`   INT UNSIGNED  NOT NULL,
  `plan_id`     INT UNSIGNED  NOT NULL,
  `start_date`  DATE          NOT NULL,
  `end_date`    DATE          NOT NULL,
  `status`      ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `assigned_by` INT UNSIGNED  DEFAULT NULL,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mp_member`     (`member_id`),
  KEY `idx_mp_plan`       (`plan_id`),
  KEY `idx_mp_end_date`   (`end_date`),
  KEY `idx_mp_status`     (`status`),
  CONSTRAINT `fk_mp_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mp_plan`   FOREIGN KEY (`plan_id`)   REFERENCES `plans`   (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── payments ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payments` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `member_id`      INT UNSIGNED  NOT NULL,
  `plan_id`        INT UNSIGNED  DEFAULT NULL,
  `amount`         DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('cash','upi','card','bank_transfer','other') NOT NULL DEFAULT 'cash',
  `transaction_id` VARCHAR(100)  DEFAULT NULL,
  `payment_date`   DATE          NOT NULL,
  `period_start`   DATE          DEFAULT NULL,
  `period_end`     DATE          DEFAULT NULL,
  `status`         ENUM('completed','pending','failed','refunded') NOT NULL DEFAULT 'completed',
  `notes`          TEXT          DEFAULT NULL,
  `recorded_by`    INT UNSIGNED  DEFAULT NULL,
  `created_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_member`  (`member_id`),
  KEY `idx_payments_plan`    (`plan_id`),
  KEY `idx_payments_date`    (`payment_date`),
  KEY `idx_payments_status`  (`status`),
  CONSTRAINT `fk_payments_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payments_plan`   FOREIGN KEY (`plan_id`)   REFERENCES `plans`   (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── invoices ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `invoices` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(30)   NOT NULL UNIQUE,
  `member_id`      INT UNSIGNED  NOT NULL,
  `payment_id`     INT UNSIGNED  NOT NULL UNIQUE,
  `amount`         DECIMAL(10,2) NOT NULL,
  `tax_amount`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount`   DECIMAL(10,2) NOT NULL,
  `pdf_path`       VARCHAR(255)  DEFAULT NULL,
  `created_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_invoices_member`  (`member_id`),
  KEY `idx_invoices_payment` (`payment_id`),
  CONSTRAINT `fk_invoices_member`  FOREIGN KEY (`member_id`)  REFERENCES `members`  (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_invoices_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── attendance ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `attendance` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `member_id`     INT UNSIGNED  NOT NULL,
  `date`          DATE          NOT NULL,
  `check_in_time` TIME          DEFAULT NULL,
  `check_out_time`TIME          DEFAULT NULL,
  `status`        ENUM('present','absent','late') NOT NULL DEFAULT 'present',
  `marked_by`     INT UNSIGNED  DEFAULT NULL,
  `notes`         VARCHAR(255)  DEFAULT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_member_date` (`member_id`, `date`),
  KEY `idx_attendance_member` (`member_id`),
  KEY `idx_attendance_date`   (`date`),
  CONSTRAINT `fk_attendance_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── leads ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `leads` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(100)  NOT NULL,
  `phone`        VARCHAR(15)   NOT NULL,
  `fitness_goal` VARCHAR(50)   DEFAULT NULL,
  `source`       VARCHAR(50)   NOT NULL DEFAULT 'popup',
  `status`       ENUM('new','contacted','converted','lost') NOT NULL DEFAULT 'new',
  `notes`        TEXT          DEFAULT NULL,
  `assigned_to`  INT UNSIGNED  DEFAULT NULL,
  `followed_up_at` DATETIME    DEFAULT NULL,
  `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leads_phone`  (`phone`),
  KEY `idx_leads_status` (`status`),
  KEY `idx_leads_date`   (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── contact_messages ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)  NOT NULL,
  `phone`      VARCHAR(15)   DEFAULT NULL,
  `email`      VARCHAR(150)  DEFAULT NULL,
  `message`    TEXT          NOT NULL,
  `status`     ENUM('unread','read','replied') NOT NULL DEFAULT 'unread',
  `replied_at` DATETIME      DEFAULT NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contacts_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ── login_attempts (rate limiting) ──────────────────────────
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `type`         VARCHAR(10)   NOT NULL DEFAULT 'admin',
  `ip_address`   VARCHAR(45)   NOT NULL,
  `email`        VARCHAR(150)  DEFAULT NULL,
  `success`      TINYINT(1)    NOT NULL DEFAULT 0,
  `attempted_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_la_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
