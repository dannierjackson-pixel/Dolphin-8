-- Update for Dolphin 7.4.2: PC / phone visibility of the page blocks.
-- Run this once on an existing install. Fresh installs get the column from v74.sql.
--
-- After the update, open Admin -> Page Builder, open a page and move one block.
-- That rebuilds the page cache. Or delete the cache files named db_sys_page_compose.inc_*.php.

ALTER TABLE `sys_page_compose`
    ADD COLUMN `VisibleDevices` SET('pc','phone') NOT NULL DEFAULT 'pc,phone' AFTER `Visible`;
