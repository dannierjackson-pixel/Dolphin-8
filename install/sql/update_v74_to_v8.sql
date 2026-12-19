-- Dolphin 8 database upgrade for an existing Dolphin 7.4.2 install.
--
-- Run it once with the mysql client:
--   mysql -u USER -p DATABASE_NAME < install/sql/update_v74_to_v8.sql
--
-- Fresh installs do not need this file. install/sql/v74.sql already has all
-- these changes. This file is safe to run more than once: steps that are
-- already done are skipped.
--
-- After the upgrade, delete the files in cache/ and open one admin page.

-- ---------------------------------------------------------------------------
-- 1. Blog live stream: new column and new setting.
-- ---------------------------------------------------------------------------

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_blogs_posts') = 0,
    'DO 0',
    IF(
        (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_blogs_posts'
                AND COLUMN_NAME = 'LiveStream') > 0,
        'DO 0',
        CONCAT('ALTER TABLE `bx_blogs_posts` ADD COLUMN `LiveStream` varchar(255) NOT NULL default ',
            QUOTE(''), ' AFTER `PostText`')
    )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'bx_blogs_stream_hosts', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Blogs' LIMIT 1),
    'Blog live stream: allowed hosts, comma separated (empty = any host)',
    'text', '', '', 12
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'bx_blogs_stream_hosts');

-- ---------------------------------------------------------------------------
-- 2. Page blocks: PC / phone visibility.
-- ---------------------------------------------------------------------------

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys_page_compose'
            AND COLUMN_NAME = 'VisibleDevices') > 0,
    'DO 0',
    'ALTER TABLE `sys_page_compose` ADD COLUMN `VisibleDevices` set(''pc'',''phone'') NOT NULL default ''pc,phone'' AFTER `Visible`'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 3. Theme fields on the admin Templates > Settings page.
-- ---------------------------------------------------------------------------

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'theme_css_template', 'sky',
    0,
    'Theme that the theme fields and the page background belong to (folder name without tmpl_). Set it with the Theme list on Templates > Settings, not by hand',
    'text', '', '', 85
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_css_template');

-- Category 0 keeps this setting off the settings list. The Theme list on the
-- page is the only control, so a typed value cannot turn the fields off.
UPDATE `sys_options` SET `kateg` = 0 WHERE `Name` = 'theme_css_template';

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'theme_header_bar_image', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
    'Header bar image (path or address). The image repeats across the bar. Leave empty for no image',
    'text', '', '', 90
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_header_bar_image');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'theme_header_bar_color', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
    'Header bar colour (for example #ffffff). Leave empty to keep the template colour',
    'text', '', '', 100
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_header_bar_color');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'theme_body_color', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
    'Page background colour (for example #f0f0f0). Leave empty to keep the template colour',
    'text', '', '', 110
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_body_color');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'theme_link_color', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
    'Link colour (for example #0066cc). Leave empty to keep the template colour',
    'text', '', '', 120
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_link_color');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'theme_body_background_image', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
    'Page background picture (path or address). Leave empty for no picture',
    'text', '', '', 130
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_body_background_image');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`, `AvailableValues`)
SELECT
    'theme_body_background_mode', 'tile',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
    'How the page background picture fits',
    'select', '', '', 140, 'tile,full,center'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'theme_body_background_mode');

-- ---------------------------------------------------------------------------
-- 4. Safe iframe: Rumble, Bitchute, Banned Video, TikTok and Facebook
-- were added to the default list. Only the old default value is replaced.
-- A value the admin wrote stays.
-- ---------------------------------------------------------------------------

UPDATE `sys_options`
SET `VALUE` = '%^(https?:)?//(www\\.youtube(?:-nocookie)?\\.com/embed/|player\\.vimeo\\.com/video/|(?:www\\.)?rumble\\.com/embed/|www\\.bitchute\\.com/embed/|banned\\.video/embed/|www\\.tiktok\\.com/player/v1/|www\\.facebook\\.com/plugins/video\\.php\\?)%'
WHERE `Name` = 'sys_safe_iframe_regexp'
    AND `VALUE` NOT LIKE '%tiktok%';

