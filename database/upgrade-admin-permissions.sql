-- DoctorHub: multiple admin users with per-page permissions.
-- Run ONCE in phpMyAdmin on your existing `doctor_hub` database (Import tab). Existing admins become "super" admins (full access).
USE `doctor_hub`;

ALTER TABLE `admins`
  ADD COLUMN `role` ENUM('super','staff') NOT NULL DEFAULT 'staff' AFTER `password`,
  ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`;

-- every admin that already exists keeps full access
UPDATE `admins` SET `role` = 'super';

CREATE TABLE IF NOT EXISTS `admin_permissions` (
  `admin_id`   INT UNSIGNED NOT NULL,
  `page`       VARCHAR(60)  NOT NULL,
  `can_view`   TINYINT(1) NOT NULL DEFAULT 0,
  `can_add`    TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit`   TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`admin_id`, `page`),
  CONSTRAINT `fk_perm_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
