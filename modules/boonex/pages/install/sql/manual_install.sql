-- Pages module: manual install for a live site.
-- Use this file when the module is not installed from Admin > Modules.
-- Run it one time, with the database of the site. Example:
--   mysql -u USER -p -D DATABASE < manual_install.sql
-- Keep this file in the module folder. Do not put a new .sql file in install/sql/:
-- the site installer uses the first .sql file of that folder for the site schema.
-- After the run, delete the menu cache files in the cache folder:
--   cache/db_sys_menu_top*   cache/db_sys_menu_member*   cache/db_sys_menu_admin*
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
  `Uri` varchar(255) NOT NULL default '',
  `Date` int(11) NOT NULL default '0',
  `Views` int(11) NOT NULL default '0',
  PRIMARY KEY (`ID`),
  UNIQUE KEY `Uri` (`Uri`),
  KEY `Owner` (`Owner`),
  KEY `Kind` (`Kind`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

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
('_bx_pages_logo', 'Logo'),
('_bx_pages_logo_err', 'The logo must be a JPG, PNG or GIF picture up to 3 MB.'),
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
