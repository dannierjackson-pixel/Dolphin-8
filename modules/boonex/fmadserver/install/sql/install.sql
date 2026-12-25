-- Family Market CMS - Client Ad Server
-- Dolphin 8 module schema.
-- Developer: Dannie Jackson  Copyright 2026 All Rights Reserved

-- users
CREATE TABLE IF NOT EXISTS `[db_prefix]users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `display_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `profile_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'advertiser') NOT NULL DEFAULT 'advertiser',
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `website_url` VARCHAR(2048) DEFAULT NULL,
  `registration_ip` VARCHAR(45) DEFAULT NULL,
  `auto_reload_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `auto_reload_amount_cents` INT UNSIGNED NOT NULL DEFAULT 0,
  `stripe_customer_id` VARCHAR(191) NULL DEFAULT NULL,
  `stripe_payment_method_id` VARCHAR(191) NULL DEFAULT NULL,
  `stripe_payment_method_brand` VARCHAR(32) NOT NULL DEFAULT '',
  `stripe_payment_method_last4` VARCHAR(4) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_users_email` (`email`),
  UNIQUE KEY `uq_fmadserver_users_profile` (`profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ads
CREATE TABLE IF NOT EXISTS `[db_prefix]ads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_user_id` BIGINT UNSIGNED NOT NULL,
  `zone` VARCHAR(64) NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `ad_type` ENUM('image', 'video') NOT NULL DEFAULT 'image',
  `destination_url` VARCHAR(2048) NOT NULL,
  `image_path` VARCHAR(500) NOT NULL DEFAULT '',
  `video_path` VARCHAR(500) NOT NULL DEFAULT '',
  `duration_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `daily_budget_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `total_budget_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATE NULL DEFAULT NULL,
  `alt_text` VARCHAR(255) NOT NULL DEFAULT '',
  `target_countries` VARCHAR(500) NOT NULL DEFAULT '',
  `target_regions` VARCHAR(1000) NOT NULL DEFAULT '',
  `status` ENUM('pending', 'active', 'paused', 'rejected') NOT NULL DEFAULT 'pending',
  `pause_reason` VARCHAR(32) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fmadserver_ads_owner_status` (`owner_user_id`, `status`),
  KEY `idx_fmadserver_ads_zone_status` (`zone`, `status`),
  CONSTRAINT `fk_fmadserver_ads_owner` FOREIGN KEY (`owner_user_id`) REFERENCES `[db_prefix]users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ad_events
CREATE TABLE IF NOT EXISTS `[db_prefix]ad_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` BIGINT UNSIGNED NOT NULL,
  `event_type` ENUM('impression', 'click') NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fmadserver_events_ad_type_date` (`ad_id`, `event_type`, `created_at`),
  KEY `idx_fmadserver_events_date_type` (`created_at`, `event_type`),
  CONSTRAINT `fk_fmadserver_events_ad` FOREIGN KEY (`ad_id`) REFERENCES `[db_prefix]ads` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ad_daily_stats (one row per ad and day)
CREATE TABLE IF NOT EXISTS `[db_prefix]ad_daily_stats` (
  `ad_id` BIGINT UNSIGNED NOT NULL,
  `stat_date` DATE NOT NULL,
  `impressions` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `clicks` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `spend_cents` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`ad_id`, `stat_date`),
  KEY `idx_fmadserver_daily_date` (`stat_date`),
  CONSTRAINT `fk_fmadserver_daily_ad` FOREIGN KEY (`ad_id`) REFERENCES `[db_prefix]ads` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ad_alerts (sent low budget and expiry warnings)
CREATE TABLE IF NOT EXISTS `[db_prefix]ad_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` BIGINT UNSIGNED NOT NULL,
  `alert_type` VARCHAR(32) NOT NULL,
  `alert_key` VARCHAR(128) NOT NULL,
  `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_ad_alert` (`ad_id`, `alert_type`, `alert_key`),
  KEY `idx_fmadserver_ad_alerts_ad` (`ad_id`),
  CONSTRAINT `fk_fmadserver_ad_alerts_ad` FOREIGN KEY (`ad_id`) REFERENCES `[db_prefix]ads` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- user_alerts (sent low wallet and weekly summary notices)
