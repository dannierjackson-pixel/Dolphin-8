# Dolphin 8 - things to test

Last update: December 15, 2026.
Live site: C:\xampp\htdocs\dv8. PHP 8.2.12.
Full test plan: tmp/test-plan.md.

## Test now (December 15 - second fix)

1. Copy the new files to your test site and log in. Open the Dashboard, then the Home page.
   Home must load. It must not show a white screen or "Something went wrong".
   - Cause: the Messenger app called an old Flash function (`rayGetSettingValue`) on every page for logged-in members.
   - Fix: `modules/boonex/messenger/classes/BxMsgModule.php` no longer calls Flash code.
2. Messenger and Whiteboard (`/m/messenger/`, `/m/board/`) show: "... is not available in Dolphin 8. The old Flash server is removed."
   - These two apps need the old Flash server. They cannot work in Dolphin 8.
   - The old "Video Chat" links are hidden in the Simple Messenger and Friends pages.
3. OAuth2 Server auth page (`/m/oauth2/auth/`): loads, no 503 error.
   - Fix: `plugins/OAuth2/Server.php` used `count(null)` which is an error in PHP 8.
4. Do not install or use Videos, Sounds and HTML5 Audio/Video Player yet. They still need files from the removed `flash/` folder.

### Apps check (local test copy, December 15)

Works (page and admin page load, no errors in `tmp/error.log`):

- Timeline (`/m/wall/`, admin `/modules/?r=wall/admin/`)
- Articles (`/m/articles/`, admin `/modules/?r=articles/admin/`)
- Blog (`/blogs/`, `/blogs/my_page/add/`, admin `/modules/boonex/blogs/post_mod_blog.php`)
- Files (`/m/files/`, `/m/files/browse/`, `/m/files/albums/`, admin `/modules/?r=files/administration`)
- Chat (`/m/chat/`)
- Photos (`/m/photos/`, admin `/modules/?r=photos/administration`) - upload not tested by HTTP.
- Ads (`/ads/`, `/ads/my_page/`, `/ads/my_page/add/`, admin `/modules/boonex/ads/post_mod_ads.php`)
- Events (`/m/events/`, `/m/events/add/`, `/m/events/calendar/`, admin `/modules/?r=events/administration/`)
- Feedback (`/m/feedback/`, admin `/modules/?r=feedback/admin/`)
- News (`/m/news/`, admin `/modules/?r=news/admin/`)
- OAuth2 Server (admin `/modules/?r=oauth2/administration/`, auth `/m/oauth2/auth/` 200, API without token 401, token POST only)
- Custom RSS (admin `/modules/boonex/custom_rss/post_mod_crss.php` 200). Front block returns empty when no member ID or no feed is set. Setting `enable_crss_module` is `on`.
- Dolphin connect (admin `/modules/?r=dolphcon/administration/` 200). Login start redirects to the remote Dolphin site saved in its settings. Needs a second Dolphin 8 site, OAuth2 client ID, secret and URL.

Does not work (needs the old Flash server):

- Messenger (`/m/messenger/`) - video chat. Shows the unavailable message.
- Whiteboard (`/m/board/`) - shows the unavailable message.
- Videos, Sounds, HTML5 Audio/Video Player - not installed on this test copy. Upload and playback still call removed `flash/` functions and paths. Port pending.

Needs outside accounts or servers (not tested):

- Dolphin connect (second Dolphin site with OAuth2)
- Facebook connect (Facebook app ID and secret)
- Google Search (Google keys)
- PayPal PayFlow / Payment / Store (PayPal account)
- SMTP Mailer (SMTP server)
- World Map uses OpenStreetMap tiles from the internet.

Not installed on this test copy, so not tested now: Avatar, Desktop, Forum, Groups, Membership, Page Access Control, Pages, Poll, Profile Customizer, Profiler, Quotes, Russian Language, Shoutbox, Simple Messenger, Site Customizer, Sites, Spy, Store.

Commit 3f10273 pushed to GitHub. Zip: 4357 files, 32753550 bytes, copied to `C:\xampp\htdocs\dv8`.

## Test now (December 15)

1. Copy the new files to your test site on the host (or GitHub download) and log in.
2. Home page after login must load. No "Something went wrong".
   - Fix: Photo, Video and Sound uploaders asked for old Flash files at load time.
     The files are not in Dolphin 8. The uploaders now load without them.
