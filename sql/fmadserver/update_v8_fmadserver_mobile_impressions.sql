-- FM Ad Server mobile impression fix.
-- Responsive main and articles iframes use data-ad-src instead of src.
-- The switch script sets src after it picks the desktop or mobile zone.
-- This stops narrow screens from requesting the main zone first and
-- recording a main impression before the swap.

UPDATE `sys_page_compose`
SET `Content` = REPLACE(
    REPLACE(`Content`, '<iframe src="', '<iframe data-ad-src="'),
    'r=fmadserver/serveAd&zone=main"',
    'r=fmadserver/serveAd&zone=main" data-desktop-zone="main" data-mobile-zone="mobile"'
)
WHERE `Content` LIKE '%<iframe src="%r=fmadserver/serveAd&zone=main%'
  AND `Content` NOT LIKE '%data-ad-src=%';

UPDATE `bx_blogs_posts`
SET `PostText` = REPLACE(
    REPLACE(`PostText`, '<iframe src="', '<iframe data-ad-src="'),
    'r=fmadserver/serveAd&zone=articles"',
    'r=fmadserver/serveAd&zone=articles" data-desktop-zone="articles" data-mobile-zone="mobile"'
)
WHERE `PostText` LIKE '%<iframe src="%r=fmadserver/serveAd&zone=articles%'
  AND `PostText` NOT LIKE '%data-ad-src=%';
