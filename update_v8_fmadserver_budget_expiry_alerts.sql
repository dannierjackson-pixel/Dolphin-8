-- FM Ad Server: low budget and expiry alerts with auto-pause.
-- Adds the ad end date and pause reason, the alert log table, alert settings,
-- alert email templates, and the cron job that checks ads.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: columns, tables, settings, templates, and jobs are kept.

SET SESSION sql_mode = '';

ALTER TABLE `bx_fmadserver_ads`
  ADD COLUMN IF NOT EXISTS `expires_at` DATE NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `pause_reason` VARCHAR(32) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS `bx_fmadserver_ad_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` BIGINT UNSIGNED NOT NULL,
  `alert_type` VARCHAR(32) NOT NULL,
  `alert_key` VARCHAR(128) NOT NULL,
  `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_ad_alert` (`ad_id`, `alert_type`, `alert_key`),
  KEY `idx_fmadserver_ad_alerts_ad` (`ad_id`),
  CONSTRAINT `fk_fmadserver_ad_alerts_ad` FOREIGN KEY (`ad_id`) REFERENCES `bx_fmadserver_ads` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `bx_fmadserver_settings` (`setting_key`, `setting_value`) VALUES
  ('low_budget_alert_percent', '20'),
  ('expiry_alert_days', '3');

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_low_budget',
  'Your ad budget is low',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> has <Remaining> left in its total budget of <Budget>.</p>\r\n\r\n<p>When the budget reaches zero, the ad pauses and stops showing.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server low total budget alert',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_low_budget' AND `LangID` = 0);

UPDATE `sys_email_templates`
SET `Body` = '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> has <Remaining> left in its total budget of <Budget>.</p>\r\n\r\n<p>When the budget reaches zero, the ad pauses and stops showing.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />'
WHERE `Name` = 'fmads_ad_low_budget' AND `LangID` = 0;

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_low_daily_budget',
  'Today\'s ad budget is low',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> has <Remaining> left in today\'s budget of <Budget>.</p>\r\n\r\n<p>When today\'s budget reaches zero, the ad pauses for the rest of the day and starts again tomorrow.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server low daily budget alert',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_low_daily_budget' AND `LangID` = 0);

UPDATE `sys_email_templates`
SET `Body` = '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> has <Remaining> left in today\'s budget of <Budget>.</p>\r\n\r\n<p>When today\'s budget reaches zero, the ad pauses for the rest of the day and starts again tomorrow.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />'
WHERE `Name` = 'fmads_ad_low_daily_budget' AND `LangID` = 0;

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_expiry',
  'Your ad ends soon',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> ends on <ExpiresOn> (<ExpireText>).</p>\r\n\r\n<p>When it ends, the ad pauses and stops showing.</p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server ad ending soon alert',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_expiry' AND `LangID` = 0);

INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `eval`)
SELECT 'FMAdServer', '*/5 * * * *', 'BxFmadserverCron', 'modules/boonex/fmadserver/classes/BxFmadserverCron.php', ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'FMAdServer');
