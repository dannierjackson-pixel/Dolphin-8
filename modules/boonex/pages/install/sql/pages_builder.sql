-- Pages module: show the business page and the band page in the Page Builder.
-- Run this file one time. It adds the two pages to the "Select page" list and
-- two blocks for each page: the page text on the left, and a right sidebar with
-- an empty HTML block. An admin can put links and advertisements in the HTML
-- block and change the layout in /administration/pageBuilder.php.
--
-- It is safe to run the file again. It never adds the same block two times.
--
-- After the run, open the Page Builder one time, or clear the cache folder,
-- so the site makes the page view cache again.

INSERT IGNORE INTO `sys_page_compose_pages` (`Name`, `Title`, `Order`, `System`) VALUES
('bx_pages_business_view', 'Business Page', 30, 0),
('bx_pages_band_view', 'Band Page', 31, 0);

-- Left column: the page header, the pictures and the text.
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_business_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_band_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view');

-- Right sidebar: an empty HTML block. Put links and advertisements here.
-- The block shows the title "HTML Block" until the admin changes it.
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_business_view', '1140px', 'Simple HTML Block', '_HTML Block', 2, 0, 'Echo', '', 11, 26.3, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view' AND `Column` = 2);

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_band_view', '1140px', 'Simple HTML Block', '_HTML Block', 2, 0, 'Echo', '', 11, 26.3, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view' AND `Column` = 2);

-- An older run made the left column full width. Change it only if nobody
-- changed the page in the Page Builder yet.
UPDATE `sys_page_compose` SET `ColWidth` = 73.7 WHERE `Page` = 'bx_pages_business_view' AND `Column` = 1 AND `ColWidth` = 100;
UPDATE `sys_page_compose` SET `ColWidth` = 73.7 WHERE `Page` = 'bx_pages_band_view' AND `Column` = 1 AND `ColWidth` = 100;
