-- Pages module: manual install for a live site.
-- Use this file when the module is not installed from Admin > Modules.
-- Run it one time, with the database of the site. Example:
--   mysql -u USER -p -D DATABASE < manual_install.sql
-- Keep this file in the module folder. Do not put a new .sql file in install/sql/:
-- the site installer uses the first .sql file of that folder for the site schema.
-- After the run, delete the menu cache files in the cache folder:
--   cache/db_sys_menu_top*   cache/db_sys_menu_member*   cache/db_sys_menu_admin*
-- Also compile the language again, so the new text keys load:
--   Admin > Tools > Languages > Compile, or delete langs/lang-en.php.
-- A fresh install does not need this file. Use Admin > Modules > Pages > Install there.

-- tables
CREATE TABLE IF NOT EXISTS `bx_pages_main` (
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

-- timeline posts
CREATE TABLE IF NOT EXISTS `bx_pages_posts` (
  `ID` int(10) unsigned NOT NULL auto_increment,
  `PageID` int(10) unsigned NOT NULL default '0',
  `Author` int(10) unsigned NOT NULL default '0',
  `Content` text NOT NULL,
  `Date` int(11) NOT NULL default '0',
  PRIMARY KEY (`ID`),
  KEY `PageID` (`PageID`,`Date`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

-- An older site has the table without the two picture columns. Add them.
-- The table is changed only if the column is not there. The file can run
-- again without an error and without a stop in the middle.
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_pages_main'
            AND COLUMN_NAME = 'Avatar') > 0,
    'DO 0',
    'ALTER TABLE `bx_pages_main` ADD COLUMN `Avatar` varchar(255) NOT NULL default '''' AFTER `Logo`'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_pages_main'
            AND COLUMN_NAME = 'Cover') > 0,
    'DO 0',
    'ALTER TABLE `bx_pages_main` ADD COLUMN `Cover` varchar(255) NOT NULL default '''' AFTER `Avatar`'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Page Builder: business page and band page, each one with a left column for
-- the page text and a right sidebar with an empty HTML block for links and
-- advertisements. It is safe to run this file again: it never adds the same
-- block two times.
SET @iPagesPCPOrder := (SELECT IFNULL(MAX(`Order`), 0) FROM `sys_page_compose_pages`);
INSERT IGNORE INTO `sys_page_compose_pages` (`Name`, `Title`, `Order`, `System`) VALUES
('bx_pages_business_view', '_bx_pages_builder_business', @iPagesPCPOrder + 1, 1),
('bx_pages_band_view', '_bx_pages_builder_band', @iPagesPCPOrder + 2, 1);
UPDATE `sys_page_compose_pages` SET `System` = 1 WHERE `Name` IN ('bx_pages_business_view', 'bx_pages_band_view');

-- Left column: the page header, the pictures and the text.
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_business_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_band_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view');

-- Right sidebar: an empty HTML block. Put links and advertisements here.
-- The block shows the title "HTML Block" until the admin changes it.
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_business_view', '1140px', 'Simple HTML Block', '_HTML Block', 2, 0, 'Echo', '', 11, 26.3, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view' AND `Column` = 2);

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_band_view', '1140px', 'Simple HTML Block', '_HTML Block', 2, 0, 'Echo', '', 11, 26.3, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view' AND `Column` = 2);

-- An older run made the left column full width. Change it only if nobody
-- changed the page in the Page Builder yet.
UPDATE `sys_page_compose` SET `ColWidth` = 73.7 WHERE `Page` = 'bx_pages_business_view' AND `Column` = 1 AND `ColWidth` = 100;
UPDATE `sys_page_compose` SET `ColWidth` = 73.7 WHERE `Page` = 'bx_pages_band_view' AND `Column` = 1 AND `ColWidth` = 100;

-- module row
INSERT IGNORE INTO `sys_modules` (`title`, `vendor`, `version`, `update_url`, `path`, `uri`, `class_prefix`, `db_prefix`, `dependencies`, `date`) VALUES
('Pages', 'Dolphin 8', '1.0.0', '', 'boonex/pages/', 'pages', 'BxPages', 'bx_pages_', '', UNIX_TIMESTAMP());

