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
