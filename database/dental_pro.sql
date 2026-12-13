-- ========================================================
-- DENTAL PRO - Dental Clinic Management System
-- Database: dental_pro
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ========================================================

CREATE DATABASE IF NOT EXISTS `dental_pro` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dental_pro`;

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Group A: Users & Security
-- --------------------------------------------------------

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

CREATE TABLE `roles` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `description` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `module` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
    `role_id` INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `avatar` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `ip_address` VARCHAR(45) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `success` TINYINT(1) NOT NULL DEFAULT 0,
    INDEX `idx_login_ip` (`ip_address`),
    INDEX `idx_login_attempted` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `module` VARCHAR(50) NOT NULL,
    `record_id` INT UNSIGNED NULL,
    `old_values` JSON NULL,
    `new_values` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_audit_module` (`module`),
    INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group B: Clinic Settings
-- --------------------------------------------------------

DROP TABLE IF EXISTS `clinic_settings`;

CREATE TABLE `clinic_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key_name` VARCHAR(50) NOT NULL UNIQUE,
    `value_content` TEXT NULL,
    `group_name` VARCHAR(50) NOT NULL DEFAULT 'general',
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group C: Patients
-- --------------------------------------------------------

DROP TABLE IF EXISTS `patient_notes`;
DROP TABLE IF EXISTS `patient_allergies`;
DROP TABLE IF EXISTS `patient_medical_history`;
DROP TABLE IF EXISTS `patients`;

CREATE TABLE `patients` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_number` VARCHAR(30) NOT NULL UNIQUE,
    `full_name` VARCHAR(100) NOT NULL,
    `gender` ENUM('male', 'female') NOT NULL,
    `date_of_birth` DATE NULL,
    `phone` VARCHAR(25) NOT NULL,
    `national_id` VARCHAR(30) NULL,
    `address` VARCHAR(255) NULL,
    `emergency_contact_name` VARCHAR(100) NULL,
    `emergency_contact_phone` VARCHAR(25) NULL,
    `blood_group` VARCHAR(5) NULL,
    `registration_date` DATE NOT NULL,
    `medical_notes` TEXT NULL,
    `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_patients_name` (`full_name`),
    INDEX `idx_patients_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_medical_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `condition_name` VARCHAR(100) NOT NULL,
    `is_present` TINYINT(1) NOT NULL DEFAULT 1,
    `details` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pmh_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_allergies` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `allergy_type` VARCHAR(100) NOT NULL,
    `severity` ENUM('mild', 'moderate', 'severe') NOT NULL DEFAULT 'moderate',
    `details` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pa_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_notes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `note_type` ENUM('general', 'clinical', 'alert', 'billing') NOT NULL DEFAULT 'general',
    `content` TEXT NOT NULL,
    `is_alert` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pn_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pn_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group D: Doctors
-- --------------------------------------------------------

DROP TABLE IF EXISTS `doctor_schedules`;
DROP TABLE IF EXISTS `doctors`;

CREATE TABLE `doctors` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `specialization` VARCHAR(100) NOT NULL DEFAULT 'General Dentist',
    `license_number` VARCHAR(50) NULL,
    `bio` TEXT NULL,
    `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_doctor_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `doctor_schedules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `doctor_id` INT UNSIGNED NOT NULL,
    `day_of_week` TINYINT UNSIGNED NOT NULL COMMENT '0=Sunday, 6=Saturday',
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `slot_duration_minutes` INT UNSIGNED NOT NULL DEFAULT 30,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT `fk_ds_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group E: Appointments
-- --------------------------------------------------------

DROP TABLE IF EXISTS `appointment_status_history`;
DROP TABLE IF EXISTS `appointments`;