-- top menu: Pages, and Bands under Pages
DELETE FROM `sys_menu_top` WHERE `Name` IN ('Pages', 'PagesAll', 'PagesBands', 'PagesMine');
SET @iPagesMenuOrder := (SELECT `Order` + 1 FROM `sys_menu_top` WHERE `Parent` = 0 ORDER BY `Order` DESC LIMIT 1);
INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `Icon`, `BQuickLink`, `Statistics`) VALUES
(0, 'Pages', '_bx_pages_menu_root', 'modules/?r=pages/', IFNULL(@iPagesMenuOrder, 1), 'non,memb', '', '', '', 1, 1, 1, 'top', 'link', 'flag', 1, '');
SET @iPagesMenuRoot := LAST_INSERT_ID();
INSERT INTO `sys_menu_top` (`Parent`, `Name`, `Caption`, `Link`, `Order`, `Visible`, `Target`, `Onclick`, `Check`, `Editable`, `Deletable`, `Active`, `Type`, `Picture`, `Icon`, `BQuickLink`, `Statistics`) VALUES
(@iPagesMenuRoot, 'PagesAll', '_bx_pages_menu_all', 'modules/?r=pages/', 0, 'non,memb', '', '', '', 1, 1, 1, 'custom', '', '', 0, ''),
(@iPagesMenuRoot, 'PagesBands', '_bx_pages_menu_bands', 'modules/?r=pages/browse/band', 1, 'non,memb', '', '', '', 1, 1, 1, 'custom', '', '', 0, ''),
(@iPagesMenuRoot, 'PagesMine', '_bx_pages_menu_mine', 'modules/?r=pages/my', 2, 'memb', '', '', '', 1, 1, 1, 'custom', '', '', 0, '');

-- member menu: Add Content > Add Page
DELETE FROM `sys_menu_member` WHERE `Name` = 'bx_pages';
SET @iPagesMemberParent = (SELECT `ID` FROM `sys_menu_member` WHERE `Name` = 'AddContent');
SET @iPagesMemberOrder = (SELECT MAX(`Order`) + 1 FROM `sys_menu_member` WHERE `Parent` = IFNULL(@iPagesMemberParent, -1));
INSERT INTO `sys_menu_member` (`Caption`, `Name`, `Icon`, `Link`, `Script`, `Eval`, `PopupMenu`, `Order`, `Active`, `Editable`, `Deletable`, `Target`, `Position`, `Type`, `Parent`, `Bubble`, `Description`) VALUES
('_bx_pages_menu_add', 'bx_pages', 'flag', '', '', 'return BxDolService::call(''pages'', ''get_member_menu_item_add_content'');', '', IFNULL(@iPagesMemberOrder, 1), 1, 1, 1, '', 'top_extra', 'linked_item', IFNULL(@iPagesMemberParent, 0), '', '');

-- admin menu
DELETE FROM `sys_menu_admin` WHERE `name` = 'bx_pages';
SET @iPagesAdmOrder := (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id` = '2');
INSERT INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `order`) VALUES
(2, 'bx_pages', '_bx_pages', '{siteUrl}modules/?r=pages/administration/', 'Pages module', 'flag', IFNULL(@iPagesAdmOrder, 0) + 1);

-- follow subscription and email for timeline posts
INSERT INTO `sys_sbs_types` (`unit`, `action`, `template`, `params`)
SELECT 'bx_pages', '', 'bx_pages_sbs', 'return BxDolService::call(''pages'', ''get_subscription_params'', array($arg2, $arg3));'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_sbs_types` WHERE `unit` = 'bx_pages' AND `action` = '');

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT 'bx_pages_sbs', 'New post on <EntryTitle>', '<bx_include_auto:_email_header.html />\r\n\r\n<p>Hello <NickName>,</p>\r\n\r\n<p><a href="<ViewLink>"><EntryTitle></a> has a new post:</p>\r\n<p><PostText></p>\r\n<hr>\r\n<p>Cancel this subscription: <a href="<UnsubscribeLink>"><UnsubscribeLink></a></p>\r\n\r\n<bx_include_auto:_email_footer.html />', 'Pages timeline post', 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_pages_sbs');

-- Timeline feed: show page posts in the home page timeline to followers.
-- Clear the site cache after the run, so the new alert is loaded.
INSERT INTO `bx_wall_handlers` (`alert_unit`, `alert_action`, `module_uri`, `module_class`, `module_method`, `groupable`, `group_by`, `timeline`, `outline`)
SELECT 'bx_pages', 'post', 'pages', 'Module', 'get_wall_post', 0, '', 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `bx_wall_handlers` WHERE `alert_unit` = 'bx_pages' AND `alert_action` = 'post' AND `module_uri` = 'pages' AND `module_class` = 'Module' AND `module_method` = 'get_wall_post');

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'bx_pages', 'post', h.`id`
FROM `sys_alerts_handlers` AS h
WHERE h.`name` = 'bx_wall'
  AND NOT EXISTS (SELECT 1 FROM `sys_alerts` AS a WHERE a.`unit` = 'bx_pages' AND a.`action` = 'post' AND a.`handler_id` = h.`id`);

