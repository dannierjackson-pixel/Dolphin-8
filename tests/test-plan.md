# Dolphin 8 - test plan

Date: December 15, 2026. PHP 8.2.12.
Local test copy: `C:\xampp\htdocs\dolph8`, database `dolphin`.
Live copy: `C:\xampp\htdocs\dv8`.
Web host: `https://dolphin-8.freehosting.dev/`.

The goal: find what works and what is still broken after the PHP 8 port.
Test after each code change.

## 1. Install

1. New empty database on local XAMPP.
2. Start from a GitHub download (no `flash/` folder).
3. Run `/install/` from the first page to the last page. No HTTP 500.
4. The Permissions page shows no "Not Exists" rows.
5. Front page loads after install.
6. Admin login works.
7. Repeat on the web host. Delete `install/` after it ends.
8. Check `tmp/error.log`: no new error lines.

## 2. Core pages

Test as a guest and as the admin. Every page must load. No "Something went wrong". No raw `_language_key`.

1. Home, Join, Forgot password, Member page, Edit profile, Profile page, Logout.
2. Browse, Search home, Search results, Categories, Tags, Calendar.
3. About Us, Advice, FAQ, Help, Contact, Privacy, Terms of Use, Tell a friend.
4. `profile_info.php`, `viewFriends.php`, `sitemap.xml`, RSS feeds.
5. Join with a new account. Check the email or activation message.
6. Log in and log out with the new account.
7. Edit profile: save with required fields filled (Full Name, Email, Birthday,
   Description of 20+ characters, Country, City, ZIP). Save must work.
   Check password change, privacy tab, profile photo.
8. Check profile page after the save.

## 3. Module install and tools

1. Dashboard > Modules: install the modules one by one.
2. After an install, use the Recompile Languages button or open the Modules page again.
   Do not refresh a POST result page. The browser "Resubmit the form?" prompt is normal.
3. Install order: Pages, Photos, Timeline, Videos, Files, Groups, Ads, Articles, Chat,
   World Map, ZIP Code Search, Page Access Control, Site Customizer, Profile Customizer.
4. Modules with needs: Sites needs Photos. Messenger and HTML5AV still need Flash files.
5. Check each module list row shows installed and active.

## 4. Modules - pages to open and check

For each module: home page, browse/top/popular/categories/tags, admin page, add item, view item, edit/delete.

1. Articles: home, archive, calendar, categories, featured, popular, tags, top, admin, add and view an article.
2. Chat: home, rules, send a message in a chat room.
3. Files: home, browse all, categories, tags, calendar, albums, upload a file, download it.
4. Groups: home, browse, categories, search, admin, create a group.
5. Photos: home, browse, categories, tags, albums, upload a photo, add a photo to the wall.
6. Timeline (wall): home, profile wall, post text, post a photo, comments, likes.
7. Videos: home, browse, categories, tags, admin.
   Warning: video upload and playback still need the Flash port. Do not use video upload yet.
8. World Map: home page loads, map shows, save a location.
9. ZIP Code Search: admin page, search page.
10. Ads: browse, categories, tags, calendar, add an ad, admin page.
11. Pages module: list the pages, open a page, add/edit a page, check the default pictures.
12. Page Access Control: admin page, check the access lists.
13. Site Customizer and Profile Customizer: open and save.
14. Ads, Groups and Photos default pictures show before a user uploads a picture.

## 5. Admin area

1. Dashboard: all blocks load, no missing pictures.
2. Settings: Basic, Advanced, Antispam, IP Blacklist, Banners, Categories, Privacy, Membership, Profiles.
3. Builders: Page Builder, Bottom Menu, Member Menu, Navigation Menu, Service Menu, Admin Menu.
4. Fields, Pages Blocks visibility, Languages (recompile), Cache, Sitemap, Database tools, Host tools.
5. Templates: theme list, Sky customizer (tile/full/center), Restore Sky, per-theme download.
6. Flash Apps page: shows the "not available" message.
7. Email templates and notify pages open.
8. Admin links do not lead to a 503 page.

## 6. Theme and phone view

1. Desktop: full theme, breadcrumb bar shows.
2. Phone (max width 720 px): breadcrumb bar is hidden.
3. Sky customizer fields belong to the Sky theme only. Other themes do not show them.
4. Page background picture: tile, full and center.
5. Page default pictures follow the active theme folder first, then `templates/dolphin-8/images/`.

## 7. Known limits (GitHub download without `flash/`)

1. Videos upload and playback need `flash/modules/video/...` and `flash/XML.php`. Not moved yet.
2. Sounds upload and playback need `flash/modules/mp3/...`. Not moved yet.
3. HTML5 Audio/Video Player needs `flash/modules/...`. Not moved yet.
4. Messenger needs `flash/` for its XML-RPC server. Not moved yet.
5. Photo Flickr embed needs a Flickr API key in module settings.

## 8. After each change

1. `php -l` on every changed PHP file.
2. Open home, profile, edit profile, Dashboard. No "Something went wrong".
3. Check `tmp/error.log` for new lines.
4. Update this list and `tmp/pending-tests.md`.

## Smoke test result - December 15, 2026

- Local fresh install at `localhost/dolph8`, database `dolphin`. No `flash/` folder.
- Fix commit: 7e61987. Pages tested by HTTP with the admin login and as a guest.
- Logged-in home, profile, edit profile, My Account: 200.
- 33 admin pages: 200 after the Flash Apps page fix.
- Module pages: Articles, Chat, Files, Groups, Photos, Videos, Timeline,
  World Map, ZIP Search, Pages, Page Access Control: 200.
- Ads pages with the `/ads/...` URLs: 10 of 10 return 200.
- Guest pages: 17 of 17 return 200.
- Profile save: valid required fields saved to the database.
  The test values were put back after the test.
- `tmp/error.log`: 541 lines, no new line after the fixes.
- Script: `tmp/webtest.sh`. Full log: `tmp/webtest_all.log`, `tmp/webtest_ads.log`, `tmp/webtest_guest.log`.

Not checked: browser JavaScript, photo upload from the wall, module install clicks,
phone layout, web host install with the new files.
