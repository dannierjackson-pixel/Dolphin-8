-- tables
DROP TABLE IF EXISTS `[db_prefix]main`;

-- top menu
DELETE FROM `sys_menu_top` WHERE `Name` IN ('PagesAll', 'PagesBands', 'PagesMine');
DELETE FROM `sys_menu_top` WHERE `Name` = 'Pages' AND `Type` = 'top';

-- member menu
DELETE FROM `sys_menu_member` WHERE `Name` = 'bx_pages';

-- admin menu
DELETE FROM `sys_menu_admin` WHERE `name` = 'bx_pages';
