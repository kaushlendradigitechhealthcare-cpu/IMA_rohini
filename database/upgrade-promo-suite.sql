-- Promotions: announcement bar, special-offer tickets, "What's happening" events section.
-- Run ONCE in phpMyAdmin on database `doctor_hub` (optional: the website also applies this automatically on the first page load).
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(500) NULL,
  `button_text` VARCHAR(60) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `show_from` DATE NULL,
  `show_until` DATE NULL,
  KEY `idx_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `health_packages` ADD COLUMN `show_from` DATE NULL AFTER `is_active`, ADD COLUMN `show_until` DATE NULL AFTER `show_from`;
UPDATE `home_sections` SET `sort_order` = `sort_order` + 2 WHERE `sort_order` >= 10;
INSERT INTO `home_sections` (`skey`,`label`,`eyebrow`,`title`,`subtitle`,`btn_text`,`btn_link`,`sort_order`,`is_active`) VALUES
('offers','Special offers (coupon tickets)','Limited-time offers','Special Health Offers','Valid for a limited time only – book before the offer ends.','All Packages','packages.php',10,1),
('happening',"What's happening (upcoming events)","What's Happening",'Upcoming Events & Health Camps','Join our free camps, awareness drives and workshops.','All Events','events.php',11,1);
UPDATE `home_sections` SET `is_active` = 0 WHERE `skey` = 'events';
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('promo_suite_v1','1') ON DUPLICATE KEY UPDATE `svalue` = '1';
