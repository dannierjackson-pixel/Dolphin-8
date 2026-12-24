-- Profile signup and last login IP fields.
-- Adds SignupIP and LastLoginIP to Profiles and shows them in the Admin Controls profile block.
-- Run on an existing Dolphin database, then clear cache/user*.php and
-- cache/db_sys_profile_fields_*.php (or the full cache folder).
-- Safe to run again: existing columns, fields, and values are kept.

SET SESSION sql_mode = '';

ALTER TABLE `Profiles`
  ADD COLUMN IF NOT EXISTS `SignupIP` varchar(45) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `LastLoginIP` varchar(45) NOT NULL DEFAULT '';

-- Best effort backfill from old member IP visits (IPv4 only).
UPDATE `Profiles` AS p
SET p.`SignupIP` = (
  SELECT INET_NTOA(v.`From`) FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
  ORDER BY v.`DateTime` ASC, v.`ID` ASC LIMIT 1
)
WHERE p.`SignupIP` = '' AND EXISTS (
  SELECT 1 FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
);

UPDATE `Profiles` AS p
SET p.`LastLoginIP` = (
  SELECT INET_NTOA(v.`From`) FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
  ORDER BY v.`DateTime` DESC, v.`ID` DESC LIMIT 1
)
WHERE p.`LastLoginIP` = '' AND EXISTS (
  SELECT 1 FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
);

-- Put the IP fields next to the matching date fields in the Admin Controls block.
SET @iAdminBlock = (SELECT `ID` FROM `sys_profile_fields` WHERE `Name` = 'Admin Controls' AND `Type` = 'block' LIMIT 1);

UPDATE `sys_profile_fields` SET `ViewAdmOrder` = 4, `ViewModOrder` = 4 WHERE `Name` = 'DateLastLogin';
UPDATE `sys_profile_fields` SET `ViewAdmOrder` = 6, `ViewModOrder` = 6 WHERE `Name` = 'DateLastEdit';

INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'SignupIP', 'system', NULL, '', NULL, NULL, '', 'LKey', '', 0, '', 0, 0, 0, 0, NULL, 0, NULL, 0, NULL, 0, NULL, 0, NULL, @iAdminBlock, 3, @iAdminBlock, 3, 0, NULL, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL
WHERE @iAdminBlock IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'SignupIP');

INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'LastLoginIP', 'system', NULL, '', NULL, NULL, '', 'LKey', '', 0, '', 0, 0, 0, 0, NULL, 0, NULL, 0, NULL, 0, NULL, 0, NULL, @iAdminBlock, 5, @iAdminBlock, 5, 0, NULL, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL
WHERE @iAdminBlock IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'LastLoginIP');

-- Labels for the new fields.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE(
  (SELECT `IDCategory` FROM `sys_localization_keys` WHERE `Key` = '_FieldCaption_DateReg_View' LIMIT 1),
  (SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1),
  0
), k.`Key`
FROM (
  SELECT '_FieldCaption_SignupIP_View' AS `Key`
  UNION ALL SELECT '_FieldCaption_LastLoginIP_View'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_FieldCaption_SignupIP_View' THEN 'Signup IP'
    WHEN '_FieldCaption_LastLoginIP_View' THEN 'Last Login IP'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_FieldCaption_SignupIP_View', '_FieldCaption_LastLoginIP_View');
