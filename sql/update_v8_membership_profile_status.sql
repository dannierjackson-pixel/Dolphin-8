-- Membership Status profile page block.
-- Shows the Brand Pro thumbnail on profiles of Brand Pro members.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: the block and the language key are not duplicated.

SET SESSION sql_mode = '';

-- 1. Add the block caption.
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Membership' LIMIT 1), 0), '_membership_bcaption_profile_status'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_localization_keys` WHERE `Key` = '_membership_bcaption_profile_status');

INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE WHEN l.`Name` = 'ru' THEN 'Статус членства' ELSE 'Membership Status' END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l
WHERE k.`Key` = '_membership_bcaption_profile_status'
  AND NOT EXISTS (
    SELECT 1 FROM `sys_localization_strings` s
    WHERE s.`IDKey` = k.`ID` AND s.`IDLanguage` = l.`ID`
  );

-- 2. Add the block to the profile page at the top of the right column.
SET @iBlockExists = (SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'profile' AND `Caption` = '_membership_bcaption_profile_status');

UPDATE `sys_page_compose`
SET `Order` = `Order` + 1
WHERE `Page` = 'profile' AND `Column` = 3 AND @iBlockExists = 0;

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`)
SELECT 'profile', '1200px', 'Membership status', '_membership_bcaption_profile_status', 3, 0, 'PHP', 'return BxDolService::call(''membership'', ''profile_block'', array($this->oProfileGen->_iProfileID));', 1, 25.1, 'non,memb', 0
FROM DUAL
WHERE @iBlockExists = 0;
