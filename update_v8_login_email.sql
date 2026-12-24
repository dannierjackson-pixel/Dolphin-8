-- Member login by email: add the member login error message key.
-- Run on an existing Dolphin database after updating the files.
-- Safe to run again: existing keys and strings are kept.

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE(
  (SELECT `IDCategory` FROM `sys_localization_keys` WHERE `Key` = '_PROFILE_ERR' LIMIT 1),
  (SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1),
  0
), '_MEMBER_LOGIN_ERR'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_localization_keys` WHERE `Key` = '_MEMBER_LOGIN_ERR');

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`, 'Error!\\r\\nYour email or password was incorrect. Please try again.'
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` = '_MEMBER_LOGIN_ERR';