3. Profile page after login must load. No "Something went wrong". Same fix.
4. Dashboard > Flash Apps (`administration/flash.php`): shows a message that Flash Apps are not available.
   - Fix: the page called an old Flash function.
5. Edit Profile (`/pedit.php?ID=1`): fill Full Name, Email, Birthday, Description (20+ characters),
   Country, City and ZIP. Click Save. The form must save and show "Save profile successful".
   - Note: empty required fields show red errors. An empty Birthday shows "You cannot join the site if you are older than 75 years".
     This is the old Dolphin check. Enter a real birthday and the message goes away.
6. Module install: after an install, click Recompile Languages. Do not refresh the result page.
   The browser "Resubmit the form?" prompt is normal for a POST form.
7. Photo upload from the wall: try one photo. (Not checked yet.)
8. Videos and Sounds upload and playback: still not moved off `flash/`. Do not test uploads yet.
   - The Video and Sound module home pages load. A video or sound upload or view will fail.
9. Run the pages in tmp/test-plan.md by hand in the browser: forms, uploads, JS popups.

## Test now (December 14 work)

1. Phone view: the "Home > page" bar above the footer is gone. Desktop still shows it.
   - Change: templates/base/css/general_phone.css, rule hidden at max width 720px.
2. Business page "Dolphin 8": default profile picture and default cover show.
   - It has no own pictures.
3. Business page list (browse/business): default profile picture shows.
4. Band page "Super Starship": own uploaded pictures still show. No defaults.
5. Add page form: preview of the two default pictures shows on the form.
   - Admin has one business page now. Use a band page, or another member.
6. Dashboard > Modules: "Chat+" is gone. Only "Chat" shows.
   - Change: module folder deleted from site and GitHub.
7. Sky theme customizer: background image tile / full / center; Theme list; Restore Sky theme; per-theme download.
8. Dashboard > Templates > Add: theme guide link and the upload rules box show.
9. Templates > Settings: theme fields show only for Sky.

## Test on the web host (install page)

1. Upload the new zip to dolphin-8.freehosting.dev and open `/install/`.
2. The Permissions page must not show a "Flash Directories" or "Flash Files" heading.
3. It must not ask for `flash/modules/...` paths or `media/moxie/...` paths.
4. The Permissions page must show no "Not Exists" rows now. `media/images/classifieds` has a `.htaccess` file, and `sitemap.xml` has content.
5. Continue to the end of the install. No HTTP 500 at the Permissions Reversal page (Next) or the last page.
   - Fix: the generated `inc/header.inc.php` no longer loads files from `flash/modules/global/inc/`.
6. Open the site front page after install. It must load.
   - Fix: the fresh database has no `flash_integration` injection.
7. Clear the browser or site cache if the old `sys_injections.inc` cache file is still on the host.
8. The GitHub download has no `flash/` folder. Videos, Sounds, HTML5 player and Messenger still need files from `flash/`. Do not enable those modules from a GitHub install until this is fixed.

## Test after (needs review)

10. Apps review: each app, kept or removed, and which need a remote server.
11. Default page block visibility: list of the defaults.
    - Setting exists: Dashboard > Builders > Pages Blocks, "Visible" = non-members / members / both.
12. Sites module: an "access denied" message shows text, not a raw key.
13. Sounds module: an embed error shows "Embedding failed", not a raw key.
14. Articles module and Blog: normal pages, no raw keys.
15. Database v8: uploader switchers (HTML5, record, embed) in admin settings.
16. World Map page and ZIP code search: still work.

## Checked by HTTP (December 15)

- Local fresh install at `localhost/dolph8` (GitHub download, no `flash/`, database `dolphin`).
- Home page, profile page, edit profile and My Account: 200. No "Something went wrong".
  - Cause: Photo, Video and Sound uploaders asked for old Flash `inc/` files at load time.
  - Files changed: `modules/boonex/photos/classes/BxPhotosUploader.php`, `modules/boonex/videos/classes/BxVideosUploader.php`, `modules/boonex/sounds/classes/BxSoundsUploader.php`.
- Profile save (`pedit.php?ID=1`): valid data saved. Blank required fields show field errors.
  - The Birthday error for `0000-00-00` says "older than 75 years". Old Dolphin validation text.
