-- Brand Pro renewal reminders.
-- Adds the reminder tracking table, the reminder email template, and the
-- renewal button label for the profile membership status block.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing rows, template, keys, and strings are kept.

SET SESSION sql_mode = '';

CREATE TABLE IF NOT EXISTS `bx_mbp_brand_pro_reminders` (
  `IDMember` int(10) unsigned NOT NULL,
  `IDLevel` smallint(5) unsigned NOT NULL,
  `DateExpires` datetime NOT NULL,
  `ReminderDays` smallint(5) unsigned NOT NULL,
  `DateSent` datetime NOT NULL,
  PRIMARY KEY (`IDMember`, `IDLevel`, `DateExpires`, `ReminderDays`),
  KEY `DateSent` (`DateSent`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  't_BrandProExpire',
  'Your Brand Pro membership expires soon',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p><b>Hello <RealName></b>,</p>\r\n\r\n<p>Your <SiteName> Brand Pro membership will expire <ExpireText>.</p>\r\n\r\n<p><a href="<RenewUrl>">Renew Brand Pro</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'Brand Pro renewal reminder',
  0
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `sys_email_templates` WHERE `Name` = 't_BrandProExpire' AND `LangID` = 0
);

INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Membership' LIMIT 1), 0), '_membership_btn_renew_brand_pro'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_localization_keys` WHERE `Key` = '_membership_btn_renew_brand_pro');

INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE WHEN l.`Name` = 'ru' THEN 'Продлить Brand Pro' ELSE 'Renew Brand Pro' END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l
WHERE k.`Key` = '_membership_btn_renew_brand_pro'
  AND NOT EXISTS (
    SELECT 1 FROM `sys_localization_strings` s
    WHERE s.`IDKey` = k.`ID` AND s.`IDLanguage` = l.`ID`
  );
