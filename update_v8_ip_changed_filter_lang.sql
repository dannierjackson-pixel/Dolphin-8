-- IP changed quick filter: add the English label for the member list filter.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing keys and strings are kept.

SET SESSION sql_mode = '';

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_adm_txt_mp_ip_changed';

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`, 'IP changed'
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` = '_adm_txt_mp_ip_changed';
