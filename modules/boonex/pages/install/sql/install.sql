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

-- email template and follow subscription for timeline posts
INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`) VALUES
('bx_pages_sbs', 'New post on <EntryTitle>', '<bx_include_auto:_email_header.html />\r\n\r\n<p>Hello <NickName>,</p>\r\n\r\n<p><a href="<ViewLink>"><EntryTitle></a> has a new post:</p>\r\n<p><PostText></p>\r\n<hr>\r\n<p>Cancel this subscription: <a href="<UnsubscribeLink>"><UnsubscribeLink></a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'Pages timeline post', 0);
INSERT INTO `sys_sbs_types` (`unit`, `action`, `template`, `params`) VALUES
('bx_pages', '', 'bx_pages_sbs', 'return BxDolService::call(''pages'', ''get_subscription_params'', array($arg2, $arg3));');
