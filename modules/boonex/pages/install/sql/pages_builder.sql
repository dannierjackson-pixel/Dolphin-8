-- Pages module: show the business page and the band page in the Page Builder.
-- Run this file one time. It adds the two pages to the "Select page" list and
-- one block with the page header and text, so an admin can add more blocks
-- (for example a sidebar column) in /administration/pageBuilder.php.
--
-- After the run, open the Page Builder one time, or clear the cache folder,
-- so the site makes the page view cache again.

INSERT IGNORE INTO `sys_page_compose_pages` (`Name`, `Title`, `Order`, `System`) VALUES
('bx_pages_business_view', 'Business Page', 30, 0),
('bx_pages_band_view', 'Band Page', 31, 0);

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_business_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 100, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_band_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 100, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view');
