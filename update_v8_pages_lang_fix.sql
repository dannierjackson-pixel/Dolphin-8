-- Pages module: add missing English labels for Brand and Band page buttons.
-- Run once on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing keys and strings are kept.

SET SESSION sql_mode = '';

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_pages_brand_only' AS `Key`
  UNION ALL SELECT '_bx_pages_add_band'
  UNION ALL SELECT '_bx_pages_menu_add_band'
  UNION ALL SELECT '_bx_pages_edit_profile'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_pages_brand_only' THEN 'Business pages are only for Brand accounts. Switch to Brand in Edit Profile.'
    WHEN '_bx_pages_add_band' THEN 'Create a Band Page'
    WHEN '_bx_pages_menu_add_band' THEN 'Add Band Page'
    WHEN '_bx_pages_edit_profile' THEN 'Edit Profile'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_bx_pages_brand_only', '_bx_pages_add_band', '_bx_pages_menu_add_band', '_bx_pages_edit_profile');
