-- Brand badge: add the missing English labels for the Brand badge.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing keys and strings are kept.

SET SESSION sql_mode = '';

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Membership' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_brand_badge' AS `Key`
  UNION ALL SELECT '_bx_brand_badge_title'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_brand_badge' THEN 'Brand'
    WHEN '_bx_brand_badge_title' THEN 'Brand account'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_bx_brand_badge', '_bx_brand_badge_title');