CREATE TABLE IF NOT EXISTS `[db_prefix]user_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `alert_type` VARCHAR(32) NOT NULL,
  `alert_key` VARCHAR(128) NOT NULL,
  `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_user_alert` (`user_id`, `alert_type`, `alert_key`),
  KEY `idx_fmadserver_user_alerts_user` (`user_id`),
  CONSTRAINT `fk_fmadserver_user_alerts_user` FOREIGN KEY (`user_id`) REFERENCES `[db_prefix]users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- auto_reload_log (automatic wallet top-up attempts)
CREATE TABLE IF NOT EXISTS `[db_prefix]auto_reload_log` (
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
  CONSTRAINT `fk_fmadserver_auto_reload_user` FOREIGN KEY (`user_id`) REFERENCES `[db_prefix]users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- wallet_transactions
CREATE TABLE IF NOT EXISTS `[db_prefix]wallet_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `amount_cents` BIGINT NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'USD',
  `transaction_type` ENUM('top_up', 'ad_charge', 'refund', 'adjustment', 'brand_credit') NOT NULL,
  `provider_reference` VARCHAR(191) NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_wallet_provider_reference` (`provider_reference`),
  KEY `idx_fmadserver_wallet_user_date` (`user_id`, `created_at`),
  CONSTRAINT `fk_fmadserver_wallet_user` FOREIGN KEY (`user_id`) REFERENCES `[db_prefix]users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- payment_checkouts
CREATE TABLE IF NOT EXISTS `[db_prefix]payment_checkouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `provider_session_id` VARCHAR(191) NOT NULL,
  `amount_cents` BIGINT UNSIGNED NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'USD',
  `status` ENUM('pending', 'paid', 'expired') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_checkout_provider_session` (`provider_session_id`),
  KEY `idx_fmadserver_checkout_user_date` (`user_id`, `created_at`),
  CONSTRAINT `fk_fmadserver_checkout_user` FOREIGN KEY (`user_id`) REFERENCES `[db_prefix]users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- settings
CREATE TABLE IF NOT EXISTS `[db_prefix]settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` VARCHAR(191) NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ad_stats (legacy aggregate table kept for compatibility)
CREATE TABLE IF NOT EXISTS `[db_prefix]ad_stats` (
  `zone` VARCHAR(64) NOT NULL,
  `ad_key` CHAR(64) NOT NULL,
  `ad_url` TEXT NOT NULL,
  `impressions` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `clicks` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`zone`, `ad_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- default pricing settings
INSERT IGNORE INTO `[db_prefix]settings` (`setting_key`, `setting_value`) VALUES ('free_impressions', '1000'), ('cpm_cents', '0'), ('cpc_cents', '0'), ('video_cpm_cents', '0'), ('video_cpc_cents', '0'), ('articles_iframe_enabled', '0'), ('brand_pro_discount_percent', '20'), ('brand_pro_monthly_credit_cents', '500'), ('low_budget_alert_percent', '20'), ('expiry_alert_days', '3'), ('wallet_low_alert_cents', '500'), ('geo_source', 'traffic'), ('geo_file', '');

-- Quick Links item for member.php
INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Movable`, `Clonable`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `Icon`, `BQuickLink`, `Statistics`) VALUES (0, 'FMAdServer', '_bx_fmadserver_menu', 'modules/?r=fmadserver/', 99, 'memb', '', '', '', 0, 0, 1, 1, 1, 'custom', '', 'link', 1, '');

-- admin menu item
SET @iFMAdsAdmOrder := (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id` = '2');
INSERT IGNORE INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `order`) VALUES (2, 'bx_fmadserver', '_bx_fmadserver_admin_menu', '{siteUrl}modules/?r=fmadserver/administration/', 'FM Ad Server module', 'link', IFNULL(@iFMAdsAdmOrder, 0) + 1);

