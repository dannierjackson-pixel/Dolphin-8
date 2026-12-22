-- Brand Pro active-only features: update the English labels for the business
-- page restriction and the account type description.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: labels are updated to the same text.

SET SESSION sql_mode = '';

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_pages_business_inactive' AS `Key`
  UNION ALL SELECT '_bx_pages_renew_brand_pro'
) k;

INSERT INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_pages_brand_only' THEN 'Business pages are only for active Brand Pro members. Renew Brand Pro to use them.'
    WHEN '_bx_pages_business_inactive' THEN 'This business page is hidden while the Brand Pro membership is not active.'
    WHEN '_bx_pages_renew_brand_pro' THEN 'Renew Brand Pro'
    WHEN '_FieldDesc_AccountType_Join' THEN 'Choose Brand for brand profile fields. Active Brand Pro members get the Brand badge and a business page.'
    WHEN '_FieldDesc_AccountType_Edit' THEN 'Choose Brand for brand profile fields. Active Brand Pro members get the Brand badge and a business page.'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_bx_pages_brand_only', '_bx_pages_business_inactive', '_bx_pages_renew_brand_pro',
  '_FieldDesc_AccountType_Join', '_FieldDesc_AccountType_Edit'
)
ON DUPLICATE KEY UPDATE `String` = VALUES(`String`);
