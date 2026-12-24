-- IP changed marker: add the English labels for the last login IP marker.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing keys and strings are kept.

SET SESSION sql_mode = '';

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_ip_changed' AS `Key`
  UNION ALL SELECT '_bx_ip_changed_title'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_ip_changed' THEN 'IP changed'
    WHEN '_bx_ip_changed_title' THEN 'Last login IP is different from signup IP'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_bx_ip_changed', '_bx_ip_changed_title');
