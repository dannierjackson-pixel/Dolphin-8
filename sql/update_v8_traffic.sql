-- Dolphin 8 Traffic Stats update for existing sites.
-- Run this file once in phpMyAdmin or the MySQL command line.
-- Then clear the cache. The page is at Admin -> Traffic Stats.
-- Fresh installs already include this update.

-- 1. Daily visitor rows. One row per visitor per day, with location and bot flag.
CREATE TABLE IF NOT EXISTS `sys_traffic_visits` (
  `id` bigint(20) unsigned NOT NULL auto_increment,
  `day` date NOT NULL,
  `visitor_hash` char(64) NOT NULL default '',
  `country_code` char(2) NOT NULL default '',
  `country_name` varchar(100) NOT NULL default '',
  `region_code` varchar(16) NOT NULL default '',
  `region_name` varchar(100) NOT NULL default '',
  `is_bot` tinyint(1) unsigned NOT NULL default 0,
  `pageviews` int(10) unsigned NOT NULL default 0,
  `first_seen` int(10) unsigned NOT NULL default 0,
  `last_seen` int(10) unsigned NOT NULL default 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `day_visitor` (`day`,`visitor_hash`),
  KEY `day_bot` (`day`,`is_bot`),
  KEY `location` (`country_code`,`region_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 2. Location cache keyed by hashed IP address.
CREATE TABLE IF NOT EXISTS `sys_traffic_geo_cache` (
  `ip_hash` char(64) NOT NULL default '',
  `country_code` char(2) NOT NULL default '',
  `country_name` varchar(100) NOT NULL default '',
  `region_code` varchar(16) NOT NULL default '',
  `region_name` varchar(100) NOT NULL default '',
  `updated_at` int(10) unsigned NOT NULL default 0,
  PRIMARY KEY (`ip_hash`),
  KEY `updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 3. Rename the empty duplicate Builders menu row to Traffic Stats.
UPDATE `sys_menu_admin`
SET `name` = 'traffic_stats',
    `title` = '_adm_mmi_traffic_stats',
    `url` = '{siteAdminUrl}traffic_stats.php',
    `description` = 'Website traffic graphs, monthly trends and visitor locations',
    `icon` = 'bar-chart col-blue3',
    `icon_large` = 'bar-chart'
WHERE `parent_id` = 0
  AND `name` = ''
  AND `title` = '_adm_mmi_builders'
  AND (`url` = '' OR `url` IS NULL);

-- 4. Add Traffic Stats when the empty duplicate Builders row is not present.
INSERT INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `icon_large`, `check`, `order`)
SELECT 0, 'traffic_stats', '_adm_mmi_traffic_stats', '{siteAdminUrl}traffic_stats.php',
       'Website traffic graphs, monthly trends and visitor locations',
       'bar-chart col-blue3', 'bar-chart', '', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_admin` WHERE `name` = 'traffic_stats');

-- 5. English label for the Traffic Stats menu item.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_adm_mmi_traffic_stats';

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`, 'Traffic Stats'
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` = '_adm_mmi_traffic_stats';
