-- Moderator system membership, reports, private profile notes and temporary suspensions.
-- Run on an existing Dolphin database, then clear the cache from Admin -> Tools -> Cache
-- (or clear the cache folder).
-- Safe to run again: tables use IF NOT EXISTS, actions use INSERT IGNORE, and the
-- Moderator permission set is reset to Standard permissions plus moderation actions.
--
-- Result:
--   System level: Moderator (active, not purchasable, removable = no)
--   Standard/Promotion/Brand Pro: report content
--   Moderator: Standard permissions + moderation permissions for profiles, posts,
--              comments, blogs, groups, forums and other modules + new actions.
--   Tables: sys_reports, sys_mod_notes, sys_mod_suspensions, sys_profile_links

SET SESSION sql_mode = '';

-- 1. New tables.
CREATE TABLE IF NOT EXISTS `sys_reports` (
  `ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ReportType` varchar(32) NOT NULL DEFAULT '',
  `ObjectType` varchar(32) NOT NULL DEFAULT '',
  `ObjectID` int(10) unsigned NOT NULL DEFAULT 0,
  `ParentID` int(10) unsigned NOT NULL DEFAULT 0,
  `SystemName` varchar(64) NOT NULL DEFAULT '',
  `ReportedProfileID` int(10) unsigned NOT NULL DEFAULT 0,
  `ReporterID` int(10) unsigned NOT NULL DEFAULT 0,
  `ObjectURL` varchar(500) NOT NULL DEFAULT '',
  `ObjectText` text NOT NULL,
  `IPAddress` varchar(255) NOT NULL DEFAULT '',
  `Status` varchar(20) NOT NULL DEFAULT 'new',
  `DateAdded` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`ID`),
  KEY `ReportType` (`ReportType`),
  KEY `ReportedProfileID` (`ReportedProfileID`),
  KEY `ReporterID` (`ReporterID`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `sys_mod_notes` (
  `ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ProfileID` int(10) unsigned NOT NULL DEFAULT 0,
  `AuthorID` int(10) unsigned NOT NULL DEFAULT 0,
  `Note` text NOT NULL,
  `DateAdded` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`ID`),
  KEY `ProfileID` (`ProfileID`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `sys_mod_suspensions` (
  `ProfileID` int(10) unsigned NOT NULL DEFAULT 0,
  `Days` int(10) unsigned NOT NULL DEFAULT 0,
  `Reason` text NOT NULL,
  `ModeratorID` int(10) unsigned NOT NULL DEFAULT 0,
  `DateStarts` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `DateExpires` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `EmailSent` tinyint(1) NOT NULL DEFAULT 0,
  `DateAdded` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`ProfileID`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `sys_profile_links` (
  `ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `MainProfileID` int(10) unsigned NOT NULL DEFAULT 0,
  `ExtraProfileID` int(10) unsigned NOT NULL DEFAULT 0,
  `DateAdded` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`ID`),
  UNIQUE KEY `ProfilePair` (`MainProfileID`, `ExtraProfileID`),
  KEY `ExtraProfileID` (`ExtraProfileID`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

-- 2. New actions.
INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'report content' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'report content');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'moderator access' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'moderator access');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'moderator notes' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'moderator notes');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'edit any profile' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'edit any profile');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'create additional profile' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'create additional profile');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'suspend members' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'suspend members');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'suspend send email' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'suspend send email');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'comments edit any' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'comments edit any');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'comments remove any' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'comments remove any');

-- 3. Create the Moderator level as a system level if it is missing.
INSERT INTO `sys_acl_levels`
(`Name`, `Icon`, `Description`, `Active`, `Purchasable`, `Removable`, `Order`)
SELECT 'Moderator', 'member.png', 'Moderator membership level.', 'yes', 'no', 'no', 5
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_levels` WHERE `Name` = 'Moderator');

UPDATE `sys_acl_levels`
SET `Active` = 'yes', `Purchasable` = 'no', `Removable` = 'no'
WHERE `Name` = 'Moderator';

-- 4. Every member can report content.
INSERT IGNORE INTO `sys_acl_matrix`
(`IDLevel`, `IDAction`, `AllowedCount`, `AllowedPeriodLen`, `AllowedPeriodStart`, `AllowedPeriodEnd`, `AdditionalParamValue`)
SELECT l.`ID`, a.`ID`, NULL, NULL, NULL, NULL, NULL
FROM `sys_acl_levels` l
JOIN `sys_acl_actions` a ON a.`Name` = 'report content'
WHERE l.`Name` IN ('Standard', 'Promotion', 'Brand Pro', 'Moderator');

-- 5. Reset Moderator permissions to Standard, then add all moderation actions.
DELETE FROM `sys_acl_matrix`
WHERE `IDLevel` = (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Moderator' LIMIT 1);

INSERT INTO `sys_acl_matrix`
(`IDLevel`, `IDAction`, `AllowedCount`, `AllowedPeriodLen`, `AllowedPeriodStart`, `AllowedPeriodEnd`, `AdditionalParamValue`)
SELECT
  (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Moderator' LIMIT 1),
  m.`IDAction`,
  m.`AllowedCount`,
  m.`AllowedPeriodLen`,
  m.`AllowedPeriodStart`,
  m.`AllowedPeriodEnd`,
  m.`AdditionalParamValue`
FROM `sys_acl_matrix` m
WHERE m.`IDLevel` = (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Standard' LIMIT 1);

INSERT IGNORE INTO `sys_acl_matrix`
(`IDLevel`, `IDAction`, `AllowedCount`, `AllowedPeriodLen`, `AllowedPeriodStart`, `AllowedPeriodEnd`, `AdditionalParamValue`)
SELECT
  (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Moderator' LIMIT 1),
  a.`ID`, NULL, NULL, NULL, NULL, NULL
FROM `sys_acl_actions` a
WHERE a.`Name` IN (
  'report content', 'moderator access', 'moderator notes',
  'edit any profile', 'create additional profile',
  'suspend members', 'suspend send email',
  'comments edit any', 'comments remove any',
  'ads edit any ad', 'ads delete any ad', 'ads approving',
  'Articles Delete',
  'blog posts edit any post', 'blog posts delete any post', 'blog posts approving',
  'blog posts comments delete and edit',
  'events comments delete and edit', 'events edit any event', 'events delete any event',
  'events approve', 'events broadcast message',
  'files delete', 'files approve', 'files edit',
  'forum edit all', 'forum delete all', 'forum make sticky', 'forum del topics',
  'forum move topics', 'forum hide topics', 'forum unhide topics',
  'forum hide posts', 'forum unhide posts',
  'groups comments delete and edit', 'groups edit any group', 'groups delete any group',
  'groups approve groups', 'groups broadcast message',
  'photos delete', 'photos approve', 'photos edit',
  'sites edit any site', 'sites delete any site', 'sites approve',
  'store product comments delete and edit', 'store edit any product',
  'store delete any product', 'store approve product',
  'videos delete', 'videos approve', 'videos edit',
  'timeline repost', 'timeline post comment', 'timeline delete comment'
);

-- 6. English labels for the new actions in Admin -> Settings -> Membership Levels.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_mma_report_content' AS `Key`
  UNION ALL SELECT '_mma_moderator_access'
  UNION ALL SELECT '_mma_moderator_notes'
  UNION ALL SELECT '_mma_edit_any_profile'
  UNION ALL SELECT '_mma_create_additional_profile'
  UNION ALL SELECT '_mma_suspend_members'
  UNION ALL SELECT '_mma_suspend_send_email'
  UNION ALL SELECT '_mma_comments_edit_any'
  UNION ALL SELECT '_mma_comments_remove_any'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_mma_report_content' THEN 'report content'
    WHEN '_mma_moderator_access' THEN 'moderator access'
    WHEN '_mma_moderator_notes' THEN 'moderator notes'
    WHEN '_mma_edit_any_profile' THEN 'edit any profile'
    WHEN '_mma_create_additional_profile' THEN 'create additional profile'
    WHEN '_mma_suspend_members' THEN 'suspend members'
    WHEN '_mma_suspend_send_email' THEN 'suspend and email member'
    WHEN '_mma_comments_edit_any' THEN 'edit any comment'
    WHEN '_mma_comments_remove_any' THEN 'delete any comment'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_mma_report_content', '_mma_moderator_access', '_mma_moderator_notes',
  '_mma_edit_any_profile', '_mma_create_additional_profile',
  '_mma_suspend_members', '_mma_suspend_send_email',
  '_mma_comments_edit_any', '_mma_comments_remove_any'
);
