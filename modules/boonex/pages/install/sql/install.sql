-- Brand Pro permissions
INSERT INTO `sys_acl_actions` (`Name`) SELECT 'brand analytics' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'brand analytics');
INSERT INTO `sys_acl_actions` (`Name`) SELECT 'brand unlimited pages' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'brand unlimited pages');
INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT l.`ID`, a.`ID` FROM `sys_acl_levels` l JOIN `sys_acl_actions` a ON a.`Name` IN ('brand analytics', 'brand unlimited pages') WHERE l.`Name` = 'Brand Pro';

-- tables
CREATE TABLE IF NOT EXISTS `[db_prefix]main` (
  `ID` int(10) unsigned NOT NULL auto_increment,
  `Owner` int(10) unsigned NOT NULL default '0',
  `Kind` enum('business','band') NOT NULL default 'business',
  `Title` varchar(128) NOT NULL default '',
  `Category` varchar(64) NOT NULL default '',
  `Description` text NOT NULL,
  `Logo` varchar(255) NOT NULL default '',
  `Avatar` varchar(255) NOT NULL default '',
  `Cover` varchar(255) NOT NULL default '',
  `Uri` varchar(255) NOT NULL default '',
  `Date` int(11) NOT NULL default '0',
  `Views` int(11) NOT NULL default '0',
  PRIMARY KEY (`ID`),
  UNIQUE KEY `Uri` (`Uri`),
  KEY `Owner` (`Owner`),
  KEY `Kind` (`Kind`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `[db_prefix]posts` (
  `ID` int(10) unsigned NOT NULL auto_increment,
  `PageID` int(10) unsigned NOT NULL default '0',
  `Author` int(10) unsigned NOT NULL default '0',
  `Content` text NOT NULL,
  `Date` int(11) NOT NULL default '0',
  PRIMARY KEY (`ID`),
  KEY `PageID` (`PageID`,`Date`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `[db_prefix]leads` (
  `ID` int(10) unsigned NOT NULL auto_increment,
  `PageID` int(10) unsigned NOT NULL default '0',
  `SenderProfileID` int(10) unsigned NOT NULL default '0',
  `Name` varchar(100) NOT NULL default '',
  `Email` varchar(254) NOT NULL default '',
  `Message` text NOT NULL,
  `Date` int(11) NOT NULL default '0',
  PRIMARY KEY (`ID`),
  KEY `PageID` (`PageID`,`Date`),
  KEY `Date` (`Date`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

-- top menu
SET @iPagesMenuOrder := (SELECT `Order` + 1 FROM `sys_menu_top` WHERE `Parent` = 0 ORDER BY `Order` DESC LIMIT 1);
INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `Icon`, `BQuickLink`, `Statistics`) VALUES
(0, 'Pages', '_bx_pages_menu_root', 'modules/?r=pages/', IFNULL(@iPagesMenuOrder, 1), 'non,memb', '', '', '', 1, 1, 1, 'top', 'link', 'flag', 1, '');
SET @iPagesMenuRoot := LAST_INSERT_ID();
INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `Icon`, `BQuickLink`, `Statistics`) VALUES
(@iPagesMenuRoot, 'PagesAll', '_bx_pages_menu_all', 'modules/?r=pages/', 0, 'non,memb', '', '', '', 1, 1, 1, 'custom', '', '', 0, ''),
(@iPagesMenuRoot, 'PagesBands', '_bx_pages_menu_bands', 'modules/?r=pages/browse/band', 1, 'non,memb', '', '', '', 1, 1, 1, 'custom', '', '', 0, ''),
(@iPagesMenuRoot, 'PagesMine', '_bx_pages_menu_mine', 'modules/?r=pages/my', 2, 'memb', '', '', '', 1, 1, 1, 'custom', '', '', 0, '');

-- member menu
SET @iPagesMemberParent = (SELECT `ID` FROM `sys_menu_member` WHERE `Name` = 'AddContent');
SET @iPagesMemberOrder = (SELECT MAX(`Order`) + 1 FROM `sys_menu_member` WHERE `Parent` = IFNULL(@iPagesMemberParent, -1));
INSERT INTO `sys_menu_member` (`Caption`, `Name`, `Icon`, `Link`, `Script`, `Eval`, `PopupMenu`, `Order`, `Active`, `Editable`, `Deletable`, `Target`, `Position`, `Type`, `Parent`, `Bubble`, `Description`) VALUES
('_bx_pages_menu_add', 'bx_pages', 'flag', '', '', 'return BxDolService::call(''pages'', ''get_member_menu_item_add_content'');', '', IFNULL(@iPagesMemberOrder, 1), 1, 1, 1, '', 'top_extra', 'linked_item', IFNULL(@iPagesMemberParent, 0), '', '');

-- admin menu
SET @iPagesAdmOrder := (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id` = '2');
INSERT IGNORE INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `order`) VALUES
(2, 'bx_pages', '_bx_pages', '{siteUrl}modules/?r=pages/administration/', 'Pages module', 'flag', IFNULL(@iPagesAdmOrder, 0) + 1);

-- Page Builder: Business page and Band page, each with a content block and
-- a sidebar HTML block that the admin can change in Builders > Pages Builder.
SET @iPagesPCPOrder := (SELECT IFNULL(MAX(`Order`), 0) FROM `sys_page_compose_pages`);
INSERT IGNORE INTO `sys_page_compose_pages` (`Name`, `Title`, `Order`, `System`) VALUES
('bx_pages_business_view', '_bx_pages_builder_business', @iPagesPCPOrder + 1, 1),
('bx_pages_band_view', '_bx_pages_builder_band', @iPagesPCPOrder + 2, 1);
UPDATE `sys_page_compose_pages` SET `System` = 1 WHERE `Name` IN ('bx_pages_business_view', 'bx_pages_band_view');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`) SELECT 'bx_pages_business_view', '1200px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view');
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`) SELECT 'bx_pages_band_view', '1200px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view');
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`) SELECT 'bx_pages_business_view', '1200px', 'Simple HTML Block', '_HTML Block', 2, 0, 'Echo', '', 11, 26.3, 'non,memb', 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view' AND `Column` = 2);
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`) SELECT 'bx_pages_band_view', '1200px', 'Simple HTML Block', '_HTML Block', 2, 0, 'Echo', '', 11, 26.3, 'non,memb', 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view' AND `Column` = 2);

-- email template and follow subscription for timeline posts
INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) VALUES
('bx_pages_sbs', 'New post on <EntryTitle>', '<bx_include_auto:_email_header.html />\r\n\r\n<p>Hello <NickName>,</p>\r\n\r\n<p><a href="<ViewLink>"><EntryTitle></a> has a new post:</p>\r\n<p><PostText></p>\r\n<hr>\r\n<p>Cancel this subscription: <a href="<UnsubscribeLink>"><UnsubscribeLink></a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'Pages timeline post', 0),
('bx_pages_lead_notify', 'New lead for your business page', '<bx_include_auto:_email_header.html />\r\n\r\n<p>Hello <OwnerName>,</p>\r\n\r\n<p>You have a new lead from your business page <b><PageTitle></b>.</p>\r\n<p><b>Name:</b> <SenderName><br><b>Email:</b> <SenderEmail></p>\r\n<p><b>Message:</b></p>\r\n<p><Message></p>\r\n<p><a href="<PageLink>">Open your page</a></p>\r\n<p><a href="<AnalyticsLink>">Open Brand Analytics</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'Pages business page lead notification', 0);
INSERT INTO `sys_sbs_types` (`unit`, `action`, `template`, `params`) VALUES
('bx_pages', '', 'bx_pages_sbs', 'return BxDolService::call(''pages'', ''get_subscription_params'', array($arg2, $arg3));');

-- BEGIN Dolphin 8 page layout defaults
-- Saved from the XAMPP site on 2026-12-26. These updates keep the current
-- page columns, right sidebars, block order, visibility and settings as defaults.
SET SESSION sql_mode = '';

UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 2, `Order` = 0, `ColWidth` = 75, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 0, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_pages_band_view' AND `Func` = 'Content' AND `Caption` = '_bx_pages_page_block' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 3, `Order` = 0, `ColWidth` = 25, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 11, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_pages_band_view' AND `Func` = 'Echo' AND `Caption` = '_HTML Block' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 2, `Order` = 0, `ColWidth` = 75, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 0, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_pages_business_view' AND `Func` = 'Content' AND `Caption` = '_bx_pages_page_block' LIMIT 1;
UPDATE `sys_page_compose` SET `PageWidth` = '1200px', `Column` = 3, `Order` = 0, `ColWidth` = 25, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `DesignBox` = 11, `Cache` = 0, `MinWidth` = 0, `Content` = '' WHERE `Page` = 'bx_pages_business_view' AND `Func` = 'Echo' AND `Caption` = '_HTML Block' LIMIT 1;
-- END Dolphin 8 page layout defaults
