-- FM Ad Server: geo-targeted ads with a local GeoIP option.
-- Adds location target columns to ads, Ad Server GeoIP settings and the
-- English labels for the Geo targeting section.
-- Run on an existing Dolphin database, then clear the cache and press
-- Recompile Languages in Admin -> Modules so the new labels show.
-- Safe to run again: columns, settings and language keys are kept.

SET SESSION sql_mode = '';

-- Add the columns only when they are missing (works on MySQL and MariaDB).
SET @s = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `bx_fmadserver_ads` ADD COLUMN `target_countries` VARCHAR(500) NOT NULL DEFAULT \'\' AFTER `alt_text`',
  'SELECT 1')
  FROM information_schema.`COLUMNS`
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_fmadserver_ads' AND COLUMN_NAME = 'target_countries');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @s = (SELECT IF(COUNT(*) = 0,
  'ALTER TABLE `bx_fmadserver_ads` ADD COLUMN `target_regions` VARCHAR(1000) NOT NULL DEFAULT \'\' AFTER `target_countries`',
  'SELECT 1')
  FROM information_schema.`COLUMNS`
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_fmadserver_ads' AND COLUMN_NAME = 'target_regions');
PREPARE stmt FROM @s; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `bx_fmadserver_settings` (`setting_key`, `setting_value`) VALUES
  ('geo_source', 'traffic'),
  ('geo_file', '');

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'FM Ad Server' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_fmadserver_geo_section' AS `Key`
  UNION ALL SELECT '_bx_fmadserver_geo_desc'
  UNION ALL SELECT '_bx_fmadserver_geo_source'
  UNION ALL SELECT '_bx_fmadserver_geo_source_traffic'
  UNION ALL SELECT '_bx_fmadserver_geo_source_local'
  UNION ALL SELECT '_bx_fmadserver_geo_file'
  UNION ALL SELECT '_bx_fmadserver_geo_file_desc'
  UNION ALL SELECT '_bx_fmadserver_geo_err_file'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_fmadserver_geo_section' THEN 'Geo targeting (GeoIP)'
    WHEN '_bx_fmadserver_geo_desc' THEN 'Choose where visitor locations come from for geo-targeted ads. Advertisers can target countries and US states or Canadian provinces on each ad.'
    WHEN '_bx_fmadserver_geo_source' THEN 'Location source'
    WHEN '_bx_fmadserver_geo_source_traffic' THEN 'Use the Traffic Stats location source (recommended)'
    WHEN '_bx_fmadserver_geo_source_local' THEN 'Local GeoIP database file (.mmdb)'
    WHEN '_bx_fmadserver_geo_file' THEN 'GeoIP database file path'
    WHEN '_bx_fmadserver_geo_file_desc' THEN 'Use a full server path, or a path relative to the site folder, for example cache/geodb/GeoLite2-City.mmdb. In local mode, if the file is missing or invalid, locations show as Unknown and geo-targeted ads are not served. No visitor IP is sent to another server. Cloudflare and server GeoIP headers are still used first when present.'
    WHEN '_bx_fmadserver_geo_err_file' THEN 'The local GeoIP database file could not be used: {0}'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_bx_fmadserver_geo_section',
  '_bx_fmadserver_geo_desc',
  '_bx_fmadserver_geo_source',
  '_bx_fmadserver_geo_source_traffic',
  '_bx_fmadserver_geo_source_local',
  '_bx_fmadserver_geo_file',
  '_bx_fmadserver_geo_file_desc',
  '_bx_fmadserver_geo_err_file'
);
