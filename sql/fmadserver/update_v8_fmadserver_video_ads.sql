-- FM Ad Server: video ads on 16:9 embeds.
-- Run once on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing columns and settings are kept.

SET SESSION sql_mode = '';

ALTER TABLE `bx_fmadserver_ads`
  ADD COLUMN IF NOT EXISTS `ad_type` enum('image','video') NOT NULL DEFAULT 'image' AFTER `name`,
  ADD COLUMN IF NOT EXISTS `video_path` varchar(500) NOT NULL DEFAULT '' AFTER `image_path`,
  ADD COLUMN IF NOT EXISTS `duration_seconds` smallint(5) unsigned NOT NULL DEFAULT 0 AFTER `video_path`;

INSERT IGNORE INTO `bx_fmadserver_settings` (`setting_key`, `setting_value`) VALUES
  ('video_cpm_cents', '0'),
  ('video_cpc_cents', '0');
