-- Brand Pro permissions
DELETE FROM `sys_acl_matrix` WHERE `IDAction` IN (SELECT `ID` FROM `sys_acl_actions` WHERE `Name` IN ('brand analytics', 'brand unlimited pages'));
DELETE FROM `sys_acl_actions` WHERE `Name` IN ('brand analytics', 'brand unlimited pages');

-- tables
DROP TABLE IF EXISTS `[db_prefix]main`;
DROP TABLE IF EXISTS `[db_prefix]posts`;
DROP TABLE IF EXISTS `[db_prefix]leads`;

-- follow subscriptions and email template
DELETE FROM `sys_sbs_entries` USING `sys_sbs_types`, `sys_sbs_entries` WHERE `sys_sbs_types`.`id`=`sys_sbs_entries`.`subscription_id` AND `sys_sbs_types`.`unit`='bx_pages';
DELETE FROM `sys_sbs_types` WHERE `unit`='bx_pages';
DELETE FROM `sys_email_templates` WHERE `Name` IN ('bx_pages_sbs', 'bx_pages_lead_notify');

-- top menu
DELETE FROM `sys_menu_top` WHERE `Name` IN ('PagesAll', 'PagesBands', 'PagesMine');
DELETE FROM `sys_menu_top` WHERE `Name` = 'Pages' AND `Type` = 'top';

-- member menu
DELETE FROM `sys_menu_member` WHERE `Name` = 'bx_pages';

-- admin menu
DELETE FROM `sys_menu_admin` WHERE `name` = 'bx_pages';

-- Page Builder pages and blocks
DELETE FROM `sys_page_compose` WHERE `Page` IN ('bx_pages_business_view', 'bx_pages_band_view');
DELETE FROM `sys_page_compose_pages` WHERE `Name` IN ('bx_pages_business_view', 'bx_pages_band_view');
