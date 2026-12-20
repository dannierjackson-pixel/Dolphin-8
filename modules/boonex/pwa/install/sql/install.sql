-- PWA Builder module.

CREATE TABLE IF NOT EXISTS `[db_prefix]settings` (
  `name` varchar(64) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT IGNORE INTO `[db_prefix]settings` (`name`, `value`) VALUES
('app_name', ''),
('short_name', ''),
('description', ''),
('theme_color', '#1f6feb'),
('background_color', '#ffffff'),
('display', 'standalone'),
('orientation', 'any'),
('start_url', ''),
('offline_title', 'You are offline'),
('offline_content', '<p>This page is not available right now. Check your connection and try again.</p>'),
('enabled', '0'),
('version', '0');

-- admin menu
SET @iPwaAdmOrder := (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id` = '2');
INSERT IGNORE INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `order`) VALUES
(2, 'bx_pwa', '_bx_pwa_admin_menu', '{siteUrl}modules/?r=pwa/administration/', 'PWA app builder for Dolphin 8', 'mobile', IFNULL(@iPwaAdmOrder, 0) + 1);

-- head and footer injections
DELETE FROM `sys_injections` WHERE `name` IN ('bx_pwa_head', 'bx_pwa_footer');
INSERT INTO `sys_injections` (`name`, `page_index`, `key`, `type`, `data`, `replace`, `active`) VALUES
('bx_pwa_head', 0, 'injection_head', 'php', 'return BxDolService::call(''pwa'', ''get_head'');', 0, 1),
('bx_pwa_footer', 0, 'injection_footer', 'php', 'return BxDolService::call(''pwa'', ''get_footer'');', 0, 1);
