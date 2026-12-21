-- Family Market CMS - Client Ad Server
-- Dolphin 8 module schema.
-- Developer: Dannie Jackson  Copyright 2026 All Rights Reserved

-- users
CREATE TABLE IF NOT EXISTS `[db_prefix]users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `display_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'advertiser') NOT NULL DEFAULT 'advertiser',
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `website_url` VARCHAR(2048) DEFAULT NULL,
  `registration_ip` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fmadserver_users_email` (`email`)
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
  `alt_text` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('pending', 'active', 'paused', 'rejected') NOT NULL DEFAULT 'pending',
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
INSERT IGNORE INTO `[db_prefix]settings` (`setting_key`, `setting_value`) VALUES ('free_impressions', '1000'), ('cpm_cents', '0'), ('cpc_cents', '0'), ('video_cpm_cents', '0'), ('video_cpc_cents', '0'), ('articles_iframe_enabled', '0'), ('brand_pro_discount_percent', '20'), ('brand_pro_monthly_credit_cents', '500');

-- Quick Links item for member.php
INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Movable`, `Clonable`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `Icon`, `BQuickLink`, `Statistics`) VALUES (0, 'FMAdServer', '_bx_fmadserver_menu', 'modules/?r=fmadserver/', 99, 'memb', '', '', '', 0, 0, 1, 1, 1, 'custom', '', 'link', 1, '');

-- admin menu item
SET @iFMAdsAdmOrder := (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id` = '2');
INSERT IGNORE INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `order`) VALUES (2, 'bx_fmadserver', '_bx_fmadserver_admin_menu', '{siteUrl}modules/?r=fmadserver/administration/', 'FM Ad Server module', 'link', IFNULL(@iFMAdsAdmOrder, 0) + 1);
