-- FM Ad Server + Brand Pro follow-ups.
-- Adds profile linking, automatic top-up fields, account alert log, automatic
-- reload log, low wallet alert setting, extra email templates, and the weekly
-- summary cron job.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: columns, tables, settings, templates, and jobs are kept.

SET SESSION sql_mode = '';

ALTER TABLE `bx_fmadserver_users`
  ADD COLUMN IF NOT EXISTS `profile_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `auto_reload_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `auto_reload_amount_cents` INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `stripe_customer_id` VARCHAR(191) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `stripe_payment_method_id` VARCHAR(191) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `stripe_payment_method_brand` VARCHAR(32) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `stripe_payment_method_last4` VARCHAR(4) NOT NULL DEFAULT '';

SET @hasProfileIndex := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'bx_fmadserver_users'
    AND INDEX_NAME = 'uq_fmadserver_users_profile'
);
SET @profileIndexSql := IF(
  @hasProfileIndex = 0,
  'ALTER TABLE `bx_fmadserver_users` ADD UNIQUE KEY `uq_fmadserver_users_profile` (`profile_id`)',
  'SELECT 1'
);
PREPARE profileIndexStmt FROM @profileIndexSql;
EXECUTE profileIndexStmt;
DEALLOCATE PREPARE profileIndexStmt;

CREATE TABLE IF NOT EXISTS `bx_fmadserver_user_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `alert_type` VARCHAR(32) NOT NULL,
  `alert_key` VARCHAR(128) NOT NULL,
  `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_user_alert` (`user_id`, `alert_type`, `alert_key`),
  KEY `idx_fmadserver_user_alerts_user` (`user_id`),
  CONSTRAINT `fk_fmadserver_user_alerts_user` FOREIGN KEY (`user_id`) REFERENCES `bx_fmadserver_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `bx_fmadserver_auto_reload_log` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `attempt_key` VARCHAR(64) NOT NULL,
  `amount_cents` BIGINT UNSIGNED NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'USD',
  `payment_intent_id` VARCHAR(191) NULL DEFAULT NULL,
  `status` ENUM('pending', 'succeeded', 'failed', 'requires_action') NOT NULL DEFAULT 'pending',
  `error_message` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_auto_reload_attempt` (`attempt_key`),
  KEY `idx_fmadserver_auto_reload_user_date` (`user_id`, `created_at`),
  CONSTRAINT `fk_fmadserver_auto_reload_user` FOREIGN KEY (`user_id`) REFERENCES `bx_fmadserver_users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `bx_fmadserver_settings` (`setting_key`, `setting_value`) VALUES
  ('wallet_low_alert_cents', '500');

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_wallet_low',
  'Your ad wallet balance is low',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad wallet balance is <Balance>. This is at or below the low balance warning of <Threshold>.</p>\r\n\r\n<p>An ad pauses when it reaches the free impression limit and the wallet is empty. Add funds to keep it running.</p>\r\n\r\n<p><a href=\"<TopUpLink>\">Add funds to your wallet</a></p>\r\n\r\n<p><a href=\"<DashboardLink>\">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server low wallet balance alert',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_wallet_low' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_approved',
  'Your ad is approved',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> was approved and is active.</p>\r\n\r\n<p><a href=\"<AdLink>\">Open your ad</a></p>\r\n\r\n<p><a href=\"<DashboardLink>\">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server ad approved notice',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_approved' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_rejected',
  'Your ad was not approved',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> was not approved. Change the ad or the media and send it for review again.</p>\r\n\r\n<p><a href=\"<EditLink>\">Edit your ad</a></p>\r\n\r\n<p><a href=\"<DashboardLink>\">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server ad rejected notice',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_rejected' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_paused',
  'Your ad is paused',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> is paused.</p>\r\n\r\n<p><ReasonText></p>\r\n\r\n<p><a href=\"<TopUpLink>\">Add funds to your wallet</a></p>\r\n\r\n<p><a href=\"<EditLink>\">Edit your ad</a> · <a href=\"<AdLink>\">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server ad paused notice',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_paused' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_ad_resumed',
  'Your ad is running again',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> is active again.</p>\r\n\r\n<p><a href=\"<AdLink>\">Open your ad</a></p>\r\n\r\n<p><a href=\"<DashboardLink>\">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server ad resumed notice',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_resumed' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'fmads_weekly_summary',
  'Your weekly ad performance summary',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Here is your ad performance for <WeekStart> to <WeekEnd>:</p>\r\n\r\n<table role=\"presentation\" cellpadding=\"6\" cellspacing=\"0\" border=\"1\" style=\"border-collapse:collapse;font-size:13px;\">\r\n<thead><tr><th align=\"left\">Ad</th><th align=\"left\">Status</th><th align=\"right\">Impressions</th><th align=\"right\">Clicks</th><th align=\"right\">Spend</th></tr></thead>\r\n<tbody><AdStatsRows></tbody>\r\n</table>\r\n\r\n<p>Total impressions: <TotalImpressions><br>Total clicks: <TotalClicks><br>Total spend: <TotalSpend></p>\r\n\r\n<p>Wallet balance: <WalletBalance></p>\r\n\r\n<p><a href=\"<TopUpLink>\">Add funds</a> · <a href=\"<DashboardLink>\">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'FM Ad Server weekly ad performance summary',
  0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_weekly_summary' AND `LangID` = 0);

INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `eval`)
SELECT 'FMAdServerWeekly', '0 8 * * 1', 'BxFmadserverWeeklyCron', 'modules/boonex/fmadserver/classes/BxFmadserverCron.php', ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'FMAdServerWeekly');
