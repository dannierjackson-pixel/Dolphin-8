-- PWA Builder module uninstall.

DELETE FROM `sys_injections` WHERE `name` IN ('bx_pwa_head', 'bx_pwa_footer');
DELETE FROM `sys_menu_admin` WHERE `name` = 'bx_pwa';
DROP TABLE IF EXISTS `[db_prefix]settings`;
