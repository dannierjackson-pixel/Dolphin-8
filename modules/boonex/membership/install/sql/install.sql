SET @sModuleName = 'Membership';


-- options
SET @iCategoryOrder = (SELECT MAX(`menu_order`) FROM `sys_options_cats`) + 1;
INSERT INTO `sys_options_cats` (`name` , `menu_order` )
SELECT @sModuleName, @iCategoryOrder FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options_cats` WHERE `name` = @sModuleName);
SET @iCategoryId = (SELECT `ID` FROM `sys_options_cats` WHERE `name` = @sModuleName LIMIT 1);

INSERT IGNORE INTO `sys_options` (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`, `AvailableValues`) VALUES
('mbp_disable_free_join', '', @iCategoryId, 'Disable free join', 'checkbox', '', '', 1, ''),
('mbp_enable_standard_for_paid_join', 'on', @iCategoryId, 'Enable Standard membership level on "Pay Before Join" form', 'checkbox', '', '', 2, ''),
('mbp_enable_captcha_for_paid_join', 'on', @iCategoryId, 'Enable Captcha on "Pay Before Join" form', 'checkbox', '', '', 3, ''),
('permalinks_module_membership', 'on', 26, 'Enable friendly membership permalink', 'checkbox', '', '', 0, '');


-- menus
INSERT IGNORE INTO `sys_permalinks`(`standard`, `permalink`, `check`) VALUES('modules/?r=membership/', 'm/membership/', 'permalinks_module_membership');

INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `BQuickLink`, `Statistics`)
SELECT 118, 'My Membership', '_membership_tmenu_item_my_membership', 'modules/?r=membership/index', 4, 'memb', '', '', '', 1, 1, 1, 'custom', '', 0, ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_top` WHERE `Name` = 'My Membership');

SET @iParent = 2;
SET @iOrder = (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id`=@iParent);
INSERT INTO `sys_menu_admin`(`parent_id`, `name`, `title`, `url`, `description`, `icon`, `icon_large`, `check`, `order`)
SELECT @iParent, @sModuleName, '_membership_admin_menu_sitem', '{siteUrl}modules/?r=membership/admin/', 'For managing Memberships', 'certificate', '', '', @iOrder+1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_admin` WHERE `name` = @sModuleName);


-- pages and blocks
SET @iPCPOrder = (SELECT MAX(`Order`) FROM `sys_page_compose_pages`);
INSERT IGNORE INTO `sys_page_compose_pages`(`Name`, `Title`, `Order`) VALUES 
('bx_mbp_my_membership', 'Membership My', @iPCPOrder + 1),
('bx_mbp_join', 'Membership Join', @iPCPOrder + 2);

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`)
SELECT 'bx_mbp_join', '1200px', 'Select Level', '_membership_bcaption_purchase_level', 1, 1, 'Select', '', 1, 100, 'non,memb', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_mbp_join' AND `Func` = 'Select');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`)
SELECT 'bx_mbp_my_membership', '1200px', 'My Level', '_membership_bcaption_my_status', 1, 0, 'Current', '', 1, 28.1, 'memb', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_mbp_my_membership' AND `Func` = 'Current');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`)
SELECT 'bx_mbp_my_membership', '1200px', 'Available Levels', '_membership_bcaption_select_level', 2, 0, 'Available', '', 1, 71.9, 'memb', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_mbp_my_membership' AND `Func` = 'Available');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`)
SELECT 'profile', '1200px', 'Membership status', '_membership_bcaption_profile_status', 2, 0, 'PHP', 'return BxDolService::call(''membership'', ''profile_block'', array($this->oProfileGen->_iProfileID));', 1, 71.9, 'non,memb', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'profile' AND `Caption` = '_membership_bcaption_profile_status');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`)
SELECT 'profile', '1200px', 'Brand Pro badge', '_membership_bcaption_brand_pro', 3, 0, 'PHP', 'return BxDolService::call(''membership'', ''brand_pro_block'', array($this->oProfileGen->_iProfileID));', 11, 28.1, 'non,memb', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'profile' AND (`Caption` = '_membership_bcaption_brand_pro' OR (`Caption` = 'Brand Pro' AND `Func` = 'Echo')));



-- Brand Pro renewal reminders
CREATE TABLE IF NOT EXISTS `bx_mbp_brand_pro_reminders` (
  `IDMember` int(10) unsigned NOT NULL,
  `IDLevel` smallint(5) unsigned NOT NULL,
  `DateExpires` datetime NOT NULL,
  `ReminderDays` smallint(5) unsigned NOT NULL,
  `DateSent` datetime NOT NULL,
  PRIMARY KEY (`IDMember`, `IDLevel`, `DateExpires`, `ReminderDays`),
  KEY `DateSent` (`DateSent`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  't_BrandProExpire',
  'Your Brand Pro membership expires soon',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <RealName></b>,</p>\r\n\r\n<p>Your <SiteName> Brand Pro membership will expire <ExpireText>.</p>\r\n\r\n<p><a href="<RenewUrl>">Renew Brand Pro</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'Brand Pro renewal reminder', 0
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `sys_email_templates` WHERE `Name` = 't_BrandProExpire' AND `LangID` = 0
);


-- cron
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `eval`)
SELECT @sModuleName, '* * * * *', 'BxMbpCron', 'modules/boonex/membership/classes/BxMbpCron.php', ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = @sModuleName);


-- alerts
INSERT IGNORE INTO `sys_alerts_handlers`(`name`, `class`, `file`, `eval`) VALUES 
(@sModuleName, 'BxMbpResponse', 'modules/boonex/membership/classes/BxMbpResponse.php', '');
SET @iHandlerId = (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = @sModuleName LIMIT 1);

INSERT IGNORE INTO `sys_alerts` (`unit`, `action`, `handler_id`) VALUES
('system', 'page_output', @iHandlerId),
('profile', 'show_join_form', @iHandlerId);


-- Brand Pro system membership preset.
-- Creates the Brand Pro membership level, permissions, prices and labels.
-- Safe to run again.
SET SESSION sql_mode = '';

-- 1. Create the Brand Pro level as a system level if it is missing.
INSERT INTO `sys_acl_levels`
(`Name`, `Icon`, `Description`, `Active`, `Purchasable`, `Removable`, `Order`)
SELECT
  'Brand Pro', 'member.png', 'Brands Pro membership level.', 'yes', 'yes', 'no', 4
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro');

UPDATE `sys_acl_levels`
SET `Active` = 'yes', `Purchasable` = 'yes', `Removable` = 'no'
WHERE `Name` = 'Brand Pro';

-- 2. Add the two brand-only actions if they are missing.
INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'brand analytics' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'brand analytics');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'brand unlimited pages' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'brand unlimited pages');

-- 3. Reset Brand Pro permissions to Standard, plus the private forum actions.
DELETE FROM `sys_acl_matrix`
WHERE `IDLevel` = (
  SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1
);

INSERT INTO `sys_acl_matrix`
(
  `IDLevel`,
  `IDAction`,
  `AllowedCount`,
  `AllowedPeriodLen`,
  `AllowedPeriodStart`,
  `AllowedPeriodEnd`,
  `AdditionalParamValue`
)
SELECT
  (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1),
  m.`IDAction`,
  m.`AllowedCount`,
  m.`AllowedPeriodLen`,
  m.`AllowedPeriodStart`,
  m.`AllowedPeriodEnd`,
  m.`AdditionalParamValue`
FROM `sys_acl_matrix` m
WHERE m.`IDLevel` = (
  SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Standard' LIMIT 1
);

INSERT IGNORE INTO `sys_acl_matrix`
(
  `IDLevel`,
  `IDAction`,
  `AllowedCount`,
  `AllowedPeriodLen`,
  `AllowedPeriodStart`,
  `AllowedPeriodEnd`,
  `AdditionalParamValue`
)
SELECT
  (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1),
  m.`IDAction`,
  m.`AllowedCount`,
  m.`AllowedPeriodLen`,
  m.`AllowedPeriodStart`,
  m.`AllowedPeriodEnd`,
  m.`AdditionalParamValue`
FROM `sys_acl_matrix` m
JOIN `sys_acl_actions` a ON a.`ID` = m.`IDAction`
WHERE m.`IDLevel` = (
  SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Promotion' LIMIT 1
)
AND a.`Name` IN ('forum private read', 'forum private post');

-- Grant the two brand-only actions to Brand Pro.
INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT l.`ID`, a.`ID`
FROM `sys_acl_levels` l
JOIN `sys_acl_actions` a ON a.`Name` IN ('brand analytics', 'brand unlimited pages')
WHERE l.`Name` = 'Brand Pro';

-- 4. Add the 30-day and 365-day prices. Existing prices with the same
--    level and days are updated instead of duplicated.
INSERT INTO `sys_acl_level_prices` (`IDLevel`, `Days`, `Price`)
SELECT `ID`, 30, 4.99 FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1
ON DUPLICATE KEY UPDATE `Price` = VALUES(`Price`);

INSERT INTO `sys_acl_level_prices` (`IDLevel`, `Days`, `Price`)
SELECT `ID`, 365, 49.99 FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1
ON DUPLICATE KEY UPDATE `Price` = VALUES(`Price`);

-- 5. Add the English labels for the brand-only actions and the analytics page.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_mma_brand_analytics' AS `Key`
  UNION ALL SELECT '_mma_brand_unlimited_pages'
  UNION ALL SELECT '_bx_pages_analytics'
  UNION ALL SELECT '_bx_pages_analytics_title'
  UNION ALL SELECT '_bx_pages_analytics_denied'
  UNION ALL SELECT '_bx_pages_analytics_empty'
  UNION ALL SELECT '_bx_pages_analytics_pages'
  UNION ALL SELECT '_bx_pages_analytics_views'
  UNION ALL SELECT '_bx_pages_analytics_followers'
  UNION ALL SELECT '_bx_pages_analytics_posts'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_mma_brand_analytics' THEN 'brand analytics'
    WHEN '_mma_brand_unlimited_pages' THEN 'brand unlimited pages'
    WHEN '_bx_pages_analytics' THEN 'Analytics'
    WHEN '_bx_pages_analytics_title' THEN 'Brand Analytics'
    WHEN '_bx_pages_analytics_denied' THEN 'Brand analytics is available for Brand Pro members only.'
    WHEN '_bx_pages_analytics_empty' THEN 'You have no pages yet.'
    WHEN '_bx_pages_analytics_pages' THEN 'Pages'
    WHEN '_bx_pages_analytics_views' THEN 'Views'
    WHEN '_bx_pages_analytics_followers' THEN 'Followers'
    WHEN '_bx_pages_analytics_posts' THEN 'Posts'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_mma_brand_analytics', '_mma_brand_unlimited_pages',
  '_bx_pages_analytics', '_bx_pages_analytics_title',
  '_bx_pages_analytics_denied', '_bx_pages_analytics_empty',
  '_bx_pages_analytics_pages', '_bx_pages_analytics_views',
  '_bx_pages_analytics_followers', '_bx_pages_analytics_posts'
);


-- Moderation preset (same as sql/update_v8_moderation.sql)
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

-- BEGIN Dolphin 8 page layout defaults
-- Saved from the XAMPP site on 2026-12-26. These updates keep the current
-- page columns, right sidebars, block order, visibility and settings as defaults.
SET SESSION sql_mode = '';

UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 1, `Order` = 1, `ColWidth` = 100, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 1, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_mbp_join' AND `Func` = 'Select' AND `Caption` = '_membership_bcaption_purchase_level' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 1, `Order` = 0, `ColWidth` = 75, `Visible` = 'memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 1, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_mbp_my_membership' AND `Func` = 'Available' AND `Caption` = '_membership_bcaption_select_level' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 2, `Order` = 0, `ColWidth` = 25, `Visible` = 'memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 1, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_mbp_my_membership' AND `Func` = 'Current' AND `Caption` = '_membership_bcaption_my_status' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 2, `Order` = 0, `ColWidth` = 75, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 1, `Cache` = 0, `MinWidth` = 0, `Content` = 'return BxDolService::call(\'membership\', \'profile_block\', array($this->oProfileGen->_iProfileID));' WHERE `Page` = 'profile' AND `Func` = 'PHP' AND `Caption` = '_membership_bcaption_profile_status' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 3, `Order` = 0, `ColWidth` = 25, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 11, `Cache` = 0, `MinWidth` = 0, `Content` = 'return BxDolService::call(\'membership\', \'brand_pro_block\', array($this->oProfileGen->_iProfileID));' WHERE `Page` = 'profile' AND `Func` = 'PHP' AND `Caption` = '_membership_bcaption_brand_pro' LIMIT 1;
-- END Dolphin 8 page layout defaults