CREATE TABLE `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `appointment_number` VARCHAR(30) NOT NULL UNIQUE,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `appointment_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 30,
    `reason` VARCHAR(255) NULL,
    `status` ENUM('pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show') NOT NULL DEFAULT 'pending',
    `notes` TEXT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_apt_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_apt_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_apt_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    INDEX `idx_apt_date` (`appointment_date`, `doctor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_status_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `appointment_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(30) NOT NULL,
    `new_status` VARCHAR(30) NOT NULL,
    `changed_by` INT UNSIGNED NOT NULL,
    `notes` VARCHAR(255) NULL,
    `changed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ash_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ash_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group F: Medical Records & Visits
-- --------------------------------------------------------

DROP TABLE IF EXISTS `patient_vitals`;
DROP TABLE IF EXISTS `patient_files`;
DROP TABLE IF EXISTS `diagnoses`;
DROP TABLE IF EXISTS `visits`;

CREATE TABLE `visits` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `appointment_id` INT UNSIGNED NULL,
    `visit_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `chief_complaint` TEXT NOT NULL,
    `clinical_examination` TEXT NULL,
    `diagnosis_summary` TEXT NULL,
    `doctor_notes` TEXT NULL,
    `status` ENUM('in_progress', 'completed') NOT NULL DEFAULT 'completed',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_visit_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_visit_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_visit_apt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `diagnoses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `visit_id` INT UNSIGNED NOT NULL,
    `patient_id` INT UNSIGNED NOT NULL,
    `diagnosis_text` VARCHAR(255) NOT NULL,
    `icd10_code` VARCHAR(20) NULL,
    `severity` ENUM('mild', 'moderate', 'severe') NOT NULL DEFAULT 'moderate',
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_diag_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_diag_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_files` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NULL,
    `file_name` VARCHAR(255) NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `file_type` VARCHAR(50) NOT NULL,
    `file_size` INT UNSIGNED NOT NULL,
    `storage_path` VARCHAR(255) NOT NULL,
    `description` VARCHAR(255) NULL,
    `uploaded_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pf_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pf_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_pf_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `patient_vitals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NOT NULL,
    `bp_systolic` INT UNSIGNED NULL,
    `bp_diastolic` INT UNSIGNED NULL,
    `heart_rate` INT UNSIGNED NULL,
    `temperature` DECIMAL(4,1) NULL,
    `blood_sugar` INT UNSIGNED NULL,
    `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pv_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pv_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group G: Dental Chart (Odontogram)
-- --------------------------------------------------------

DROP TABLE IF EXISTS `dental_chart_history`;
DROP TABLE IF EXISTS `dental_chart`;

CREATE TABLE `dental_chart` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `tooth_number` INT UNSIGNED NOT NULL COMMENT 'FDI: 11-48 adult, 51-85 primary',
    `tooth_type` ENUM('permanent', 'primary') NOT NULL DEFAULT 'permanent',
    `surface` VARCHAR(20) NOT NULL DEFAULT 'all' COMMENT 'all, occlusal, mesial, distal, buccal, lingual',
    `condition_status` ENUM('healthy', 'caries', 'filled', 'missing', 'crown', 'root_canal', 'extraction', 'implant', 'bridge', 'other') NOT NULL DEFAULT 'healthy',
    `diagnosis` VARCHAR(255) NULL,
    `proposed_treatment` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `last_updated_by` INT UNSIGNED NOT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_patient_tooth_surface` (`patient_id`, `tooth_number`, `surface`),
    CONSTRAINT `fk_dc_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dc_user` FOREIGN KEY (`last_updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dental_chart_history` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NULL,
    `tooth_number` INT UNSIGNED NOT NULL,
    `condition_status` VARCHAR(50) NOT NULL,
    `procedure_performed` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `updated_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_dch_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_dch_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_dch_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group H: Treatments & Services
-- --------------------------------------------------------

DROP TABLE IF EXISTS `treatment_plan_items`;
DROP TABLE IF EXISTS `treatment_plans`;
DROP TABLE IF EXISTS `services`;

CREATE TABLE `services` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category` VARCHAR(50) NOT NULL,
    `code` VARCHAR(30) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `default_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 30,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `treatment_plans` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NULL,
    `title` VARCHAR(150) NOT NULL,
    `estimated_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('proposed', 'approved', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'proposed',
    `start_date` DATE NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_tp_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_tp_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_tp_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `treatment_plan_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `plan_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `tooth_number` INT UNSIGNED NULL,
    `cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `priority` ENUM('high', 'medium', 'low') NOT NULL DEFAULT 'medium',
    `status` ENUM('pending', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `completed_at` DATETIME NULL,
    `notes` VARCHAR(255) NULL,
    CONSTRAINT `fk_tpi_plan` FOREIGN KEY (`plan_id`) REFERENCES `treatment_plans` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_tpi_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group I: Prescriptions
-- --------------------------------------------------------

DROP TABLE IF EXISTS `prescription_items`;
DROP TABLE IF EXISTS `prescriptions`;

CREATE TABLE `prescriptions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NULL,
    `prescription_code` VARCHAR(30) NOT NULL UNIQUE,
    `doctor_notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_presc_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_presc_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_presc_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `prescription_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `prescription_id` INT UNSIGNED NOT NULL,
    `medicine_name` VARCHAR(150) NOT NULL,
    `dosage` VARCHAR(50) NOT NULL,
    `form` VARCHAR(50) NOT NULL DEFAULT 'Tablet',
    `frequency` VARCHAR(100) NOT NULL,
    `duration` VARCHAR(50) NOT NULL,
    `instructions` VARCHAR(255) NULL,
    CONSTRAINT `fk_pi_presc` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group J: Financial Management (Invoices, Payments, Cashbox, Expenses)
-- --------------------------------------------------------

DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `invoice_items`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `cash_transactions`;
DROP TABLE IF EXISTS `cashboxes`;
DROP TABLE IF EXISTS `expenses`;

CREATE TABLE `cashboxes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL DEFAULT 'الصندوق الرئيسي',
    `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `current_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    `opened_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `closed_at` DATETIME NULL,
    `opened_by` INT UNSIGNED NOT NULL,
    `closed_by` INT UNSIGNED NULL,
    CONSTRAINT `fk_cb_opener` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_cb_closer` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cash_transactions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `cashbox_id` INT UNSIGNED NOT NULL,
    `type` ENUM('in', 'out') NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `related_type` ENUM('payment', 'expense', 'deposit', 'withdrawal', 'transfer') NOT NULL,
    `related_id` INT UNSIGNED NULL,
    `description` VARCHAR(255) NOT NULL,
    `performed_by` INT UNSIGNED NOT NULL,
    `transaction_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ct_cashbox` FOREIGN KEY (`cashbox_id`) REFERENCES `cashboxes` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ct_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(30) NOT NULL UNIQUE,
    `patient_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NULL,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `net_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `remaining_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'ILS',
    `status` ENUM('unpaid', 'partially_paid', 'paid', 'cancelled') NOT NULL DEFAULT 'unpaid',
    `issued_by` INT UNSIGNED NOT NULL,
    `invoice_date` DATE NOT NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_inv_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_inv_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inv_issuer` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoice_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NULL,
    `description` VARCHAR(255) NOT NULL,
    `tooth_number` INT UNSIGNED NULL,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_ii_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ii_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT UNSIGNED NOT NULL,
    `patient_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'ILS',
    `payment_method` ENUM('cash', 'bank_transfer', 'palpay', 'jawwal_pay', 'card', 'digital_wallet') NOT NULL DEFAULT 'cash',
    `reference_number` VARCHAR(100) NULL,
    `cashbox_id` INT UNSIGNED NULL,
    `received_by` INT UNSIGNED NOT NULL,
    `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pay_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_pay_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_pay_cashbox` FOREIGN KEY (`cashbox_id`) REFERENCES `cashboxes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_pay_receiver` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expenses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category` VARCHAR(50) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `currency` VARCHAR(10) NOT NULL DEFAULT 'ILS',
    `payment_method` ENUM('cash', 'bank_transfer', 'card', 'jawwal_pay', 'palpay') NOT NULL DEFAULT 'cash',
    `expense_date` DATE NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `receipt_file` VARCHAR(255) NULL,
    `cashbox_id` INT UNSIGNED NULL,
    `recorded_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_exp_cashbox` FOREIGN KEY (`cashbox_id`) REFERENCES `cashboxes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_exp_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group K: Inventory, Suppliers & Purchases
-- --------------------------------------------------------

DROP TABLE IF EXISTS `purchase_items`;
DROP TABLE IF EXISTS `purchases`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `inventory_movements`;
DROP TABLE IF EXISTS `inventory_items`;
DROP TABLE IF EXISTS `inventory_categories`;

CREATE TABLE `inventory_categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `suppliers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `contact_person` VARCHAR(100) NULL,
    `phone` VARCHAR(30) NOT NULL,
    `email` VARCHAR(100) NULL,
    `address` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT UNSIGNED NOT NULL,
    `item_code` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `unit` VARCHAR(30) NOT NULL DEFAULT 'قطعة',
    `min_quantity` INT NOT NULL DEFAULT 5,
    `current_quantity` INT NOT NULL DEFAULT 0,
    `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `supplier_id` INT UNSIGNED NULL,
    `expiry_date` DATE NULL,
    `batch_number` VARCHAR(50) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ii_category` FOREIGN KEY (`category_id`) REFERENCES `inventory_categories` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ii_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_movements` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT UNSIGNED NOT NULL,
    `movement_type` ENUM('in', 'out', 'damaged', 'adjustment', 'return') NOT NULL,
    `quantity` INT NOT NULL,
    `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `reference_type` VARCHAR(50) NULL,
    `reference_id` INT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    `performed_by` INT UNSIGNED NOT NULL,
    `movement_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_im_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_im_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchases` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `purchase_number` VARCHAR(50) NOT NULL UNIQUE,
    `supplier_id` INT UNSIGNED NOT NULL,
    `purchase_date` DATE NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('paid', 'partially_paid', 'unpaid') NOT NULL DEFAULT 'paid',
    `payment_method` ENUM('cash', 'bank_transfer', 'cheque') NOT NULL DEFAULT 'cash',
    `invoice_file` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pur_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_pur_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_items` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `purchase_id` INT UNSIGNED NOT NULL,
    `item_id` INT UNSIGNED NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `total_price` DECIMAL(10,2) NOT NULL,
    `expiry_date` DATE NULL,
    `batch_number` VARCHAR(50) NULL,
    CONSTRAINT `fk_pi_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pi_item` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group L: Dental Laboratory
-- --------------------------------------------------------

DROP TABLE IF EXISTS `lab_orders`;
DROP TABLE IF EXISTS `laboratories`;

CREATE TABLE `laboratories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `address` VARCHAR(255) NULL,
    `contact_person` VARCHAR(100) NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lab_orders` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `lab_id` INT UNSIGNED NOT NULL,
    `patient_id` INT UNSIGNED NOT NULL,
    `doctor_id` INT UNSIGNED NOT NULL,
    `visit_id` INT UNSIGNED NULL,
    `work_type` VARCHAR(100) NOT NULL,
    `tooth_numbers` VARCHAR(50) NULL,
    `shade` VARCHAR(30) NULL,
    `sent_date` DATE NOT NULL,
    `delivery_due_date` DATE NOT NULL,
    `delivered_date` DATE NULL,
    `cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('pending', 'sent', 'in_progress', 'ready', 'delivered') NOT NULL DEFAULT 'pending',
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_lo_lab` FOREIGN KEY (`lab_id`) REFERENCES `laboratories` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_lo_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_lo_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_lo_visit` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group M: System & Notifications & Backups
-- --------------------------------------------------------

DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `backups`;
DROP TABLE IF EXISTS `system_settings`;

CREATE TABLE `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL COMMENT 'NULL for all users',
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `type` ENUM('info', 'warning', 'danger', 'success') NOT NULL DEFAULT 'info',
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `backups` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `file_name` VARCHAR(255) NOT NULL,
    `file_size` BIGINT UNSIGNED NOT NULL,
    `backup_type` ENUM('database', 'full') NOT NULL DEFAULT 'database',
    `storage_path` VARCHAR(255) NOT NULL,
    `created_by` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_backup_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Group N: Dental AI Assistant Integration
-- --------------------------------------------------------

DROP TABLE IF EXISTS `ai_messages`;
DROP TABLE IF EXISTS `ai_conversations`;
DROP TABLE IF EXISTS `ai_settings`;

CREATE TABLE `ai_conversations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_id` VARCHAR(100) NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `title` VARCHAR(150) NOT NULL DEFAULT 'محادثة جديدة',
    `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_active_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_aic_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ai_messages` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `conversation_id` INT UNSIGNED NOT NULL,
    `sender_type` ENUM('user', 'assistant', 'system') NOT NULL,
    `content` TEXT NOT NULL,
    `tokens_used` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_aim_conv` FOREIGN KEY (`conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ai_settings` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key_name` VARCHAR(50) NOT NULL UNIQUE,
    `value_content` TEXT NULL,
    `description` VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ========================================================
-- SEED DATA (البيانات الأولية الأساسية)
-- ========================================================

-- 1. الأدوار (Roles)
INSERT INTO `roles` (`id`, `name`, `slug`, `description`) VALUES
(1, 'مدير النظام العام', 'super_admin', 'كامل الصلاحيات لإدارة النظام والعيادة والمستخدمين'),
(2, 'مدير العيادة', 'clinic_manager', 'إدارة المواعيد والمرضى والتقارير الإدارية والمالية'),
(3, 'طبيب أسنان', 'dentist', 'إدارة السجلات الطبية والتشخيص ومخطط الأسنان والوصفات'),
(4, 'موظف استقبال', 'receptionist', 'تسجيل المرضى وحجز المواعيد وتنظيم الحضور وإصدار الفواتير الأولية'),
(5, 'محاسب', 'accountant', 'إدارة الفواتير والمدفوعات والمصروفات والصندوق المالي'),
(6, 'مسؤول المخزون', 'inventory_manager', 'إدارة المواد والمشتريات والموردين وحركات المخزن');

-- 2. الصلاحيات (Permissions)
INSERT INTO `permissions` (`name`, `slug`, `module`, `description`) VALUES
('عرض لوحة التحكم', 'dashboard.view', 'dashboard', 'عرض إحصائيات لوحة التحكم'),
('عرض المرضى', 'patients.view', 'patients', 'عرض قائمة وملفات المرضى'),
('إضافة مريض', 'patients.create', 'patients', 'تسجيل مريض جديد'),
('تعديل مريض', 'patients.edit', 'patients', 'تعديل بيانات مريض'),
('أرشفة مريض', 'patients.archive', 'patients', 'أرشفة ملف مريض'),
('عرض السجلات الطبية', 'medical.view', 'medical', 'عرض الزيارات والتشخيصات السابقة'),
('إنشاء زيارة طبية', 'medical.create', 'medical', 'تسجيل فحص وتشخيص جديد'),
('تعديل السجل الطبي', 'medical.edit', 'medical', 'تعديل بيانات الكشف الطبي'),
('عرض مخطط الأسنان', 'dental_chart.view', 'dental_chart', 'معاينة المخطط السني للمريض'),
('تحديث مخطط الأسنان', 'dental_chart.update', 'dental_chart', 'تسجيل حالة السن أو الإجراء'),
('عرض المواعيد', 'appointments.view', 'appointments', 'عرض جدول المواعيد والتقويم'),
('حجز موعد', 'appointments.create', 'appointments', 'تسجيل موعد جديد'),
('تعديل موعد', 'appointments.edit', 'appointments', 'تعديل توقيت أو تفاصيل الموعد'),
('تغيير حالة الموعد', 'appointments.status', 'appointments', 'تسجيل حضور، إكمال، أو إلغاء'),
('إدارة الخدمات والأسعار', 'services.manage', 'treatments', 'إضافة وتعديل الخدمات والأسعار'),
('إنشاء خطة علاجية', 'treatment_plans.create', 'treatments', 'إعداد خطة علاجية مقترحة'),
('تحديث خطة علاجية', 'treatment_plans.edit', 'treatments', 'اعتماد وتحديث بنود الخطة العلاجية'),
('عرض الوصفات الطبية', 'prescriptions.view', 'prescriptions', 'عرض الوصفات'),
('كتابة وصفة طبية', 'prescriptions.create', 'prescriptions', 'إنشاء وصفة وطباعتها'),
('عرض الفواتير والمدفوعات', 'billing.view', 'billing', 'عرض الفواتير والسندات'),
('إصدار فاتورة', 'billing.create', 'billing', 'إنشاء فاتورة جديدة'),
('تسجيل دفعة مالية', 'payments.create', 'billing', 'تسجيل مقبوضات نقدية أو إلكترونية'),
('إدارة الصندوق المالي', 'cashbox.manage', 'finance', 'فتح وإغلاق ومطابقة الصندوق'),
('إدارة المصروفات', 'expenses.manage', 'finance', 'تسجيل مصروفات العيادة وتصنيفها'),
('إدارة المخزون', 'inventory.manage', 'inventory', 'إضافة وتعديل وحركات المواد الطبية'),
('إدارة المشتريات والموردين', 'purchases.manage', 'inventory', 'تسجيل المشتريات وفواتير الموردين'),
('إدارة طلبات المختبر', 'lab.manage', 'lab', 'إرسال واستلام ومتابعة أعمال المختبر'),
('عرض التقارير المالية', 'reports.financial', 'reports', 'تقارير الإيرادات والمصروفات والأرباح'),
('عرض التقارير الطبية', 'reports.medical', 'reports', 'تقارير المرضى والزيارات والخدمات'),
('عرض تقارير المخزون', 'reports.inventory', 'reports', 'تقارير الاستهلاك والتالف والصلاحيات'),
('إدارة المستخدمين', 'users.manage', 'settings', 'إضافة موظفين وتعيين الأدوار'),
('إدارة إعدادات العيادة', 'settings.manage', 'settings', 'تعديل بيانات العيادة والنسخ الاحتياطي'),
('استخدام المساعد الذكي', 'ai.use', 'ai', 'التفاعل مع مساعد العيادة الذكي');

-- 3. ربط الصلاحيات بالأدوار (Role-Permissions)
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, id FROM `permissions`;

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, id FROM `permissions` WHERE `slug` NOT IN ('settings.manage');

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, id FROM `permissions` WHERE `module` IN ('dashboard', 'patients', 'medical', 'dental_chart', 'appointments', 'treatments', 'prescriptions', 'lab', 'ai')
OR `slug` IN ('reports.medical');

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, id FROM `permissions` WHERE `slug` IN (
    'dashboard.view', 'patients.view', 'patients.create', 'patients.edit',
    'appointments.view', 'appointments.create', 'appointments.edit', 'appointments.status',
    'billing.view', 'billing.create', 'payments.create', 'ai.use'
);

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 5, id FROM `permissions` WHERE `module` IN ('dashboard', 'billing', 'finance', 'reports')
AND `slug` NOT IN ('reports.medical', 'reports.inventory');

INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 6, id FROM `permissions` WHERE `module` IN ('dashboard', 'inventory')
OR `slug` IN ('reports.inventory');

-- 4. مستخدم المشرف الافتراضي
-- Username: admin | Password: Admin@123456
INSERT INTO `users` (`id`, `role_id`, `full_name`, `username`, `email`, `phone`, `password_hash`, `status`) VALUES
(1, 1, 'د. أحمد الشريف', 'admin', 'admin@dentalpro.local', '0599000000', '$2y$10$.NOJIbm/IPdC2J.sFPrCsO84CBsQ5yEYUeq7J00x34tiWwVVUAZqa', 'active');

INSERT INTO `doctors` (`id`, `user_id`, `specialization`, `license_number`, `bio`, `consultation_fee`) VALUES
(1, 1, 'طب وجراحة الفم والأسنان', 'PAL-DENT-8842', 'طبيب أسنان عام وخبير في التركيبات وعلاج العصب وتجميل الأسنان', 50.00);

INSERT INTO `doctor_schedules` (`doctor_id`, `day_of_week`, `start_time`, `end_time`, `slot_duration_minutes`, `is_active`) VALUES
(1, 0, '09:00:00', '17:00:00', 30, 1),
(1, 1, '09:00:00', '17:00:00', 30, 1),
(1, 2, '09:00:00', '17:00:00', 30, 1),
(1, 3, '09:00:00', '17:00:00', 30, 1),
(1, 4, '09:00:00', '17:00:00', 30, 1),
(1, 6, '09:00:00', '15:00:00', 30, 1);

-- 5. إعدادات العيادة الافتراضية
INSERT INTO `clinic_settings` (`key_name`, `value_content`, `group_name`) VALUES
('clinic_name', 'عيادة دنتال برو لطب وجراحة الفم والأسنان', 'general'),
('clinic_phone', '+970 8 2880000', 'general'),
('clinic_mobile', '+970 599 000000', 'general'),
('clinic_address', 'فلسطين - قطاع غزة - شارع عمر المختار - عمارة الأطباء ط2', 'general'),
('currency_symbol', '₪', 'financial'),
('currency_code', 'ILS', 'financial'),
('currency_name', 'شيكل فلسطيني', 'financial'),
('default_tax_percent', '0', 'financial'),
('working_hours', 'السبت - الخميس: من 9:00 صباحاً حتى 5:00 مساءً', 'general'),
('working_days', 'السبت، الأحد، الاثنين، الثلاثاء، الأربعاء، الخميس', 'general'),
('theme_default', 'dark', 'ui'),
('system_version', '1.0.0', 'system');

-- 6. الخدمات المعتمدة
INSERT INTO `services` (`category`, `code`, `name`, `description`, `default_price`, `duration_minutes`) VALUES
('الكشف والاستشارة', 'SRV-001', 'كشف عام واستشارة طبية', 'فحص شامل للفم والأسنان وتحديد خطة العلاج', 50.00, 20),
('التنظيف والتبييض', 'SRV-002', 'تنظيف جير وتلميع الأسنان', 'إزالة الرواسب الجيرية وتلميع الأسطح السنية', 120.00, 30),
('التنظيف والتبييض', 'SRV-003', 'تبييض الأسنان بالعيادة (Office Bleaching)', 'تبييض احترافي باستخدام جهاز الليزر/الضوء الأزرق', 500.00, 60),
('الحشوات التجميلية', 'SRV-004', 'حشوة كمبوزيت تجميلية - سطح واحد', 'حشوة ضوئية بلون السن للأسنان الأمامية أو الخلفية', 100.00, 30),
('الحشوات التجميلية', 'SRV-005', 'حشوة كمبوزيت تجميلية - سطحين فأكثر', 'حشوة ضوئية معقدة لترميم الأسنان المتضررة', 150.00, 45),
('علاج العصب والجذور', 'SRV-006', 'علاج عصب سن أمامي (Root Canal Anterior)', 'تنظيف وتطهير وحشو القنوات السنية للأسنان الأمامية', 250.00, 45),
('علاج العصب والجذور', 'SRV-007', 'علاج عصب ضرس خلفي (Root Canal Molar)', 'علاج جذور متعدد القنوات للأضراس الخلفية', 400.00, 60),
('الخلع وجراحة الفم', 'SRV-008', 'خلع سن بسيط', 'خلع روتيني مع تخدير موضعي وتعقيم كامل', 80.00, 25),
('الخلع وجراحة الفم', 'SRV-009', 'خلع ضرس عقل جراحي', 'جراحة خلع ضرس عقل مدفون أو شبه مدفون', 350.00, 60),
('التركيبات السنية', 'SRV-010', 'تاج زيركون (Zirconia Crown)', 'تاج زيركونيا عالي الجودة والجمالية للسن', 500.00, 45),
('التركيبات السنية', 'SRV-011', 'تاج بورسلان مدمج بمعدن (PFM Crown)', 'تاج خزفي مدعم بمعدن لقوة التحمل', 300.00, 45),
('زراعة الأسنان', 'SRV-012', 'زرعة أسنان تيتانيوم (Dental Implant)', 'غرسة تيتانيوم معيارية بدون التاج النهائي', 1800.00, 60);

-- 7. تصنيفات المخزون
INSERT INTO `inventory_categories` (`id`, `name`, `description`) VALUES
(1, 'مواد التخدير والتعقيم', 'بنج موضعي، كحول طبي، ومطهرات الأسطح والأدوات'),
(2, 'مواد الحشوات والترميم', 'كمبوزيت، بوند، حوامض تخريش، حشوات مؤقتة'),
(3, 'أدوات علاج الجذور (Endodontics)', 'مبارد دوارة ويدوية، أوراق تجفيف، جوتا بيركا'),
(4, 'مستهلكات يومية وطبية', 'قفازات، كمامات، شفاطات لعاب، مرايل مرضى'),
(5, 'مواد وأدوات الخلع والجراحة', 'شفرات جراحية، خيوط جراحية، شاش معقم'),
(6, 'مواد الطبعات وأخذ المقاسات', 'ألجينات، سيليكون، جبس أسنان، معجون طبعات');

-- 8. الصندوق المالي
INSERT INTO `cashboxes` (`id`, `name`, `opening_balance`, `current_balance`, `status`, `opened_at`, `opened_by`) VALUES
(1, 'الخزينة النقدية الرئيسية للعيادة', 500.00, 500.00, 'open', NOW(), 1);

-- 9. إعدادات المساعد الذكي
INSERT INTO `ai_settings` (`key_name`, `value_content`, `description`) VALUES
('clinic_name', 'عيادة دنتال برو لطب وجراحة الفم والأسنان', 'اسم العيادة المعتمد للمساعد'),
('doctor_name', 'د. أحمد الشريف', 'اسم الطبيب المسؤول'),
('working_hours', 'السبت إلى الخميس من 9:00 صباحاً حتى 5:00 مساءً، الجمعة مغلق', 'مواعيد العمل الرسمية'),
('location_info', 'قطاع غزة - شارع عمر المختار - عمارة الأطباء الطابق الثاني', 'عنوان العيادة والموقع'),
('phone_contact', '0599000000 أو الهاتف الأرضي 082880000', 'أرقام التواصل'),
('services_summary', 'كشف عام، تنظيف وتلميع، تبييض ليزر، حشوات كمبوزيت تجميلية، علاج عصب وجذور، خلع بسيط وجراحي، تركيبات زيركون وبورسلان، وزراعة الأسنان', 'ملخص الخدمات المعتمدة'),
('medical_disclaimer', 'تنبيه إلزامي: المساعد الذكي لا يقدم أي تشخيص طبي ولا يصف أي أدوية، بل يقدم فقط معلومات إدارية وإرشادية ويساعد في تنسيق المواعيد مع العيادة.', 'إخلاء المسؤولية الطبية الصارم'),
('is_ai_enabled', '1', 'تفعيل المساعد الذكي في النظام');