-- ---------------------------------------------------------------------------
-- 5. Uploaders: the record button was added to the list.
-- Only rows that still have the old 7.4.2 list are changed.
-- ---------------------------------------------------------------------------

UPDATE `sys_options`
SET `VALUE` = 'html5,record,embed', `AvailableValues` = 'html5,record,embed'
WHERE `Name` IN ('bx_videos_uploader_switcher', 'bx_photos_uploader_switcher')
    AND `AvailableValues` NOT LIKE '%record%';

UPDATE `sys_options`
SET `VALUE` = 'html5,record', `AvailableValues` = 'html5,record'
WHERE `Name` = 'bx_sounds_uploader_switcher'
    AND `AvailableValues` NOT LIKE '%record%';

UPDATE `sys_options`
SET `AvailableValues` = 'html5,record'
WHERE `Name` = 'bx_files_uploader_switcher'
    AND `AvailableValues` NOT LIKE '%record%';

-- The old Flash uploader was removed in Dolphin 8. Its name comes out of the
-- lists, so an admin can not pick an uploader that is not there any more.
UPDATE `sys_options`
SET `AvailableValues` = 'html5,record,embed'
WHERE `Name` IN ('bx_videos_uploader_switcher', 'bx_photos_uploader_switcher');

UPDATE `sys_options`
SET `AvailableValues` = 'html5,record'
WHERE `Name` IN ('bx_sounds_uploader_switcher', 'bx_files_uploader_switcher');

UPDATE `sys_options`
SET `VALUE` = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', `VALUE`, ','), ',regular,', ','))
WHERE `Name` LIKE '%\_uploader\_switcher' AND `VALUE` LIKE '%regular%';

-- WebM and M4A sounds came with the browser recorder.
UPDATE `sys_options`
SET `VALUE` = 'mp3 wav ogg webm m4a'
WHERE `Name` = 'bx_sounds_allowed_exts'
    AND `VALUE` = 'mp3 wav';

-- ---------------------------------------------------------------------------
-- 6. Moderation: banned words and extra spam services.
-- ---------------------------------------------------------------------------

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'sys_banned_words', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Moderation' LIMIT 1),
    'Banned words: one word or phrase per line. These words change to asterisks in profiles and comments',
    'text', '', '', 70
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'sys_banned_words');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'sys_ipbl_spamhaus_enable', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'IP Block List' LIMIT 1),
    'Check new members against the Spamhaus IP block list (zen.spamhaus.org)',
    'checkbox', '', '', 40
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'sys_ipbl_spamhaus_enable');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'sys_ipbl_cleantalk_enable', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'IP Block List' LIMIT 1),
    'Check new members against the CleanTalk IP block list',
    'checkbox', '', '', 50
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'sys_ipbl_cleantalk_enable');

INSERT INTO `sys_options`
    (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
SELECT
    'sys_ipbl_cleantalk_key', '',
    (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'IP Block List' LIMIT 1),
    'CleanTalk API key (needed for the CleanTalk IP check)',
    'digit', '', '', 60
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'sys_ipbl_cleantalk_key');

-- ---------------------------------------------------------------------------
-- 7. New version number.
-- ---------------------------------------------------------------------------

UPDATE `sys_options`
SET `VALUE` = '8.0.0'
WHERE `Name` = 'sys_tmp_version';

-- ---------------------------------------------------------------------------
-- 8. Remove the old Flash integration injection.
-- ---------------------------------------------------------------------------

DELETE FROM `sys_injections` WHERE `name` = 'flash_integration';
DELETE FROM `sys_injections_admin` WHERE `name` = 'flash_integration';

-- ---------------------------------------------------------------------------
-- 9. Page Builder sample: AddToSite Share block.
-- ---------------------------------------------------------------------------

INSERT INTO `sys_page_compose`
    (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT
    '', '1140px', 'AddToSite share buttons', '_Share', 0, 0, 'Sample', 'Share', 11, 0, 'non,memb', 0, 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Func` = 'Sample' AND `Content` = 'Share');
