-- Pages module: business page lead form, lead analytics and ad stats mention.
-- Adds the leads table, the lead notification email template, and labels for
-- leads and the linked FM Ad Server impressions/clicks section.
-- Run on an existing Dolphin database, then clear the cache.
-- Safe to run again: table, template, keys, and strings are kept.

SET SESSION sql_mode = '';

CREATE TABLE IF NOT EXISTS `bx_pages_leads` (
  `ID` int(10) unsigned NOT NULL auto_increment,
  `PageID` int(10) unsigned NOT NULL default '0',
  `SenderProfileID` int(10) unsigned NOT NULL default '0',
  `Name` varchar(100) NOT NULL default '',
  `Email` varchar(254) NOT NULL default '',
  `Message` text NOT NULL,
  `Date` int(11) NOT NULL default '0',
  PRIMARY KEY (`ID`),
  KEY `PageID` (`PageID`,`Date`),
  KEY `Date` (`Date`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

INSERT INTO `sys_email_templates` (`Name`, `Subject`, `Body`, `Desc`, `LangID`)
SELECT
  'bx_pages_lead_notify',
  'New lead for your business page',
  '<bx_include_auto:_email_header.html />\r\n\r\n<p>Hello <OwnerName>,</p>\r\n\r\n<p>You have a new lead from your business page <b><PageTitle></b>.</p>\r\n<p><b>Name:</b> <SenderName><br><b>Email:</b> <SenderEmail></p>\r\n<p><b>Message:</b></p>\r\n<p><Message></p>\r\n<p><a href="<PageLink>">Open your page</a></p>\r\n<p><a href="<AnalyticsLink>">Open Brand Analytics</a></p>\r\n\r\n<bx_include_auto:_email_footer.html />',
  'Pages business page lead notification',
  0
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_pages_lead_notify' AND `LangID` = 0
);

-- Language keys for leads, the contact form, and the ad stats section.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT COALESCE((SELECT `ID` FROM `sys_localization_categories` WHERE `Name` = 'Dolphin 8 Pages' LIMIT 1), 0), k.`Key`
FROM (
  SELECT '_bx_pages_analytics_leads' AS `Key`
  UNION ALL SELECT '_bx_pages_analytics_recent_leads'
  UNION ALL SELECT '_bx_pages_analytics_no_leads'
  UNION ALL SELECT '_bx_pages_analytics_lead_page'
  UNION ALL SELECT '_bx_pages_analytics_lead_from'
  UNION ALL SELECT '_bx_pages_analytics_lead_email'
  UNION ALL SELECT '_bx_pages_analytics_lead_message'
  UNION ALL SELECT '_bx_pages_analytics_lead_date'
  UNION ALL SELECT '_bx_pages_ad_stats_title'
  UNION ALL SELECT '_bx_pages_ad_stats_linked'
  UNION ALL SELECT '_bx_pages_ad_stats_active'
  UNION ALL SELECT '_bx_pages_ad_stats_no_ads'
  UNION ALL SELECT '_bx_pages_ad_stats_not_linked'
  UNION ALL SELECT '_bx_pages_ad_stats_dashboard'
  UNION ALL SELECT '_bx_pages_ad_stats_account'
  UNION ALL SELECT '_bx_pages_lead_title'
  UNION ALL SELECT '_bx_pages_lead_intro'
  UNION ALL SELECT '_bx_pages_lead_name'
  UNION ALL SELECT '_bx_pages_lead_email'
  UNION ALL SELECT '_bx_pages_lead_message'
  UNION ALL SELECT '_bx_pages_lead_submit'
  UNION ALL SELECT '_bx_pages_lead_sent'
  UNION ALL SELECT '_bx_pages_lead_err_token'
  UNION ALL SELECT '_bx_pages_lead_err_name'
  UNION ALL SELECT '_bx_pages_lead_err_email'
  UNION ALL SELECT '_bx_pages_lead_err_message'
  UNION ALL SELECT '_bx_pages_lead_err_save'
) k;

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, l.`ID`,
  CASE k.`Key`
    WHEN '_bx_pages_analytics_leads' THEN 'Leads'
    WHEN '_bx_pages_analytics_recent_leads' THEN 'Recent business leads'
    WHEN '_bx_pages_analytics_no_leads' THEN 'No leads yet.'
    WHEN '_bx_pages_analytics_lead_page' THEN 'Page'
    WHEN '_bx_pages_analytics_lead_from' THEN 'From'
    WHEN '_bx_pages_analytics_lead_email' THEN 'Email'
    WHEN '_bx_pages_analytics_lead_message' THEN 'Message'
    WHEN '_bx_pages_analytics_lead_date' THEN 'Date'
    WHEN '_bx_pages_ad_stats_title' THEN 'Ad impressions and clicks'
    WHEN '_bx_pages_ad_stats_linked' THEN 'Your linked FM Ad Server account has {0} impressions and {1} clicks.'
    WHEN '_bx_pages_ad_stats_active' THEN 'Active ads: {0}'
    WHEN '_bx_pages_ad_stats_no_ads' THEN 'Your linked FM Ad Server account has no ad impressions or clicks yet.'
    WHEN '_bx_pages_ad_stats_not_linked' THEN 'Link your Brand Pro profile in the FM Ad Server account page to see ad impressions and clicks here.'
    WHEN '_bx_pages_ad_stats_dashboard' THEN 'Open the ad dashboard'
    WHEN '_bx_pages_ad_stats_account' THEN 'Open the ad account'
    WHEN '_bx_pages_lead_title' THEN 'Contact this business'
    WHEN '_bx_pages_lead_intro' THEN 'Send a message to the owner of this business page.'
    WHEN '_bx_pages_lead_name' THEN 'Your name'
    WHEN '_bx_pages_lead_email' THEN 'Your email'
    WHEN '_bx_pages_lead_message' THEN 'Message'
    WHEN '_bx_pages_lead_submit' THEN 'Send message'
    WHEN '_bx_pages_lead_sent' THEN 'Your message was sent.'
    WHEN '_bx_pages_lead_err_token' THEN 'Please reload the page and try again.'
    WHEN '_bx_pages_lead_err_name' THEN 'Enter your name (up to 100 characters).'
    WHEN '_bx_pages_lead_err_email' THEN 'Enter a valid email address.'
    WHEN '_bx_pages_lead_err_message' THEN 'Enter a message (up to 2000 characters).'
    WHEN '_bx_pages_lead_err_save' THEN 'Your message could not be saved. Please try again.'
  END
FROM `sys_localization_keys` k
JOIN `sys_localization_languages` l ON l.`Name` = 'en'
WHERE k.`Key` IN (
  '_bx_pages_analytics_leads', '_bx_pages_analytics_recent_leads',
  '_bx_pages_analytics_no_leads', '_bx_pages_analytics_lead_page',
  '_bx_pages_analytics_lead_from', '_bx_pages_analytics_lead_email',
  '_bx_pages_analytics_lead_message', '_bx_pages_analytics_lead_date',
  '_bx_pages_ad_stats_title', '_bx_pages_ad_stats_linked',
  '_bx_pages_ad_stats_active', '_bx_pages_ad_stats_no_ads',
  '_bx_pages_ad_stats_not_linked', '_bx_pages_ad_stats_dashboard',
  '_bx_pages_ad_stats_account', '_bx_pages_lead_title',
  '_bx_pages_lead_intro', '_bx_pages_lead_name', '_bx_pages_lead_email',
  '_bx_pages_lead_message', '_bx_pages_lead_submit', '_bx_pages_lead_sent',
  '_bx_pages_lead_err_token', '_bx_pages_lead_err_name',
  '_bx_pages_lead_err_email', '_bx_pages_lead_err_message',
  '_bx_pages_lead_err_save'
);
