-- Hero banners: picture OR video.  Run ONCE in phpMyAdmin on database `doctor_hub`
-- (optional: the website also applies this automatically the first time any page loads).
ALTER TABLE `banners`
  ADD COLUMN `media_type` ENUM('image','video') NOT NULL DEFAULT 'image' AFTER `title`,
  ADD COLUMN `video_file` VARCHAR(255) NULL AFTER `image`,
  ADD COLUMN `video_url`  VARCHAR(500) NULL AFTER `video_file`,
  MODIFY `image` VARCHAR(255) NULL;
UPDATE `home_sections` SET `is_active` = 1 WHERE `skey` IN ('videos','events');
