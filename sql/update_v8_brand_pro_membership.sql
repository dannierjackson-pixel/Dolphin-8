-- Brand Pro paid membership preset.
-- Run on an existing Dolphin database after sql/update_v8_brand_accounts.sql.
-- New installs get this preset from install/sql/v74.sql and from the
-- Membership module install SQL.
-- Safe to run again: level, permissions, and prices are reset to this preset.
-- Then clear the cache from Admin -> Tools -> Cache (or clear cache/).
--
-- Result:
--   Level: Brand Pro (system level, active, purchasable, order 4)
--   Permissions: Standard actions + 2 private forum actions
--                + 2 brand-only actions (brand analytics, brand unlimited pages)
--   Prices: 30 days = 4.99, 365 days = 49.99
--
-- Uses action names, not fixed action IDs, so it works on new and old sites.

SET SESSION sql_mode = '';

-- 1. Create the Brand Pro level as a system level if it is missing.
INSERT INTO `sys_acl_levels`
(`Name`, `Icon`, `Description`, `Active`, `Purchasable`, `Removable`, `Order`)
SELECT
  'Brand Pro', 'member.png', 'Brands Pro membership level.', 'yes', 'yes', 'no', 4
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro');

UPDATE `sys_acl_levels`
SET `Active` = 'yes', `Purchasable` = 'yes', `Removable` = 'no'
WHERE `Name` = 'Brand Pro';

-- 2. Add the two brand-only actions if they are missing.
INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'brand analytics' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'brand analytics');

INSERT INTO `sys_acl_actions` (`Name`)
SELECT 'brand unlimited pages' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Name` = 'brand unlimited pages');

-- 3. Reset Brand Pro permissions to Standard, plus the private forum actions.
DELETE FROM `sys_acl_matrix`
WHERE `IDLevel` = (
  SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1
);

INSERT INTO `sys_acl_matrix`
(
  `IDLevel`,
  `IDAction`,
  `AllowedCount`,
  `AllowedPeriodLen`,
  `AllowedPeriodStart`,
  `AllowedPeriodEnd`,
  `AdditionalParamValue`
)
SELECT
  (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1),
  m.`IDAction`,
  m.`AllowedCount`,
  m.`AllowedPeriodLen`,
  m.`AllowedPeriodStart`,
  m.`AllowedPeriodEnd`,
  m.`AdditionalParamValue`
FROM `sys_acl_matrix` m
WHERE m.`IDLevel` = (
  SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Standard' LIMIT 1
);

INSERT IGNORE INTO `sys_acl_matrix`
(
  `IDLevel`,
  `IDAction`,
  `AllowedCount`,
  `AllowedPeriodLen`,
  `AllowedPeriodStart`,
  `AllowedPeriodEnd`,
  `AdditionalParamValue`
)
SELECT
  (SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1),
  m.`IDAction`,
  m.`AllowedCount`,
  m.`AllowedPeriodLen`,
  m.`AllowedPeriodStart`,
  m.`AllowedPeriodEnd`,
  m.`AdditionalParamValue`
FROM `sys_acl_matrix` m
JOIN `sys_acl_actions` a ON a.`ID` = m.`IDAction`
WHERE m.`IDLevel` = (
  SELECT `ID` FROM `sys_acl_levels` WHERE `Name` = 'Promotion' LIMIT 1
)
AND a.`Name` IN ('forum private read', 'forum private post');

-- Grant the two brand-only actions to Brand Pro.
INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT l.`ID`, a.`ID`
FROM `sys_acl_levels` l
JOIN `sys_acl_actions` a ON a.`Name` IN ('brand analytics', 'brand unlimited pages')
WHERE l.`Name` = 'Brand Pro';

-- 4. Add the 30-day and 365-day prices. Existing prices with the same
--    level and days are updated instead of duplicated.
INSERT INTO `sys_acl_level_prices` (`IDLevel`, `Days`, `Price`)
SELECT `ID`, 30, 4.99 FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1
ON DUPLICATE KEY UPDATE `Price` = VALUES(`Price`);

INSERT INTO `sys_acl_level_prices` (`IDLevel`, `Days`, `Price`)
SELECT `ID`, 365, 49.99 FROM `sys_acl_levels` WHERE `Name` = 'Brand Pro' LIMIT 1
ON DUPLICATE KEY UPDATE `Price` = VALUES(`Price`);

-- 5. Add the English labels for the brand-only actions and the analytics page.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_mma_brand_analytics' AS `Key`
  UNION ALL SELECT '_mma_brand_unlimited_pages'
  UNION ALL SELECT '_bx_pages_analytics'
  UNION ALL SELECT '_bx_pages_analytics_title'
  UNION ALL SELECT '_bx_pages_analytics_denied'
  UNION ALL SELECT '_bx_pages_analytics_empty'
  UNION ALL SELECT '_bx_pages_analytics_pages'
  UNION ALL SELECT '_bx_pages_analytics_views'
  UNION ALL SELECT '_bx_pages_analytics_followers'
  UNION ALL SELECT '_bx_pages_analytics_posts'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_mma_brand_analytics' THEN 'brand analytics'
    WHEN '_mma_brand_unlimited_pages' THEN 'brand unlimited pages'
    WHEN '_bx_pages_analytics' THEN 'Analytics'
    WHEN '_bx_pages_analytics_title' THEN 'Brand Analytics'
    WHEN '_bx_pages_analytics_denied' THEN 'Brand analytics is available for Brand Pro members only.'
    WHEN '_bx_pages_analytics_empty' THEN 'You have no pages yet.'
    WHEN '_bx_pages_analytics_pages' THEN 'Pages'
    WHEN '_bx_pages_analytics_views' THEN 'Views'
    WHEN '_bx_pages_analytics_followers' THEN 'Followers'
    WHEN '_bx_pages_analytics_posts' THEN 'Posts'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_mma_brand_analytics', '_mma_brand_unlimited_pages',
  '_bx_pages_analytics', '_bx_pages_analytics_title',
  '_bx_pages_analytics_denied', '_bx_pages_analytics_empty',
  '_bx_pages_analytics_pages', '_bx_pages_analytics_views',
  '_bx_pages_analytics_followers', '_bx_pages_analytics_posts'
);