- Dashboard > Flash Apps (`administration/flash.php`): now shows "Flash apps are not available in Dolphin 8".
- Admin pages (33), module pages (Articles, Chat, Files, Groups, Photos, Videos, Timeline, World Map, ZIP Search, Pages, Page Access Control) and 10 Ads pages (`/ads/...`): all 200.
- Guest pages (17): all 200.
- Expected non-200: `join.php` 302 when logged in; `member_privacy.php` and `viewPage.php` 404 without an ID; `/m/ads/...` is not a route (Ads uses `/ads/...`).
- `tmp/error.log`: 541 lines, no new lines after the fixes.
- Commit 7e61987 pushed to GitHub. Zip: 4357 files, 32754198 bytes, copied to `C:\xampp\htdocs\dv8`.

## Done and checked by HTTP (12:20-13:00)

- 20 missing language keys added. Language file has 4159 keys.
- `_tags_home` key removed from database and master language file.
- Sites key typo fixed: `_bx_sites_msg_access_denied`.
- Default pictures on page view and edit: checked for business page ID 6.
- Modules admin page: 200, no "Chat+".
- Homepage 200 after language rebuild.
- Database upgraded to v8. Backup: tmp/db_before_v8.sql.
- Commit f7c11d4 pushed. Zip: 4355 files, 32754012 bytes.
- Commit ed8e1d2 pushed: Flash rows removed from the install permission checks.
- GitHub install test: copy without `flash/`, all install steps 200, front page 200, admin 200.

## Done and checked by HTTP (December 15 - third fix)

- Site Customizer and Profile Customizer install now work.
  - Cause: the empty `data/images` folders were not in the GitHub download, so the installer asked for FTP.
  - Fix: `inc/classes/BxDolInstaller.php` now makes a missing writable folder.
  - Fix: added `index.html` files so empty module folders stay in GitHub and the zip (avatar, desktop, forum, sites, sounds, videos, paypal_payflow, smtpmailer, site_customize, profile_customize).
  - Fix: Site Customizer now shows on the Sky theme (`BxSctrConfig::isEnabled()` includes `sky`).
- Local test (DB `dolphin`): both modules installed with "Done". No new error log lines.
- Home page 200 (102562 bytes) now shows the Site Customizer block and menu. Admin pages 200. Profile page 200 with the Profile Customizer block and Customize button.
- `/m/site_customize/customizepage/themes`: 200. `/m/profile_customize/customizepage/background`: 200.

- Commit 4b3ec50 pushed. Zip: 4372 files, 32757272 bytes, copied to `C:
mpp\htdocs\dv8`.

## Done and checked by HTTP (December 15 - Simple Messenger fixes and old Messenger removed)

- Simple Messenger fixes:
  - `js/messenger_core.js`: read the typed text with `.val()`, not `.attr("value")`. Update the status icon class, not `src`.
  - `classes/BxSimpleMessengerModule.php`: fixed swapped `closeChatWindow()` arguments. Check the `use simple messenger` permission in `send_message`. `get_status` returns the icon class.
  - `templates/base/chat_block.html`: fixed `javasript:` typo.
  - `install/sql/install.sql`: add missing NOT NULL fields for `sys_objects_actions` and `sys_objects_charts` (works in strict MySQL mode). Use `{evalResult}` caption and Order 12.
  - `install/sql/uninstall.sql`: match the action by `Eval`.
  - Added language key `_simple_messenger_access_denied` (en, ru).
- Removed the old Messenger module from repo, `dolph8` and `dv8`.
  - Local test DB `dolphin`: uninstalled Messenger and Simple Messenger via admin, then installed Simple Messenger again. Old Messenger rows, injection, action, ACL and language keys are gone.
  - `desktop/install/config.php`: removed the old Messenger dependency.
- Local test (DB `dolphin`): Simple Messenger installed with "Done". Action row: icon `comments-o`, order 12. Chart `type`/`options` set. New language key in DB.
- Strict-mode test of both fixed INSERTs: OK.
- Pages 200: home, member, profile, edit profile, privacy page, `get_status/1`, `get_chat_box/1`. No new error log lines.
- Home page JS bundle contains `.val()` fix and no `javasript:void`.

