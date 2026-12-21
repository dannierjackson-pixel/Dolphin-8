-- Brand profile fields: add the missing English labels for join, edit, and view forms.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: existing keys and strings are kept.

SET SESSION sql_mode = '';

INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'System' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_FieldCaption_AccountType_Join' AS `Key`
  UNION ALL SELECT '_FieldCaption_AccountType_Edit'
  UNION ALL SELECT '_FieldCaption_AccountType_View'
  UNION ALL SELECT '_FieldDesc_AccountType_Join'
  UNION ALL SELECT '_FieldDesc_AccountType_Edit'
  UNION ALL SELECT '_FieldCaption_BrandName_Join'
  UNION ALL SELECT '_FieldCaption_BrandName_Edit'
  UNION ALL SELECT '_FieldCaption_BrandName_View'
  UNION ALL SELECT '_FieldCaption_BrandCategory_Join'
  UNION ALL SELECT '_FieldCaption_BrandCategory_Edit'
  UNION ALL SELECT '_FieldCaption_BrandCategory_View'
  UNION ALL SELECT '_FieldCaption_BrandWebsite_Join'
  UNION ALL SELECT '_FieldCaption_BrandWebsite_Edit'
  UNION ALL SELECT '_FieldCaption_BrandWebsite_View'
  UNION ALL SELECT '_FieldCaption_BrandAbout_Join'
  UNION ALL SELECT '_FieldCaption_BrandAbout_Edit'
  UNION ALL SELECT '_FieldCaption_BrandAbout_View'
  UNION ALL SELECT '_FieldValues_personal'
  UNION ALL SELECT '_FieldValues_brand'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_FieldCaption_AccountType_Join' THEN 'Account type'
    WHEN '_FieldCaption_AccountType_Edit' THEN 'Account type'
    WHEN '_FieldCaption_AccountType_View' THEN 'Account type'
    WHEN '_FieldDesc_AccountType_Join' THEN 'Choose Brand to get the Brand badge and a business page.'
    WHEN '_FieldDesc_AccountType_Edit' THEN 'Choose Brand to get the Brand badge and a business page.'
    WHEN '_FieldCaption_BrandName_Join' THEN 'Brand name'
    WHEN '_FieldCaption_BrandName_Edit' THEN 'Brand name'
    WHEN '_FieldCaption_BrandName_View' THEN 'Brand name'
    WHEN '_FieldCaption_BrandCategory_Join' THEN 'Brand category'
    WHEN '_FieldCaption_BrandCategory_Edit' THEN 'Brand category'
    WHEN '_FieldCaption_BrandCategory_View' THEN 'Brand category'
    WHEN '_FieldCaption_BrandWebsite_Join' THEN 'Website'
    WHEN '_FieldCaption_BrandWebsite_Edit' THEN 'Website'
    WHEN '_FieldCaption_BrandWebsite_View' THEN 'Website'
    WHEN '_FieldCaption_BrandAbout_Join' THEN 'About the brand'
    WHEN '_FieldCaption_BrandAbout_Edit' THEN 'About the brand'
    WHEN '_FieldCaption_BrandAbout_View' THEN 'About the brand'
    WHEN '_FieldValues_personal' THEN 'Personal'
    WHEN '_FieldValues_brand' THEN 'Brand'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_FieldCaption_AccountType_Join', '_FieldCaption_AccountType_Edit', '_FieldCaption_AccountType_View',
  '_FieldDesc_AccountType_Join', '_FieldDesc_AccountType_Edit',
  '_FieldCaption_BrandName_Join', '_FieldCaption_BrandName_Edit', '_FieldCaption_BrandName_View',
  '_FieldCaption_BrandCategory_Join', '_FieldCaption_BrandCategory_Edit', '_FieldCaption_BrandCategory_View',
  '_FieldCaption_BrandWebsite_Join', '_FieldCaption_BrandWebsite_Edit', '_FieldCaption_BrandWebsite_View',
  '_FieldCaption_BrandAbout_Join', '_FieldCaption_BrandAbout_Edit', '_FieldCaption_BrandAbout_View',
  '_FieldValues_personal', '_FieldValues_brand'
);
