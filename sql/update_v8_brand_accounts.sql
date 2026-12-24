-- Phase 1: Brand account type, Brand profile fields, and business page restriction.
-- Run once on an existing Dolphin database, then clear cache/user*.php and
-- cache/db_sys_profile_fields_*.php (or the full cache folder).

SET SESSION sql_mode = '';

ALTER TABLE `Profiles`
  ADD COLUMN IF NOT EXISTS `AccountType` enum('personal','brand') NOT NULL DEFAULT 'personal',
  ADD COLUMN IF NOT EXISTS `BrandName` varchar(128) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `BrandCategory` varchar(64) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `BrandWebsite` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `BrandAbout` text NOT NULL;

SET @iGeneral = (SELECT `ID` FROM `sys_profile_fields` WHERE `Name` = 'General Info' AND `Type` = 'block' LIMIT 1);

-- Account type selector: join page 1 and Edit Profile, not shown on profile view.
INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'AccountType', 'select_one', 'select', '', NULL, NULL, 'personal\nbrand', 'LKey', '', 0, 'personal', 1, 1, 0, @iGeneral, 0.5, @iGeneral, 0.5, @iGeneral, 0.5, @iGeneral, 0.5, 0, NULL, 0, NULL, 0, NULL, 0, NULL, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'AccountType');

-- Brand name.
INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'BrandName', 'text', NULL, '', NULL, 100, '', 'LKey', '', 0, '', 0, 1, 0, @iGeneral, 7, @iGeneral, 8, @iGeneral, 8, @iGeneral, 8, @iGeneral, 30, @iGeneral, 30, @iGeneral, 30, @iGeneral, 30, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'BrandName');

-- Brand category.
INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'BrandCategory', 'text', NULL, '', NULL, 64, '', 'LKey', '', 0, '', 0, 1, 0, @iGeneral, 8, @iGeneral, 9, @iGeneral, 9, @iGeneral, 9, @iGeneral, 31, @iGeneral, 31, @iGeneral, 31, @iGeneral, 31, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'BrandCategory');

-- Brand website.
INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'BrandWebsite', 'text', NULL, '', NULL, 200, '', 'LKey', '', 0, '', 0, 1, 0, @iGeneral, 9, @iGeneral, 10, @iGeneral, 10, @iGeneral, 10, @iGeneral, 32, @iGeneral, 32, @iGeneral, 32, @iGeneral, 32, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'BrandWebsite');

-- About the brand.
INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'BrandAbout', 'area', NULL, '', NULL, 1000, '', 'LKey', '', 0, '', 0, 1, 0, @iGeneral, 10, @iGeneral, 11, @iGeneral, 11, @iGeneral, 11, @iGeneral, 33, @iGeneral, 33, @iGeneral, 33, @iGeneral, 33, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'BrandAbout');