- Note: on an existing site, clear the site cache after copy so the JS bundle gets the new Simple Messenger script.
- Commit d46b2d2 pushed. Zip: 4352 files, 32743649 bytes, copied to `C:
mpp\htdocs\dv8`.
- Forum fixes: commit 926e031 pushed, zip rebuilt and copied to dv8.
- Responsive video iframe wrapper added (utils + CSS + modules). Tested helper with YouTube, Vimeo, Rumble, Bitchute, Banned Video, TikTok, Facebook, untrusted iframe and existing wrapper. CSS bundle contains .video-container.
- Pages module update (December 16):
  - Business and Band page view now shows the text in a solid light "About The Page" card.
  - Added a TinyMCE timeline on page view. Owner or admin can post. New posts wrap trusted video iframes.
  - Added Follow/Unfollow button, follower count, and email notice to followers on each new post.
  - Profile Description (html_area) now wraps trusted video iframes in the Description block.
  - Local test DB `dolphin`: new table `bx_pages_posts`, subscription type and email template added. Language compiled in `dolph8`.
  - Tested HTTP 200 page view, follow label change with test entry, post insert with YouTube iframe -> `.video-container`, follower email queued with page link and post text. Test rows deleted.
  - Existing sites: run updated `modules/boonex/pages/install/sql/manual_install.sql` and compile language again.
- Installer fixes (December 16):
  - Commit 1fa1a71 pushed: Permissions buttons now use native form submit, so they do not need jQuery. Fixed PHP 8 warning in `BxDolIO`. Added `tmp/index.html` placeholder and `.gitignore` exception so GitHub includes `tmp/`.
  - Restored missing `plugins`, `templates`, `periodic`, `xmlrpc` folders in local `dolph8` from the same GitHub commit.
  - User added new installer logo `install/images/Dolphin-Installation-logo.png` (576 x 300 PNG) and changed the StartInstall image in `install/index.php` to `./images/Dolphin-Installation-logo.png`. Saved in repo (commit 28f10fd).
- PHP 8.5.13 update (December 16):
  - Fixed installer `E_STRICT` deprecation in `install/index.php` and updated supported PHP text to 8.0 - 8.5.
  - Replaced all non-canonical casts `(boolean)`, `(integer)`, `(double)` with `(bool)`, `(int)`, `(float)` in code.
  - Replaced all backtick shell commands with `shell_exec()` in `BxDolAdminTools.php`.
  - Replaced deprecated `PDO::MYSQL_ATTR_INIT_COMMAND` with a PHP 8.5 `Pdo\Mysql::ATTR_INIT_COMMAND` check that keeps the old constant fallback for older PHP.
  - Tested local `dolph8` installer GET, Permissions, Paths, Database, and Config pages: HTTP 200, no PHP warnings or deprecations. Did not run step 4 or write the database.
- Pages feed and DNS blocklist (December 16):
  - New page timeline post now makes a Timeline event and shows in the home page timeline for page followers, the page owner and admins. Guests and non-followers do not see it.
  - New template `modules/boonex/pages/templates/base/wall_post.html` and styles in `pages.css`.
  - Pages installer now registers the Timeline handler. Live sites must run `modules/boonex/pages/install/sql/manual_install.sql` and clear the site cache.
  - Admin > Anti-Spam > DNS Blocklists: form action fixed (admin URL was missing). Each rule row now shows Enabled (green) or Disabled (red), and Activate/Deactivate/Delete show a result message.
  - Checked local `dolph8` with HTTP: new page post appears on home timeline for follower and not for guest; page view 200; DNS page 200 with status labels; deactivate changes rule 1 to Disabled and activate restores it. Test post and Timeline event removed after the check.
- Admin Dashboard Initial Steps (December 16):
  - Replaced the permanent "Don't show it anymore" action with a local toggle. The section always loads, the button says "Close this Section", and after closing it says "Open Section".
  - Removed the old `hide_admin_help` POST handler. Checked `dolph8` dashboard HTTP 200: both labels and toggle script are in the page, no raw keys or PHP errors, and POST `hide_admin_help=1` does not change `sys_show_admin_help`.
  - Added `_adm_txt_dashboard_help_close` and `_adm_txt_dashboard_help_open` to `install/langs/lang-en.php` and `lang-ru.php`; added the keys to the `dolph8` database for the local test.
