-- Pages module update: profile picture and cover photo for business pages and band pages.
-- Run this file one time on a site that already has the Pages module.
-- The pictures go to media/images/pages/ as page_<id>_avatar.jpg and page_<id>_cover.jpg.
--
-- Note: when a column is already there, MySQL says "Duplicate column name".
-- That error is safe to ignore. The language part can be run again without harm.

ALTER TABLE `bx_pages_main` ADD COLUMN `Avatar` varchar(255) NOT NULL default '' AFTER `Logo`;
ALTER TABLE `bx_pages_main` ADD COLUMN `Cover` varchar(255) NOT NULL default '' AFTER `Avatar`;

-- language keys for the two new form fields and the page block
INSERT IGNORE INTO `sys_localization_categories` (`Name`) VALUES ('Dolphin 8 Pages');
SET @iPagesLangCat := (SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1);

CREATE TEMPORARY TABLE `bx_pages_media_lang` (`k` varchar(255) NOT NULL, `v` mediumtext NOT NULL, PRIMARY KEY (`k`));
INSERT INTO `bx_pages_media_lang` (`k`, `v`) VALUES
('_bx_pages_avatar', 'Profile picture'),
('_bx_pages_avatar_err', 'The profile picture must be a JPG, PNG or GIF picture up to 3 MB.'),
('_bx_pages_cover', 'Cover photo'),
('_bx_pages_cover_err', 'The cover photo must be a JPG, PNG or GIF picture up to 3 MB.'),
('_bx_pages_page_block', 'Page');

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT @iPagesLangCat, `k` FROM `bx_pages_media_lang`;

INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`, t.`v`
FROM `sys_localization_keys` k
INNER JOIN `bx_pages_media_lang` t ON t.`k` = k.`Key`
INNER JOIN `sys_localization_languages` l ON l.`Name` = 'en'
LEFT JOIN `sys_localization_strings` s ON s.`IDKey` = k.`ID` AND s.`IDLanguage` = l.`ID`
WHERE s.`IDKey` IS NULL;

DROP TEMPORARY TABLE `bx_pages_media_lang`;
