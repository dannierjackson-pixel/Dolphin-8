-- Creator Analytics module.

CREATE TABLE IF NOT EXISTS `[db_prefix]settings` (
  `name` varchar(64) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT IGNORE INTO `[db_prefix]settings` (`name`, `value`) VALUES
('media_kit_enabled', '1');

CREATE TABLE IF NOT EXISTS `[db_prefix]daily` (
  `profile_id` int(10) unsigned NOT NULL,
  `day` date NOT NULL,
  `profile_views` int(11) unsigned NOT NULL DEFAULT 0,
  `post_views` int(11) unsigned NOT NULL DEFAULT 0,
  `friends` int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`profile_id`, `day`),
  KEY `day` (`day`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `[db_prefix]media_kits` (
  `profile_id` int(10) unsigned NOT NULL,
  `enabled` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `headline` varchar(255) NOT NULL DEFAULT '',
  `about` text NOT NULL,
  `updated` int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`profile_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

-- admin menu
SET @iCreatorAdmOrder := (SELECT MAX(`order`) FROM `sys_menu_admin` WHERE `parent_id` = '2');
INSERT IGNORE INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `order`) VALUES
(2, 'bx_creator', '_bx_creator_admin_menu', '{siteUrl}modules/?r=creator/administration/', 'Creator analytics dashboard and media kit', 'line-chart', IFNULL(@iCreatorAdmOrder, 0) + 1);

-- member menu
DELETE FROM `sys_menu_member` WHERE `Name` = 'bx_creator';
SET @iCreatorMemOrder := (SELECT MAX(`Order`) + 1 FROM `sys_menu_member` WHERE `Parent` = 0 AND `Position` = 'top_extra');
INSERT INTO `sys_menu_member` (`Caption`, `Name`, `Icon`, `Link`, `Script`, `Eval`, `PopupMenu`, `Order`, `Active`, `Editable`, `Deletable`, `Target`, `Position`, `Type`, `Parent`, `Bubble`, `Description`) VALUES
('_bx_creator_menu_dashboard', 'bx_creator', 'line-chart', 'modules/?r=creator/dashboard/', '', '', '', IFNULL(@iCreatorMemOrder, 8), '1', 1, 1, '', 'top_extra', 'link', 0, '', '');

-- profile page action button
DELETE FROM `sys_objects_actions` WHERE `Type` = 'Profile' AND `Eval` LIKE '%get_media_kit_action%';
INSERT INTO `sys_objects_actions` (`Caption`, `Icon`, `Url`, `Script`, `Eval`, `Order`, `Type`, `bDisplayInSubMenuHeader`) VALUES
('{evalResultCaption}', 'line-chart', '{evalResultUrl}', '', 'bx_import(''BxDolService''); return BxDolService::call(''creator'', ''get_media_kit_action'', array({ID}));', 11, 'Profile', 0);

-- daily snapshot cron job
DELETE FROM `sys_cron_jobs` WHERE `name` = 'bx_creator';
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `eval`) VALUES
('bx_creator', '0 1 * * *', 'BxCreatorCron', 'modules/boonex/creator/classes/BxCreatorCron.php', '');
