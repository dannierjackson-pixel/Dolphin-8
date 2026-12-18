-- Pages module: show the business page and the band page in the Page Builder.
-- The normal module installer runs the same statements from install.sql.
-- Use this file only to add the pages to an old installation.
-- It is safe to run the file again. It never adds the same block two times.
--
-- After the run, open the Page Builder one time, or clear the cache folder,
-- so the site makes the page view cache again.

SET @iPagesPCPOrder := (SELECT IFNULL(MAX(`Order`), 0) FROM `sys_page_compose_pages`);
INSERT IGNORE INTO `sys_page_compose_pages` (`Name`, `Title`, `Order`, `System`) VALUES
('bx_pages_business_view', '_bx_pages_builder_business', @iPagesPCPOrder + 1, 1),
('bx_pages_band_view', '_bx_pages_builder_band', @iPagesPCPOrder + 2, 1);
UPDATE `sys_page_compose_pages` SET `System` = 1 WHERE `Name` IN ('bx_pages_business_view', 'bx_pages_band_view');

-- Left column: the page header, the pictures and the text.
INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_business_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_business_view');

INSERT INTO `sys_page_compose` (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `MinWidth`, `Cache`)
SELECT 'bx_pages_band_view', '1140px', 'Page header, pictures and text', '_bx_pages_page_block', 1, 0, 'Content', '', 0, 73.7, 'non,memb', 0, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose` WHERE `Page` = 'bx_pages_band_view');

-- Right sidebar: an empty HTML block. Put links and advertisements here.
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
