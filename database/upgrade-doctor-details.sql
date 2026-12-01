-- Doctor details + Spouse profile
-- Run ONCE in phpMyAdmin (select your doctor_hub database > SQL tab > paste > Go).
-- If you see "Duplicate column name" the columns already exist - nothing more to do.

ALTER TABLE `doctors`
  ADD COLUMN `dmc_reg_no`        VARCHAR(60)  NULL AFTER `location`,
  ADD COLUMN `address`           VARCHAR(500) NULL AFTER `dmc_reg_no`,
  ADD COLUMN `photo_url`         VARCHAR(500) NULL AFTER `image`,
  ADD COLUMN `spouse_name`       VARCHAR(190) NULL AFTER `photo_url`,
  ADD COLUMN `spouse_speciality` VARCHAR(190) NULL AFTER `spouse_name`,
  ADD COLUMN `spouse_dmc_reg_no` VARCHAR(60)  NULL AFTER `spouse_speciality`,
  ADD COLUMN `spouse_phone`      VARCHAR(30)  NULL AFTER `spouse_dmc_reg_no`,
  ADD COLUMN `spouse_address`    VARCHAR(500) NULL AFTER `spouse_phone`,
  ADD COLUMN `spouse_image`      VARCHAR(255) NULL AFTER `spouse_address`,
  ADD COLUMN `spouse_photo_url`  VARCHAR(500) NULL AFTER `spouse_image`,
  ADD COLUMN `show_spouse`       TINYINT(1)   NOT NULL DEFAULT 0 AFTER `spouse_photo_url`,
  ADD KEY `idx_dmc` (`dmc_reg_no`);