-- alert email templates
INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_low_budget', 'Your ad budget is low', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> has <Remaining> left in its total budget of <Budget>.</p>\r\n\r\n<p>When the budget reaches zero, the ad pauses and stops showing.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server low total budget alert', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_low_budget' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_low_daily_budget', 'Today\'s ad budget is low', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> has <Remaining> left in today\'s budget of <Budget>.</p>\r\n\r\n<p>When today\'s budget reaches zero, the ad pauses for the rest of the day and starts again tomorrow.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server low daily budget alert', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_low_daily_budget' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_expiry', 'Your ad ends soon', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> ends on <ExpiresOn> (<ExpireText>).</p>\r\n\r\n<p>When it ends, the ad pauses and stops showing.</p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server ad ending soon alert', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_expiry' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_wallet_low', 'Your ad wallet balance is low', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad wallet balance is <Balance>. This is at or below the low balance warning of <Threshold>.</p>\r\n\r\n<p>An ad pauses when it reaches the free impression limit and the wallet is empty. Add funds to keep it running.</p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<DashboardLink>">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server low wallet balance alert', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_wallet_low' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_approved', 'Your ad is approved', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> was approved and is active.</p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<p><a href="<DashboardLink>">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server ad approved notice', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_approved' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_rejected', 'Your ad was not approved', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> was not approved. Change the ad or the media and send it for review again.</p>\r\n\r\n<p><a href="<EditLink>">Edit your ad</a></p>\r\n\r\n<p><a href="<DashboardLink>">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server ad rejected notice', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_rejected' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_paused', 'Your ad is paused', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> is paused.</p>\r\n\r\n<p><ReasonText></p>\r\n\r\n<p><a href="<TopUpLink>">Add funds to your wallet</a></p>\r\n\r\n<p><a href="<EditLink>">Edit your ad</a> · <a href="<AdLink>">Open your ad</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server ad paused notice', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_paused' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_ad_resumed', 'Your ad is running again', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Your ad <b><AdName></b> is active again.</p>\r\n\r\n<p><a href="<AdLink>">Open your ad</a></p>\r\n\r\n<p><a href="<DashboardLink>">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server ad resumed notice', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_ad_resumed' AND `LangID` = 0);

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) SELECT 'fmads_weekly_summary', 'Your weekly ad performance summary', '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <DisplayName></b>,</p>\r\n\r\n<p>Here is your ad performance for <WeekStart> to <WeekEnd>:</p>\r\n\r\n<table role="presentation" cellpadding="6" cellspacing="0" border="1" style="border-collapse:collapse;font-size:13px;">\r\n<thead><tr><th align="left">Ad</th><th align="left">Status</th><th align="right">Impressions</th><th align="right">Clicks</th><th align="right">Spend</th></tr></thead>\r\n<tbody><AdStatsRows></tbody>\r\n</table>\r\n\r\n<p>Total impressions: <TotalImpressions><br>Total clicks: <TotalClicks><br>Total spend: <TotalSpend></p>\r\n\r\n<p>Wallet balance: <WalletBalance></p>\r\n\r\n<p><a href="<TopUpLink>">Add funds</a> · <a href="<DashboardLink>">Open your dashboard</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'FM Ad Server weekly ad performance summary', 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'fmads_weekly_summary' AND `LangID` = 0);

-- cron jobs: check budgets/expiry every 5 minutes; weekly summary on Monday
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `eval`) SELECT 'FMAdServer', '*/5 * * * *', 'BxFmadserverCron', 'modules/boonex/fmadserver/classes/BxFmadserverCron.php', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'FMAdServer');

INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `eval`) SELECT 'FMAdServerWeekly', '0 8 * * 1', 'BxFmadserverWeeklyCron', 'modules/boonex/fmadserver/classes/BxFmadserverCron.php', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'FMAdServerWeekly');