-- language keys and strings
INSERT IGNORE INTO `sys_localization_categories` (`Name`) VALUES ('Dolphin 8 Pages');
SET @iPagesLangCat := (SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1);

CREATE TEMPORARY TABLE `bx_pages_lang` (`k` varchar(255) NOT NULL, `v` mediumtext NOT NULL, PRIMARY KEY (`k`));
INSERT INTO `bx_pages_lang` (`k`, `v`) VALUES
('_sys_module_pages', 'Pages'),
('_bx_pages', 'Pages'),
('_bx_pages_menu_root', 'Pages'),
('_bx_pages_menu_all', 'All Pages'),
('_bx_pages_menu_bands', 'Bands'),
('_bx_pages_menu_mine', 'My Pages'),
('_bx_pages_menu_add', 'Add Page'),
('_bx_pages_my', 'My Pages'),
('_bx_pages_all_business', 'Business Pages'),
('_bx_pages_all_bands', 'Bands'),
('_bx_pages_empty', 'There are no pages yet.'),
('_bx_pages_empty_my', 'You have no pages yet.'),
('_bx_pages_add', 'Create a Page'),
('_bx_pages_edit', 'Edit Page'),
('_bx_pages_delete', 'Delete'),
('_bx_pages_delete_confirm', 'Do you want to delete this page?'),
('_bx_pages_save', 'Save'),
('_bx_pages_saved', 'The page is saved.'),
('_bx_pages_not_saved', 'The page was not saved.'),
('_bx_pages_title', 'Page name'),
('_bx_pages_title_err', 'The page name should be from 3 to {0} symbols in length'),
('_bx_pages_kind', 'Page type'),
('_bx_pages_kind_business', 'Business page'),
('_bx_pages_kind_band', 'Band page'),
('_bx_pages_category', 'Category'),
('_bx_pages_category_err', 'The category should be up to {0} symbols in length'),
('_bx_pages_description', 'About the page'),
('_bx_pages_description_err', 'The text should be up to {0} symbols in length'),
('_bx_pages_about_card', 'About The Page'),
('_bx_pages_description_empty', 'No text yet. Edit the page to add text.'),
('_bx_pages_timeline_title', 'Timeline'),
('_bx_pages_timeline_write', 'Write a post'),
('_bx_pages_timeline_post', 'Post'),
('_bx_pages_timeline_empty', 'There are no posts yet.'),
('_bx_pages_follow', 'Follow'),
('_bx_pages_unfollow', 'Unfollow'),
('_bx_pages_followers', 'Followers: {0}'),
('_bx_pages_follow_subscription', 'Posts from {0}'),
('_sbs_txt_title_bx_pages', 'Pages'),
('_bx_pages_logo', 'Logo'),
('_bx_pages_logo_err', 'The logo must be a JPG, PNG or GIF picture up to 3 MB.'),
('_bx_pages_avatar', 'Profile picture'),
('_bx_pages_avatar_err', 'The profile picture must be a JPG, PNG or GIF picture up to 3 MB.'),
('_bx_pages_cover', 'Cover photo'),
('_bx_pages_cover_err', 'The cover photo must be a JPG, PNG or GIF picture up to 3 MB.'),
('_bx_pages_page_block', 'Page'),
('_bx_pages_builder_business', 'Business Page'),
('_bx_pages_builder_band', 'Band Page'),
('_bx_pages_owner', 'Owner'),
('_bx_pages_date', 'Added'),
('_bx_pages_views', 'Views'),
('_bx_pages_not_found', 'The page was not found.'),
('_bx_pages_login', 'Please log in to work with pages.'),
('_bx_pages_no_rights', 'You can not change this page.'),
('_bx_pages_one_business', 'You already have a business page. A member can have one business page.'),
('_adm_page_cpt_pages', 'Pages'),
('_adm_box_cpt_pages', 'Pages');

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT @iPagesLangCat, `k` FROM `bx_pages_lang`;

INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`, t.`v`
FROM `sys_localization_keys` k
INNER JOIN `bx_pages_lang` t ON t.`k` = k.`Key`
INNER JOIN `sys_localization_languages` l ON l.`Name` = 'en'
LEFT JOIN `sys_localization_strings` s ON s.`IDKey` = k.`ID` AND s.`IDLanguage` = l.`ID`
WHERE s.`IDKey` IS NULL;

DROP TEMPORARY TABLE `bx_pages_lang`;
