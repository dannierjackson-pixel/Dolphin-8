-- Show the Membership Join level selector to members too.
-- Without this, logged-in members see an empty join page.
-- After running, clear the cache from Admin -> Tools -> Cache (or clear cache/).

UPDATE `sys_page_compose`
SET `Visible` = 'non,memb'
WHERE `Page` = 'bx_mbp_join' AND `Func` = 'Select';
