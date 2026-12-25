-- Dolphin 8 Firewall and Honeypot Traps update for existing sites.
-- Run this file once in phpMyAdmin or the MySQL command line.
-- Then clear the cache. The new pages are under Admin -> Settings.
-- Fresh installs already include this update.

-- 1. Add Firewall under Admin -> Settings (after Watermark).
INSERT INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `icon_large`, `check`, `order`)
SELECT s.`id`, 'firewall', '_adm_mmi_firewall', '{siteAdminUrl}firewall.php',
       'Dolphin 8 Firewall setup, administrator IP whitelist and loader',
       'shield col-blue2', 'shield', '', 10
FROM `sys_menu_admin` s
WHERE s.`name` = 'settings'
  AND NOT EXISTS (SELECT 1 FROM `sys_menu_admin` x WHERE x.`name` = 'firewall')
LIMIT 1;

-- 2. Add Honeypot Traps under Admin -> Settings.
INSERT INTO `sys_menu_admin` (`parent_id`, `name`, `title`, `url`, `description`, `icon`, `icon_large`, `check`, `order`)
SELECT s.`id`, 'honeypot', '_adm_mmi_honeypot', '{siteAdminUrl}honeypot.php',
       'Honeypot trap log',
       'bug col-red2', 'bug', '', 11
FROM `sys_menu_admin` s
WHERE s.`name` = 'settings'
  AND NOT EXISTS (SELECT 1 FROM `sys_menu_admin` x WHERE x.`name` = 'honeypot')
LIMIT 1;

-- 3. English labels for the new Settings menu items.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_adm_mmi_firewall' AS `Key`
  UNION ALL SELECT '_adm_mmi_honeypot'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_adm_mmi_firewall' THEN 'Firewall'
    WHEN '_adm_mmi_honeypot' THEN 'Honeypot Traps'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_adm_mmi_firewall', '_adm_mmi_honeypot');
