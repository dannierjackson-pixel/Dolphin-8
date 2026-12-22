-- Family Market CMS - Client Ad Server
-- Dolphin 8 module uninstall.
-- Developer: Dannie Jackson  Copyright 2026 All Rights Reserved

DELETE FROM `sys_menu_top` WHERE `Name` = 'FMAdServer';
DELETE FROM `sys_menu_admin` WHERE `name` = 'bx_fmadserver';
DELETE FROM `sys_page_compose` WHERE `Content` LIKE '%r=fmadserver/serveAd%';
DELETE FROM `sys_cron_jobs` WHERE `name` IN ('FMAdServer', 'FMAdServerWeekly');
DELETE FROM `sys_email_templates` WHERE `Name` IN ('fmads_ad_low_budget', 'fmads_ad_low_daily_budget', 'fmads_ad_expiry', 'fmads_wallet_low', 'fmads_ad_approved', 'fmads_ad_rejected', 'fmads_ad_paused', 'fmads_ad_resumed', 'fmads_weekly_summary');
DELETE s FROM `sys_localization_strings` AS s INNER JOIN `sys_localization_keys` AS k ON k.`ID` = s.`IDKey` WHERE k.`Key` LIKE '_bx_fmadserver%';
DELETE FROM `sys_localization_keys` WHERE `Key` LIKE '_bx_fmadserver%';
DELETE FROM `sys_localization_categories` WHERE `Name` = 'FM Ad Server';

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `[db_prefix]payment_checkouts`;
DROP TABLE IF EXISTS `[db_prefix]wallet_transactions`;
DROP TABLE IF EXISTS `[db_prefix]auto_reload_log`;
DROP TABLE IF EXISTS `[db_prefix]user_alerts`;
DROP TABLE IF EXISTS `[db_prefix]ad_events`;
DROP TABLE IF EXISTS `[db_prefix]ad_daily_stats`;
DROP TABLE IF EXISTS `[db_prefix]ad_alerts`;
DROP TABLE IF EXISTS `[db_prefix]ads`;
DROP TABLE IF EXISTS `[db_prefix]ad_stats`;
DROP TABLE IF EXISTS `[db_prefix]settings`;
DROP TABLE IF EXISTS `[db_prefix]users`;
SET FOREIGN_KEY_CHECKS = 1;
