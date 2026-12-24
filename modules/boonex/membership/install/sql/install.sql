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
SELECT 'profile', '1200px', 'Membership status', '_membership_bcaption_profile_status', 3, 0, 'PHP', 'return BxDolService::call(''membership'', ''profile_block'', array($this->oProfileGen->_iProfileID));', 1, 25.1, 'non,memb', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'profile' AND `Caption` = '_membership_bcaption_profile_status');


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
