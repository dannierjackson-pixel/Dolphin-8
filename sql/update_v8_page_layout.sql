-- Dolphin 8 default Homepage and Profile page layouts.
-- Adds the Brand Pro profile badge block and language key, removes the
-- BoonEx News block, and sets the default block positions and visibility.
-- Run this file on an existing Dolphin 8 database, then clear the cache
-- and press Recompile Languages in Admin -> Modules so the new caption shows.
-- Safe to run again: the key, block and block positions are not duplicated.

SET SESSION sql_mode = '';

-- 1. Brand Pro profile block caption language key.
INSERT INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Boonex Membership' LIMIT 1), 0), '_membership_bcaption_brand_pro'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_localization_keys` WHERE `Key` = '_membership_bcaption_brand_pro');

INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`, 'Brand Pro'
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l
WHERE k.`Key` = '_membership_bcaption_brand_pro'
  AND NOT EXISTS (
    SELECT 1 FROM `sys_localization_strings` s
    WHERE s.`IDKey` = k.`ID` AND s.`IDLanguage` = l.`ID`
  );

-- 2. Remove the BoonEx News block from the Homepage.
DELETE FROM `sys_page_compose` WHERE `Page` = 'index' AND `Caption` = '_BoonEx News';

-- 3. Reset both pages. Blocks that are not placed below stay in Column 0 (inactive).
UPDATE `sys_page_compose` SET `Column` = 0, `Order` = 0 WHERE `Page` IN ('index', 'profile');

-- 4. Brand Pro profile block. Update the old HTML block when it exists, or add it.
SET @iBrandBlock = (
  SELECT `ID` FROM `sys_page_compose`
  WHERE `Page` = 'profile'
    AND (`Caption` IN ('_membership_bcaption_brand_pro', 'Brand Pro') OR `Content` LIKE '%Brands-Pro.png%')
  ORDER BY `ID` ASC
  LIMIT 1
);

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px',
    `Desc` = 'Brand Pro badge',
    `Caption` = '_membership_bcaption_brand_pro',
    `Column` = 3,
    `Order` = 0,
    `Func` = 'PHP',
    `Content` = 'return BxDolService::call(''membership'', ''brand_pro_block'', array($this->oProfileGen->_iProfileID));',
    `DesignBox` = 11,
    `ColWidth` = 28.1,
    `Visible` = 'non,memb',
    `VisibleDevices` = 'pc,phone',
    `MinWidth` = 0,
    `Cache` = 0
WHERE `ID` = @iBrandBlock;

INSERT INTO `sys_page_compose`
  (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `VisibleDevices`, `MinWidth`, `Cache`)
SELECT 'profile', '1200px', 'Brand Pro badge', '_membership_bcaption_brand_pro', 3, 0, 'PHP',
  'return BxDolService::call(''membership'', ''brand_pro_block'', array($this->oProfileGen->_iProfileID));',
  11, 28.1, 'non,memb', 'pc,phone', 0, 0
FROM DUAL
WHERE @iBrandBlock IS NULL;

-- 5. Homepage layout (Page = index).
-- Column 1: Sponsored Ad.
UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 1, `Order` = 0, `ColWidth` = 100,
    `DesignBox` = 11, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Caption` = 'Sponsored Ad' AND `Func` = 'Text';

-- Column 2: Public Photos, Events Outline, Home Timeline Post and View.
UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 10, `ColWidth` = 75,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Desc` = 'Public Photos';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 11, `ColWidth` = 75,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Desc` = 'Events Outline';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 12, `ColWidth` = 75,
    `DesignBox` = 1, `Visible` = 'memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Desc` = 'Home Timeline: Post';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 13, `ColWidth` = 75,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Desc` = 'Home Timeline: View';

-- Column 3: Members, Ads, Subscribe, Site Stats.
UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 0, `ColWidth` = 25,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Caption` = '_Members' AND `Func` = 'Members';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 0, `ColWidth` = 25,
    `DesignBox` = 11, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Caption` = 'Ads' AND `Func` = 'Text' AND `Content` LIKE '%r=fmadserver/serveAd%';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 1, `ColWidth` = 25,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'index' AND `Caption` = '_Subscribe_block_caption' AND `Func` = 'Subscribe';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 2, `ColWidth` = 25,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone', `Cache` = 3600
WHERE `Page` = 'index' AND `Caption` = '_Site Stats' AND `Func` = 'SiteStats';

-- 6. Profile layout (Page = profile).
-- Column 1: Profile cover.
UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 1, `Order` = 0, `ColWidth` = 100,
    `DesignBox` = 0, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Func` = 'Cover';

-- Column 2: Membership Status, Description, Timeline Post and View.
UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 0, `ColWidth` = 71.9,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Caption` = '_membership_bcaption_profile_status';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 1, `ColWidth` = 71.9,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Caption` = '_Description' AND `Func` = 'Description';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 2, `ColWidth` = 71.9,
    `DesignBox` = 1, `Visible` = 'memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Desc` = 'Profile Timeline: Post';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 2, `Order` = 3, `ColWidth` = 71.9,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Desc` = 'Profile Timeline: View';

-- Column 3: Brand Pro, Photo Album Block, Actions, Friend Request, Admin
-- Controls, General Info, Rate Profile, Location.
UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 1, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Desc` = 'Profile Photo Album Block';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 2, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Caption` = '_Actions' AND `Func` = 'ActionsMenu';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 3, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Caption` = '_FriendRequest' AND `Func` = 'FriendRequest';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 4, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Func` = 'PFBlock' AND `Content` = '21';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 5, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Func` = 'PFBlock' AND `Content` = '17';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 6, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Func` = 'RateProfile';

UPDATE `sys_page_compose`
SET `PageWidth` = '1200px', `Column` = 3, `Order` = 7, `ColWidth` = 28.1,
    `DesignBox` = 1, `Visible` = 'non,memb', `VisibleDevices` = 'pc,phone'
WHERE `Page` = 'profile' AND `Caption` = '_Location';
