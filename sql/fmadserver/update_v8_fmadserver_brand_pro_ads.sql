-- FM Ad Server: Brand Pro ad benefit (rate discount and monthly free credit).
-- Run once on an existing Dolphin database after sql/update_v8_brand_pro_membership.sql.
-- Then clear the cache.
-- Safe to run again: settings and language keys are kept.

SET SESSION sql_mode = '';

ALTER TABLE `bx_fmadserver_wallet_transactions`
  MODIFY COLUMN `transaction_type` ENUM('top_up', 'ad_charge', 'refund', 'adjustment', 'brand_credit') NOT NULL DEFAULT 'top_up';

INSERT IGNORE INTO `bx_fmadserver_settings` (`setting_key`, `setting_value`) VALUES
  ('brand_pro_discount_percent', '20'),
  ('brand_pro_monthly_credit_cents', '500');

-- Language keys for the Brand Pro ad benefit box on the Brand Analytics page.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_pages_brand_pro_ads_title' AS `Key`
  UNION ALL SELECT '_bx_pages_brand_pro_ads_desc'
  UNION ALL SELECT '_bx_pages_brand_pro_ads_link'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_pages_brand_pro_ads_title' THEN 'Brand Pro ad benefit'
    WHEN '_bx_pages_brand_pro_ads_desc' THEN 'As a Brand Pro member you get {0} in the FM Ad Server.'
    WHEN '_bx_pages_brand_pro_ads_link' THEN 'Open the FM Ad Server'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN ('_bx_pages_brand_pro_ads_title', '_bx_pages_brand_pro_ads_desc', '_bx_pages_brand_pro_ads_link');
