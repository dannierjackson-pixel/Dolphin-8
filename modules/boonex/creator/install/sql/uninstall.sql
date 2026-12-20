-- Creator Analytics module uninstall.

DELETE FROM `sys_menu_admin` WHERE `name` = 'bx_creator';
DELETE FROM `sys_menu_member` WHERE `Name` = 'bx_creator';
DELETE FROM `sys_cron_jobs` WHERE `name` = 'bx_creator';
DELETE FROM `sys_objects_actions` WHERE `Type` = 'Profile' AND `Eval` LIKE '%get_media_kit_action%';

DROP TABLE IF EXISTS `[db_prefix]daily`, `[db_prefix]media_kits`, `[db_prefix]settings`;
