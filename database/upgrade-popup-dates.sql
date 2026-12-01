-- Show-from / show-until dates for the event popup, promo popup and advertisements.
-- Run ONCE in phpMyAdmin on database `doctor_hub`
-- (optional: the website also applies this automatically the first time any page loads).
ALTER TABLE `events` ADD COLUMN `show_from` DATE NULL AFTER `is_active`, ADD COLUMN `show_until` DATE NULL AFTER `show_from`;
ALTER TABLE `popups` ADD COLUMN `show_from` DATE NULL AFTER `is_active`, ADD COLUMN `show_until` DATE NULL AFTER `show_from`;
ALTER TABLE `ads`    ADD COLUMN `show_from` DATE NULL AFTER `is_active`, ADD COLUMN `show_until` DATE NULL AFTER `show_from`;
INSERT INTO `settings` (`skey`, `svalue`) VALUES ('popup_dates_v1', '1') ON DUPLICATE KEY UPDATE `svalue` = '1';
