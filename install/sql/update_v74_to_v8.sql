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
    '', '1200px', 'AddToSite share buttons', '_Share', 0, 0, 'Sample', 'Share', 11, 0, 'non,memb', 0, 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Func` = 'Sample' AND `Content` = 'Share');

-- ---------------------------------------------------------------------------
-- 10. Default page width: 1200px, with a right sidebar on the homepage.
-- ---------------------------------------------------------------------------

-- Change only the old default widths. A width the admin set stays.
UPDATE `sys_options`
SET `VALUE` = '1200px'
WHERE `Name` = 'main_div_width' AND `VALUE` = '1140px';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px'
WHERE `PageWidth` IN ('1140px', '960px', '998px');

-- New homepage layout:
--   Column 1 (100%) - full width, the Sponsored Ad block from FM Ad Server
--   Column 2 (75%)  - content
--   Column 3 (25%)  - right sidebar
-- Move the old two columns only when the homepage still has the old default
-- layout. A homepage the admin already changed stays as it is.
SET @bOldHomeLayout := (
    (SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'index' AND `Column` = 3) = 0
    AND (SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'index' AND `Column` = 1 AND `ColWidth` = 100) = 0
    AND (SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'index' AND `Column` = 1 AND `Caption` = '_BoonEx News') > 0
    AND (SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'index' AND `Column` = 2 AND `Caption` IN ('_Members', '_Site Stats', '_Subscribe_block_caption')) > 0
);

SET @sql = IF(@bOldHomeLayout,
    'UPDATE `sys_page_compose` SET `Column` = 3, `ColWidth` = 25 WHERE `Page` = ''index'' AND `Column` = 2',
    'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(@bOldHomeLayout,
    'UPDATE `sys_page_compose` SET `Column` = 2, `ColWidth` = 75 WHERE `Page` = ''index'' AND `Column` = 1',
    'DO 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------------
-- 11. Country to State: US states, no country fields.
-- ---------------------------------------------------------------------------

SET @old_state_sql_mode := @@SESSION.sql_mode;
SET SESSION sql_mode = '';

-- Rename the language locale column.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'sys_localization_languages' AND LOWER(COLUMN_NAME) = 'languagecountry') > 0, 'ALTER TABLE `sys_localization_languages` CHANGE `LanguageCountry` `LanguageLocale` varchar(8) NOT NULL', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
UPDATE IGNORE `sys_localization_keys` SET `Key` = '_adm_txt_langs_locale_code' WHERE `Key` = '_adm_txt_langs_country_code';
DELETE FROM `sys_localization_keys` WHERE `Key` = '_adm_txt_langs_country_code';
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'sys_dnsbl_rules') > 0, 'DELETE FROM `sys_dnsbl_rules` WHERE `zonedomain` LIKE ''%.countries.nerd.dk.''', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Rename Profile and module columns only when the old column is still there.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'profiles' AND LOWER(COLUMN_NAME) = 'country') > 0, 'ALTER TABLE `Profiles` CHANGE `Country` `State` varchar(255) NOT NULL default ''''' , 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'profiles' AND LOWER(INDEX_NAME) = 'country') > 0, 'ALTER TABLE `Profiles` DROP INDEX `Country`, ADD INDEX `State` (`State`)', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_ads_main' AND LOWER(COLUMN_NAME) = 'country') > 0, 'ALTER TABLE `bx_ads_main` CHANGE `Country` `State` varchar(2) default NULL', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_groups_main' AND LOWER(COLUMN_NAME) = 'country') > 0, 'ALTER TABLE `bx_groups_main` CHANGE `country` `state` varchar(2) NOT NULL', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
UPDATE `Profiles` SET `State` = '' WHERE `State` NOT IN ('AL','AK','AZ','AR','CA','CO','CT','DE','FL','GA','HI','ID','IL','IN','IA','KS','KY','LA','ME','MD','MA','MI','MN','MS','MO','MT','NE','NV','NH','NJ','NM','NY','NC','ND','OH','OK','OR','PA','RI','SC','SD','TN','TX','UT','VT','VA','WA','WV','WI','WY');
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_ads_main') > 0, 'UPDATE `bx_ads_main` SET `State` = NULL WHERE `State` IS NOT NULL AND `State` NOT IN (''AL'',''AK'',''AZ'',''AR'',''CA'',''CO'',''CT'',''DE'',''FL'',''GA'',''HI'',''ID'',''IL'',''IN'',''IA'',''KS'',''KY'',''LA'',''ME'',''MD'',''MA'',''MI'',''MN'',''MS'',''MO'',''MT'',''NE'',''NV'',''NH'',''NJ'',''NM'',''NY'',''NC'',''ND'',''OH'',''OK'',''OR'',''PA'',''RI'',''SC'',''SD'',''TN'',''TX'',''UT'',''VT'',''VA'',''WA'',''WV'',''WI'',''WY'')', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_groups_main') > 0, 'UPDATE `bx_groups_main` SET `state` = '''' WHERE `state` NOT IN (''AL'',''AK'',''AZ'',''AR'',''CA'',''CO'',''CT'',''DE'',''FL'',''GA'',''HI'',''ID'',''IL'',''IN'',''IA'',''KS'',''KY'',''LA'',''ME'',''MD'',''MA'',''MI'',''MN'',''MS'',''MO'',''MT'',''NE'',''NV'',''NH'',''NJ'',''NM'',''NY'',''NC'',''ND'',''OH'',''OK'',''OR'',''PA'',''RI'',''SC'',''SD'',''TN'',''TX'',''UT'',''VT'',''VA'',''WA'',''WV'',''WI'',''WY'')', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_wmap_parts') > 0, 'UPDATE `bx_wmap_parts` SET `join_field_state` = ''State'' WHERE `join_table` = ''Profiles''', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_wmap_parts') > 0, 'UPDATE `bx_wmap_parts` SET `join_field_state` = ''State'' WHERE `join_table` = ''bx_ads_main''', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_wmap_parts') > 0, 'UPDATE `bx_wmap_parts` SET `join_field_state` = ''state'' WHERE `join_table` = ''bx_groups_main''', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_wmap_parts' AND LOWER(COLUMN_NAME) = 'join_field_country') > 0, 'ALTER TABLE `bx_wmap_parts` DROP COLUMN `join_field_country`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'bx_wmap_locations' AND LOWER(COLUMN_NAME) = 'country') > 0, 'ALTER TABLE `bx_wmap_locations` CHANGE `country` `state` varchar(2) NOT NULL', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
UPDATE `sys_profile_fields` SET `Name` = 'State', `Values` = '#!State' WHERE `Name` = 'Country';
DELETE FROM `sys_pre_values` WHERE `Key` IN ('Country', 'State');
INSERT INTO `sys_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `LKey3`, `Extra`, `Extra2`, `Extra3`) VALUES
('State', 'AL', 1, '__Alabama', '', '', '', '', ''),
('State', 'AK', 2, '__Alaska', '', '', '', '', ''),
('State', 'AZ', 3, '__Arizona', '', '', '', '', ''),
('State', 'AR', 4, '__Arkansas', '', '', '', '', ''),
('State', 'CA', 5, '__California', '', '', '', '', ''),
('State', 'CO', 6, '__Colorado', '', '', '', '', ''),
('State', 'CT', 7, '__Connecticut', '', '', '', '', ''),
('State', 'DE', 8, '__Delaware', '', '', '', '', ''),
('State', 'FL', 9, '__Florida', '', '', '', '', ''),
('State', 'GA', 10, '__Georgia', '', '', '', '', ''),
('State', 'HI', 11, '__Hawaii', '', '', '', '', ''),
('State', 'ID', 12, '__Idaho', '', '', '', '', ''),
('State', 'IL', 13, '__Illinois', '', '', '', '', ''),
('State', 'IN', 14, '__Indiana', '', '', '', '', ''),
('State', 'IA', 15, '__Iowa', '', '', '', '', ''),
('State', 'KS', 16, '__Kansas', '', '', '', '', ''),
('State', 'KY', 17, '__Kentucky', '', '', '', '', ''),
('State', 'LA', 18, '__Louisiana', '', '', '', '', ''),
('State', 'ME', 19, '__Maine', '', '', '', '', ''),
('State', 'MD', 20, '__Maryland', '', '', '', '', ''),
('State', 'MA', 21, '__Massachusetts', '', '', '', '', ''),
('State', 'MI', 22, '__Michigan', '', '', '', '', ''),
('State', 'MN', 23, '__Minnesota', '', '', '', '', ''),
('State', 'MS', 24, '__Mississippi', '', '', '', '', ''),
('State', 'MO', 25, '__Missouri', '', '', '', '', ''),
('State', 'MT', 26, '__Montana', '', '', '', '', ''),
('State', 'NE', 27, '__Nebraska', '', '', '', '', ''),
('State', 'NV', 28, '__Nevada', '', '', '', '', ''),
('State', 'NH', 29, '__New_Hampshire', '', '', '', '', ''),
('State', 'NJ', 30, '__New_Jersey', '', '', '', '', ''),
('State', 'NM', 31, '__New_Mexico', '', '', '', '', ''),
('State', 'NY', 32, '__New_York', '', '', '', '', ''),
('State', 'NC', 33, '__North_Carolina', '', '', '', '', ''),
('State', 'ND', 34, '__North_Dakota', '', '', '', '', ''),
('State', 'OH', 35, '__Ohio', '', '', '', '', ''),
('State', 'OK', 36, '__Oklahoma', '', '', '', '', ''),
('State', 'OR', 37, '__Oregon', '', '', '', '', ''),
('State', 'PA', 38, '__Pennsylvania', '', '', '', '', ''),
('State', 'RI', 39, '__Rhode_Island', '', '', '', '', ''),
('State', 'SC', 40, '__South_Carolina', '', '', '', '', ''),
('State', 'SD', 41, '__South_Dakota', '', '', '', '', ''),
('State', 'TN', 42, '__Tennessee', '', '', '', '', ''),
('State', 'TX', 43, '__Texas', '', '', '', '', ''),
('State', 'UT', 44, '__Utah', '', '', '', '', ''),
('State', 'VT', 45, '__Vermont', '', '', '', '', ''),
('State', 'VA', 46, '__Virginia', '', '', '', '', ''),
('State', 'WA', 47, '__Washington', '', '', '', '', ''),
('State', 'WV', 48, '__West_Virginia', '', '', '', '', ''),
('State', 'WI', 49, '__Wisconsin', '', '', '', '', ''),
('State', 'WY', 50, '__Wyoming', '', '', '', '', '');
UPDATE `sys_options` SET `Name` = 'default_state', `VALUE` = '', `desc` = 'Default state', `Type` = 'text' WHERE `Name` = 'default_country';
INSERT INTO `sys_options` (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`) SELECT 'default_state', '', (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'General' LIMIT 1), 'Default state', 'text', '', '', 120 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `Name` = 'default_state');
UPDATE `sys_menu_top` SET `Link` = REPLACE(`Link`, 'FilterCountry=', 'FilterState=') WHERE `Link` LIKE '%FilterCountry%';
DROP TABLE IF EXISTS `sys_countries`;
DELETE s FROM `sys_localization_strings` s INNER JOIN `sys_localization_keys` k ON k.`ID` = s.`IDKey` WHERE k.`Key` IN ('__Afghanistan','__Aland_Islands','__Albania','__Algeria','__American Samoa','__Andorra','__Angola','__Anguilla','__Antarctica','__Antigua and Barbuda','__Argentina','__Armenia','__Aruba','__Australia','__Austria','__Azerbaijan','__Bahrain','__Bangladesh','__Barbados','__Belarus','__Belgium','__Belize','__Benin','__Bermuda','__Bhutan','__Bolivia','__Bosnia and Herzegovina','__Botswana','__Bouvet Island','__Brazil','__British Indian Ocean Territory','__British Virgin Islands','__Brunei Darussalam','__Bulgaria','__Burkina Faso','__Burma','__Burundi','__Cambodia','__Cameroon','__Canada','__Cape Verde','__Cayman Islands','__Central African Republic','__Chad','__Chile','__China','__Christmas Island','__Cocos (Keeling) Islands','__Colombia','__Comoros','__Congo, Democratic Republic of the','__Congo, Republic of the','__Cook Islands','__Costa Rica','__Cote d','__Croatia','__Cuba','__Cyprus','__Czech Republic','__Denmark','__Djibouti','__Dominica','__Dominican Republic','__East Timor','__Ecuador','__Egypt','__El Salvador','__Equatorial Guinea','__Eritrea','__Estonia','__Ethiopia','__Falkland Islands (Islas Malvinas)','__Faroe Islands','__Fiji','__Finland','__France','__French Guiana','__French Polynesia','__French Southern and Antarctic Lands','__Gabon','__Georgia','__Germany','__Ghana','__Gibraltar','__Greece','__Greenland','__Grenada','__Guadeloupe','__Guam','__Guatemala','__Guernsey','__Guinea','__Guinea-Bissau','__Guyana','__Haiti','__Heard Island and McDonald Islands','__Holy See (Vatican City)','__Honduras','__Hong Kong (SAR)','__Hungary','__Iceland','__India','__Indonesia','__Iran','__Iraq','__Ireland','__Isle_of_Man','__Israel','__Italy','__Jamaica','__Japan','__Jersey','__Jordan','__Kazakhstan','__Kenya','__Kiribati','__Korea, North','__Korea, South','__Kuwait','__Kyrgyzstan','__Laos','__Latvia','__Lebanon','__Lesotho','__Liberia','__Libya','__Liechtenstein','__Lithuania','__Luxembourg','__Macao','__Macedonia, The Former Yugoslav Republic of','__Madagascar','__Malawi','__Malaysia','__Maldives','__Mali','__Malta','__Marshall Islands','__Martinique','__Mauritania','__Mauritius','__Mayotte','__Mexico','__Micronesia, Federated States of','__Moldova','__Monaco','__Mongolia','__Montenegro','__Montserrat','__Morocco','__Mozambique','__Namibia','__Nauru','__Nepal','__Netherlands','__Netherlands Antilles','__New Caledonia','__New Zealand','__Nicaragua','__Niger','__Nigeria','__Niue','__Norfolk Island','__Northern Mariana Islands','__Norway','__Oman','__Pakistan','__Palau','__Palestinian Territory, Occupied','__Panama','__Papua New Guinea','__Paraguay','__Peru','__Philippines','__Pitcairn Islands','__Poland','__Portugal','__Puerto Rico','__Qatar','__Reunion','__Romania','__Russia','__Rwanda','__Saint Helena','__Saint Kitts and Nevis','__Saint Lucia','__Saint Pierre and Miquelon','__Saint Vincent and the Grenadines','__Saint_Barthelemy','__Saint_Martin_French_part','__Samoa','__San Marino','__Sao Tome and Principe','__Saudi Arabia','__Senegal','__Serbia','__Seychelles','__Sierra Leone','__Singapore','__Slovakia','__Slovenia','__Solomon Islands','__Somalia','__South Africa','__South Georgia and the South Sandwich Islands','__Spain','__Sri Lanka','__Sudan','__Suriname','__Svalbard','__Swaziland','__Sweden','__Switzerland','__Syria','__Taiwan','__Tajikistan','__Tanzania','__Thailand','__The Bahamas','__The Gambia','__Togo','__Tokelau','__Tonga','__Trinidad and Tobago','__Tunisia','__Turkey','__Turkmenistan','__Turks and Caicos Islands','__Tuvalu','__Uganda','__Ukraine','__United Arab Emirates','__United Kingdom','__United States','__United States Minor Outlying Islands','__Uruguay','__Uzbekistan','__Vanuatu','__Venezuela','__Vietnam','__Virgin Islands','__Wallis and Futuna','__Western Sahara','__Yemen','__Zambia','__Zimbabwe','_By Country','_Country','_FieldCaption_Country_Edit','_FieldCaption_Country_Join','_FieldCaption_Country_Search','_FieldCaption_Country_View','_FieldDesc_Country_Join','_sys_city_country_format','_bx_ads_caption_country','_bx_ads_err_country','_bx_groups_form_caption_country','_bx_events_caption_browse_by_country','_bx_events_caption_country','_bx_events_err_country','_By State','_State','_FieldCaption_State_Edit','_FieldCaption_State_Join','_FieldCaption_State_Search','_FieldCaption_State_View','_FieldDesc_State_Join','_sys_city_state_format','_bx_ads_caption_state','_bx_ads_err_state','_bx_groups_form_caption_state','__Alabama','__Alaska','__Arizona','__Arkansas','__California','__Colorado','__Connecticut','__Delaware','__Florida','__Georgia','__Hawaii','__Idaho','__Illinois','__Indiana','__Iowa','__Kansas','__Kentucky','__Louisiana','__Maine','__Maryland','__Massachusetts','__Michigan','__Minnesota','__Mississippi','__Missouri','__Montana','__Nebraska','__Nevada','__New_Hampshire','__New_Jersey','__New_Mexico','__New_York','__North_Carolina','__North_Dakota','__Ohio','__Oklahoma','__Oregon','__Pennsylvania','__Rhode_Island','__South_Carolina','__South_Dakota','__Tennessee','__Texas','__Utah','__Vermont','__Virginia','__Washington','__West_Virginia','__Wisconsin','__Wyoming');
DELETE FROM `sys_localization_keys` WHERE `Key` IN ('__Afghanistan','__Aland_Islands','__Albania','__Algeria','__American Samoa','__Andorra','__Angola','__Anguilla','__Antarctica','__Antigua and Barbuda','__Argentina','__Armenia','__Aruba','__Australia','__Austria','__Azerbaijan','__Bahrain','__Bangladesh','__Barbados','__Belarus','__Belgium','__Belize','__Benin','__Bermuda','__Bhutan','__Bolivia','__Bosnia and Herzegovina','__Botswana','__Bouvet Island','__Brazil','__British Indian Ocean Territory','__British Virgin Islands','__Brunei Darussalam','__Bulgaria','__Burkina Faso','__Burma','__Burundi','__Cambodia','__Cameroon','__Canada','__Cape Verde','__Cayman Islands','__Central African Republic','__Chad','__Chile','__China','__Christmas Island','__Cocos (Keeling) Islands','__Colombia','__Comoros','__Congo, Democratic Republic of the','__Congo, Republic of the','__Cook Islands','__Costa Rica','__Cote d','__Croatia','__Cuba','__Cyprus','__Czech Republic','__Denmark','__Djibouti','__Dominica','__Dominican Republic','__East Timor','__Ecuador','__Egypt','__El Salvador','__Equatorial Guinea','__Eritrea','__Estonia','__Ethiopia','__Falkland Islands (Islas Malvinas)','__Faroe Islands','__Fiji','__Finland','__France','__French Guiana','__French Polynesia','__French Southern and Antarctic Lands','__Gabon','__Georgia','__Germany','__Ghana','__Gibraltar','__Greece','__Greenland','__Grenada','__Guadeloupe','__Guam','__Guatemala','__Guernsey','__Guinea','__Guinea-Bissau','__Guyana','__Haiti','__Heard Island and McDonald Islands','__Holy See (Vatican City)','__Honduras','__Hong Kong (SAR)','__Hungary','__Iceland','__India','__Indonesia','__Iran','__Iraq','__Ireland','__Isle_of_Man','__Israel','__Italy','__Jamaica','__Japan','__Jersey','__Jordan','__Kazakhstan','__Kenya','__Kiribati','__Korea, North','__Korea, South','__Kuwait','__Kyrgyzstan','__Laos','__Latvia','__Lebanon','__Lesotho','__Liberia','__Libya','__Liechtenstein','__Lithuania','__Luxembourg','__Macao','__Macedonia, The Former Yugoslav Republic of','__Madagascar','__Malawi','__Malaysia','__Maldives','__Mali','__Malta','__Marshall Islands','__Martinique','__Mauritania','__Mauritius','__Mayotte','__Mexico','__Micronesia, Federated States of','__Moldova','__Monaco','__Mongolia','__Montenegro','__Montserrat','__Morocco','__Mozambique','__Namibia','__Nauru','__Nepal','__Netherlands','__Netherlands Antilles','__New Caledonia','__New Zealand','__Nicaragua','__Niger','__Nigeria','__Niue','__Norfolk Island','__Northern Mariana Islands','__Norway','__Oman','__Pakistan','__Palau','__Palestinian Territory, Occupied','__Panama','__Papua New Guinea','__Paraguay','__Peru','__Philippines','__Pitcairn Islands','__Poland','__Portugal','__Puerto Rico','__Qatar','__Reunion','__Romania','__Russia','__Rwanda','__Saint Helena','__Saint Kitts and Nevis','__Saint Lucia','__Saint Pierre and Miquelon','__Saint Vincent and the Grenadines','__Saint_Barthelemy','__Saint_Martin_French_part','__Samoa','__San Marino','__Sao Tome and Principe','__Saudi Arabia','__Senegal','__Serbia','__Seychelles','__Sierra Leone','__Singapore','__Slovakia','__Slovenia','__Solomon Islands','__Somalia','__South Africa','__South Georgia and the South Sandwich Islands','__Spain','__Sri Lanka','__Sudan','__Suriname','__Svalbard','__Swaziland','__Sweden','__Switzerland','__Syria','__Taiwan','__Tajikistan','__Tanzania','__Thailand','__The Bahamas','__The Gambia','__Togo','__Tokelau','__Tonga','__Trinidad and Tobago','__Tunisia','__Turkey','__Turkmenistan','__Turks and Caicos Islands','__Tuvalu','__Uganda','__Ukraine','__United Arab Emirates','__United Kingdom','__United States','__United States Minor Outlying Islands','__Uruguay','__Uzbekistan','__Vanuatu','__Venezuela','__Vietnam','__Virgin Islands','__Wallis and Futuna','__Western Sahara','__Yemen','__Zambia','__Zimbabwe','_By Country','_Country','_FieldCaption_Country_Edit','_FieldCaption_Country_Join','_FieldCaption_Country_Search','_FieldCaption_Country_View','_FieldDesc_Country_Join','_sys_city_country_format','_bx_ads_caption_country','_bx_ads_err_country','_bx_groups_form_caption_country','_bx_events_caption_browse_by_country','_bx_events_caption_country','_bx_events_err_country','_By State','_State','_FieldCaption_State_Edit','_FieldCaption_State_Join','_FieldCaption_State_Search','_FieldCaption_State_View','_FieldDesc_State_Join','_sys_city_state_format','_bx_ads_caption_state','_bx_ads_err_state','_bx_groups_form_caption_state','__Alabama','__Alaska','__Arizona','__Arkansas','__California','__Colorado','__Connecticut','__Delaware','__Florida','__Georgia','__Hawaii','__Idaho','__Illinois','__Indiana','__Iowa','__Kansas','__Kentucky','__Louisiana','__Maine','__Maryland','__Massachusetts','__Michigan','__Minnesota','__Mississippi','__Missouri','__Montana','__Nebraska','__Nevada','__New_Hampshire','__New_Jersey','__New_Mexico','__New_York','__North_Carolina','__North_Dakota','__Ohio','__Oklahoma','__Oregon','__Pennsylvania','__Rhode_Island','__South_Carolina','__South_Dakota','__Tennessee','__Texas','__Utah','__Vermont','__Virginia','__Washington','__West_Virginia','__Wisconsin','__Wyoming');
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_By State');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'By State' FROM `sys_localization_keys` WHERE `Key` = '_By State';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_State');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_State';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_FieldCaption_State_Edit');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_FieldCaption_State_Edit';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_FieldCaption_State_Join');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_FieldCaption_State_Join';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_FieldCaption_State_Search');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_FieldCaption_State_Search';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_FieldCaption_State_View');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_FieldCaption_State_View';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_FieldDesc_State_Join');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Select the state where you live' FROM `sys_localization_keys` WHERE `Key` = '_FieldDesc_State_Join';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '_sys_city_state_format');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), '{0}, {1}' FROM `sys_localization_keys` WHERE `Key` = '_sys_city_state_format';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Ads' LIMIT 1), 0), '_bx_ads_caption_state');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_bx_ads_caption_state';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Ads' LIMIT 1), 0), '_bx_ads_err_state');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'please specify state' FROM `sys_localization_keys` WHERE `Key` = '_bx_ads_err_state';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Groups' LIMIT 1), 0), '_bx_groups_form_caption_state');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'State' FROM `sys_localization_keys` WHERE `Key` = '_bx_groups_form_caption_state';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Alabama');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Alabama' FROM `sys_localization_keys` WHERE `Key` = '__Alabama';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Alaska');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Alaska' FROM `sys_localization_keys` WHERE `Key` = '__Alaska';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Arizona');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Arizona' FROM `sys_localization_keys` WHERE `Key` = '__Arizona';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Arkansas');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Arkansas' FROM `sys_localization_keys` WHERE `Key` = '__Arkansas';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__California');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'California' FROM `sys_localization_keys` WHERE `Key` = '__California';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Colorado');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Colorado' FROM `sys_localization_keys` WHERE `Key` = '__Colorado';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Connecticut');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Connecticut' FROM `sys_localization_keys` WHERE `Key` = '__Connecticut';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Delaware');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Delaware' FROM `sys_localization_keys` WHERE `Key` = '__Delaware';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Florida');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Florida' FROM `sys_localization_keys` WHERE `Key` = '__Florida';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Georgia');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Georgia' FROM `sys_localization_keys` WHERE `Key` = '__Georgia';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Hawaii');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Hawaii' FROM `sys_localization_keys` WHERE `Key` = '__Hawaii';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Idaho');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Idaho' FROM `sys_localization_keys` WHERE `Key` = '__Idaho';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Illinois');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Illinois' FROM `sys_localization_keys` WHERE `Key` = '__Illinois';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Indiana');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Indiana' FROM `sys_localization_keys` WHERE `Key` = '__Indiana';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Iowa');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Iowa' FROM `sys_localization_keys` WHERE `Key` = '__Iowa';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Kansas');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Kansas' FROM `sys_localization_keys` WHERE `Key` = '__Kansas';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Kentucky');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Kentucky' FROM `sys_localization_keys` WHERE `Key` = '__Kentucky';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Louisiana');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Louisiana' FROM `sys_localization_keys` WHERE `Key` = '__Louisiana';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Maine');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Maine' FROM `sys_localization_keys` WHERE `Key` = '__Maine';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Maryland');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Maryland' FROM `sys_localization_keys` WHERE `Key` = '__Maryland';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Massachusetts');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Massachusetts' FROM `sys_localization_keys` WHERE `Key` = '__Massachusetts';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Michigan');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Michigan' FROM `sys_localization_keys` WHERE `Key` = '__Michigan';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Minnesota');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Minnesota' FROM `sys_localization_keys` WHERE `Key` = '__Minnesota';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Mississippi');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Mississippi' FROM `sys_localization_keys` WHERE `Key` = '__Mississippi';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Missouri');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Missouri' FROM `sys_localization_keys` WHERE `Key` = '__Missouri';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Montana');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Montana' FROM `sys_localization_keys` WHERE `Key` = '__Montana';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Nebraska');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Nebraska' FROM `sys_localization_keys` WHERE `Key` = '__Nebraska';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Nevada');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Nevada' FROM `sys_localization_keys` WHERE `Key` = '__Nevada';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__New_Hampshire');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'New Hampshire' FROM `sys_localization_keys` WHERE `Key` = '__New_Hampshire';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__New_Jersey');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'New Jersey' FROM `sys_localization_keys` WHERE `Key` = '__New_Jersey';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__New_Mexico');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'New Mexico' FROM `sys_localization_keys` WHERE `Key` = '__New_Mexico';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__New_York');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'New York' FROM `sys_localization_keys` WHERE `Key` = '__New_York';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__North_Carolina');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'North Carolina' FROM `sys_localization_keys` WHERE `Key` = '__North_Carolina';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__North_Dakota');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'North Dakota' FROM `sys_localization_keys` WHERE `Key` = '__North_Dakota';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Ohio');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Ohio' FROM `sys_localization_keys` WHERE `Key` = '__Ohio';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Oklahoma');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Oklahoma' FROM `sys_localization_keys` WHERE `Key` = '__Oklahoma';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Oregon');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Oregon' FROM `sys_localization_keys` WHERE `Key` = '__Oregon';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Pennsylvania');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Pennsylvania' FROM `sys_localization_keys` WHERE `Key` = '__Pennsylvania';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Rhode_Island');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Rhode Island' FROM `sys_localization_keys` WHERE `Key` = '__Rhode_Island';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__South_Carolina');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'South Carolina' FROM `sys_localization_keys` WHERE `Key` = '__South_Carolina';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__South_Dakota');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'South Dakota' FROM `sys_localization_keys` WHERE `Key` = '__South_Dakota';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Tennessee');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Tennessee' FROM `sys_localization_keys` WHERE `Key` = '__Tennessee';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Texas');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Texas' FROM `sys_localization_keys` WHERE `Key` = '__Texas';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Utah');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Utah' FROM `sys_localization_keys` WHERE `Key` = '__Utah';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Vermont');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Vermont' FROM `sys_localization_keys` WHERE `Key` = '__Vermont';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Virginia');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Virginia' FROM `sys_localization_keys` WHERE `Key` = '__Virginia';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Washington');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Washington' FROM `sys_localization_keys` WHERE `Key` = '__Washington';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__West_Virginia');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'West Virginia' FROM `sys_localization_keys` WHERE `Key` = '__West_Virginia';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Wisconsin');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Wisconsin' FROM `sys_localization_keys` WHERE `Key` = '__Wisconsin';
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`) VALUES (COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), '__Wyoming');
INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`) SELECT `ID`, (SELECT `ID` FROM `sys_localization_languages` WHERE `Name` = 'en' LIMIT 1), 'Wyoming' FROM `sys_localization_keys` WHERE `Key` = '__Wyoming';

-- ---------------------------------------------------------------------------
-- 12. Default categories for Dolphin 8.
-- ---------------------------------------------------------------------------

-- Remove old default categories that are not used in Dolphin 8.
DELETE FROM `sys_categories`
WHERE `ID` = 0 AND `Owner` = 0 AND (
    (`Type` = 'bx_articles' AND `Category` IN ('BoonEx Products', 'Some Useful Info'))
    OR (`Type` = 'bx_blogs' AND `Category` IN ('Baby Blogs', 'Blogging for Money', 'Dating and Personals'))
    OR (`Type` = 'bx_groups' AND `Category` IN ('Cultures & Nations', 'Dolphin Community', 'Gay, Lesbian & Bi', 'Sex', 'Teens & Schools'))
    OR (`Type` = 'bx_photos' AND `Category` = 'Groups')
    OR (`Type` = 'bx_store' AND `Category` IN ('Languages', 'GEO', 'Payments', 'SEO'))
    OR (`Type` = 'bx_videos' AND `Category` = 'wall')
);

-- Add the new default categories for installed modules only.
CREATE TEMPORARY TABLE IF NOT EXISTS `tmp_d8_default_categories` (
    `Category` varchar(32) NOT NULL,
    `Type` varchar(20) NOT NULL,
    PRIMARY KEY (`Category`, `Type`)
) DEFAULT CHARSET=utf8;

INSERT INTO `tmp_d8_default_categories` (`Category`, `Type`) VALUES
('Community Forecast', 'bx_articles'),
('Default', 'bx_articles'),
('Network Business & Commerce', 'bx_articles'),
('Network News', 'bx_articles'),
('Special Interest', 'bx_articles'),
('Terms & Rules Updates', 'bx_articles'),
('Alternative News & Talk Shows', 'bx_blogs'),
('Books', 'bx_blogs'),
('Broadcast', 'bx_blogs'),
('City Blogs', 'bx_blogs'),
('Educational', 'bx_blogs'),
('Entertainment Blogs', 'bx_blogs'),
('Food Blogs', 'bx_blogs'),
('Games', 'bx_blogs'),
('Health', 'bx_blogs'),
('Holidays', 'bx_blogs'),
('Home & Garden', 'bx_blogs'),
('Lifestyle', 'bx_blogs'),
('Matters of Faith', 'bx_blogs'),
('Movies', 'bx_blogs'),
('Music', 'bx_blogs'),
('Opinions & Views', 'bx_blogs'),
('Politics', 'bx_blogs'),
('Tech News', 'bx_blogs'),
('Videos', 'bx_blogs'),
('Other', 'bx_files'),
('Activities', 'bx_groups'),
('Amateur Radio', 'bx_groups'),
('Animals & Pets', 'bx_groups'),
('Arts & Literature', 'bx_groups'),
('Astronomy', 'bx_groups'),
('Automotive', 'bx_groups'),
('Business & Money', 'bx_groups'),
('CB Radio', 'bx_groups'),
('Companies & Co-workers', 'bx_groups'),
('Electronics Hobbyist', 'bx_groups'),
('Family & Friends', 'bx_groups'),
('Fan Clubs', 'bx_groups'),
('Fashion & Style', 'bx_groups'),
('Fitness & Body Building', 'bx_groups'),
('Food & Drink', 'bx_groups'),
('Health & Wellness', 'bx_groups'),
('Hobbies & Entertainment', 'bx_groups'),
('Home & Garden', 'bx_groups'),
('Internet & Computers', 'bx_groups'),
('Internet Tech', 'bx_groups'),
('Love & Relationships', 'bx_groups'),
('Mass Media', 'bx_groups'),
('Motorcycle', 'bx_groups'),
('Music & Cinema', 'bx_groups'),
('Other', 'bx_groups'),
('Places & Travel', 'bx_groups'),
('Politics', 'bx_groups'),
('Recreation & Sports', 'bx_groups'),
('Religion', 'bx_groups'),
('Science & Innovations', 'bx_groups'),
('Web Development', 'bx_groups'),
('Family', 'bx_photos'),
('Fun', 'bx_photos'),
('My portfolio', 'bx_photos'),
('Other', 'bx_photos'),
('Our cars', 'bx_photos'),
('Profile photos', 'bx_photos'),
('Sites', 'bx_photos'),
('Store', 'bx_photos'),
('wall', 'bx_photos'),
('Alternative News & Talk', 'bx_sites'),
('Amateur Radio', 'bx_sites'),
('Blog', 'bx_sites'),
('Entertainment', 'bx_sites'),
('Gaming', 'bx_sites'),
('Home & Garden', 'bx_sites'),
('Lifestyle', 'bx_sites'),
('Online eCommerce Store', 'bx_sites'),
('Opinions & Views Site', 'bx_sites'),
('Podcast or Video Streaming Site', 'bx_sites'),
('Recipes', 'bx_sites'),
('Restaurant', 'bx_sites'),
('Science', 'bx_sites'),
('Sports', 'bx_sites'),
('Technology', 'bx_sites'),
('World & Business', 'bx_sites'),
('Christmas songs', 'bx_sounds'),
('Classical', 'bx_sounds'),
('Good meaning', 'bx_sounds'),
('I am fond of this...', 'bx_sounds'),
('POP', 'bx_sounds'),
('Profile music', 'bx_sounds'),
('wall', 'bx_sounds'),
('CMS Content Management Systems', 'bx_store'),
('Creative Art Works', 'bx_store'),
('Entertainment', 'bx_store'),
('Innovative Honeypots', 'bx_store'),
('Media', 'bx_store'),
('Offline Rich Text Editors', 'bx_store'),
('Performance', 'bx_store'),
('Security', 'bx_store'),
('Templates', 'bx_store'),
('Urban Band Music MP3', 'bx_store'),
('About vacations', 'bx_videos'),
('Fun', 'bx_videos'),
('It is me!', 'bx_videos'),
('Music clips', 'bx_videos'),
('Our lovely kids', 'bx_videos'),
('Profile videos', 'bx_videos');

INSERT IGNORE INTO `sys_categories` (`Category`, `ID`, `Type`, `Owner`, `Status`)
SELECT t.`Category`, 0, t.`Type`, 0, 'active'
FROM `tmp_d8_default_categories` t
INNER JOIN `sys_objects_categories` o ON o.`ObjectName` = t.`Type`;

DROP TEMPORARY TABLE `tmp_d8_default_categories`;

-- ---------------------------------------------------------------------------
-- Profile signup and last login IP fields.
-- Adds SignupIP and LastLoginIP to Profiles and shows them in the Admin
-- Controls profile block. Safe to run again: existing columns, fields and
-- values are kept.
-- ---------------------------------------------------------------------------

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Profiles'
            AND COLUMN_NAME = 'SignupIP') > 0,
    'DO 0',
    'ALTER TABLE `Profiles` ADD COLUMN `SignupIP` varchar(45) NOT NULL default '''' AFTER `DateLastNav`'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Profiles'
            AND COLUMN_NAME = 'LastLoginIP') > 0,
    'DO 0',
    'ALTER TABLE `Profiles` ADD COLUMN `LastLoginIP` varchar(45) NOT NULL default '''' AFTER `SignupIP`'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `Profiles` AS p
SET p.`SignupIP` = (
  SELECT INET_NTOA(v.`From`) FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
  ORDER BY v.`DateTime` ASC, v.`ID` ASC LIMIT 1
)
WHERE p.`SignupIP` = '' AND EXISTS (
  SELECT 1 FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
);

UPDATE `Profiles` AS p
SET p.`LastLoginIP` = (
  SELECT INET_NTOA(v.`From`) FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
  ORDER BY v.`DateTime` DESC, v.`ID` DESC LIMIT 1
)
WHERE p.`LastLoginIP` = '' AND EXISTS (
  SELECT 1 FROM `sys_ip_members_visits` AS v
  WHERE v.`MemberID` = p.`ID` AND v.`From` > 0
);

SET @iAdminBlock = (SELECT `ID` FROM `sys_profile_fields` WHERE `Name` = 'Admin Controls' AND `Type` = 'block' LIMIT 1);

UPDATE `sys_profile_fields` SET `ViewAdmOrder` = 4, `ViewModOrder` = 4 WHERE `Name` = 'DateLastLogin';
UPDATE `sys_profile_fields` SET `ViewAdmOrder` = 6, `ViewModOrder` = 6 WHERE `Name` = 'DateLastEdit';

INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'SignupIP', 'system', NULL, '', NULL, NULL, '', 'LKey', '', 0, '', 0, 0, 0, 0, NULL, 0, NULL, 0, NULL, 0, NULL, 0, NULL, @iAdminBlock, 3, @iAdminBlock, 3, 0, NULL, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL
WHERE @iAdminBlock IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'SignupIP');

INSERT INTO `sys_profile_fields`
(`Name`, `Type`, `Control`, `Extra`, `Min`, `Max`, `Values`, `UseLKey`, `Check`, `Unique`, `Default`, `Mandatory`, `Deletable`, `JoinPage`, `JoinBlock`, `JoinOrder`, `EditOwnBlock`, `EditOwnOrder`, `EditAdmBlock`, `EditAdmOrder`, `EditModBlock`, `EditModOrder`, `ViewMembBlock`, `ViewMembOrder`, `ViewAdmBlock`, `ViewAdmOrder`, `ViewModBlock`, `ViewModOrder`, `ViewVisBlock`, `ViewVisOrder`, `SearchParams`, `SearchSimpleBlock`, `SearchSimpleOrder`, `SearchQuickBlock`, `SearchQuickOrder`, `SearchAdvBlock`, `SearchAdvOrder`, `MatchField`, `MatchPercent`)
SELECT 'LastLoginIP', 'system', NULL, '', NULL, NULL, '', 'LKey', '', 0, '', 0, 0, 0, 0, NULL, 0, NULL, 0, NULL, 0, NULL, 0, NULL, @iAdminBlock, 5, @iAdminBlock, 5, 0, NULL, '', 0, NULL, 0, NULL, 0, NULL, 0, 0
FROM DUAL
WHERE @iAdminBlock IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `sys_profile_fields` WHERE `Name` = 'LastLoginIP');

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE(
  (SELECT `IDCategory` FROM `sys_localization_keys` WHERE `Key` = '_FieldCaption_DateReg_View' LIMIT 1),
  (SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1),
  0
), k.`Key`
FROM (
  SELECT '_FieldCaption_SignupIP_View' AS `Key`
  UNION ALL SELECT '_FieldCaption_LastLoginIP_View'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_FieldCaption_SignupIP_View' THEN 'Signup IP'
    WHEN '_FieldCaption_LastLoginIP_View' THEN 'Last Login IP'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_FieldCaption_SignupIP_View', '_FieldCaption_LastLoginIP_View');

SET SESSION sql_mode = @old_state_sql_mode;
