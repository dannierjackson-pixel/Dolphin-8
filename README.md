# Dolphin 8

Dolphin 8 is Dolphin 7.4.2 changed to run on PHP 8.5.13 It has a phone site, HTML5 chat and no Flash.

Dolphin 7.4.2 is by the BoonEx Group. See `license.txt` and the credit section below.

## What is different from Dolphin 7.4.2

- The code runs on PHP 8.5.13 No PHP 5 code paths and no PHP 8 errors.
- No Flash. The chat, the messenger and the other players use HTML5.
- A phone site. The server finds a phone browser and sends the phone layout.
  Tablets keep the PC layout.
- Per-block device visibility. In Admin -> Page Builder, set each block to show
  on PC, on phone or on both. A block that is off for a device is not built for
  that device.
- A PC/phone preview for the admin. The bar at the bottom left switches the view.
- Two themes for the phone layout: Alt and Uni.
- A user menu in the header of Alt and Uni.
- Evo is likewise responsive, the other two themes were not so at first.
- A clean profile cover with one menu bar. Alt and Uni do not show the second
  menu under the header on a profile page.
- A default profile image and a default cover image for members who have none.
- A rich text editor for the profile description. On the profile edit page a
  member can change the look of the text and add a video from YouTube or Vimeo.
  The profile page shows the result. The editor is TinyMCE, the same editor as
  the blog page.
- The Timeline page (m/wall/) has the TinyMCE editor in the post box. Posts keep
  the text look. The post boxes on the profile page and the home page stay plain.
- The "Sex" and "Looking for" profile fields are removed. Members are not asked
  for them on the join page or the profile edit page.
- The trial and license messages are removed. The admin Login page and the jump
  from the front end to the Dashboard do not ask for a license key. The License
  page in the Admin Panel says that this Pro copy needs no key.

  16/Dec/2026 These are the initial days of testing, above is the vision being strived for,
  of course it is progressing towards that vision incrementally.  Running down and fixing
  errors as they are found or occur.

  As of this date, there have been 6 versions downloaded from the repository to install
  and test.  The process has been towards creating a stable installer although
  much of Dolphin on the inside is progressing nicely.  The latest installer update
  was due to upgrading from PHP 8 to 8.5.13

## Requirements

- PHP 8.0 or newer with MySQLi, GD and mbstring
- MySQL 5.7 or newer, or MariaDB 10.3 or newer
- Apache with mod_rewrite (or the same rules in another web server)

## Install

1. Copy these files to your web server folder.
2. Make `cache/`, `cache_public/`, `tmp/`, `backup/`, `logs/` and `media/` writable.
3. Open `http://your-site/install/` in a browser and follow the steps.
4. Delete the `install/` folder when the install is done.

The files here are not installed. They have no database settings and no site data.

## Database updates

SQL update files for existing sites are in `sql/`. Run them in phpMyAdmin or
the MySQL command line, one file at a time, in the order in the file notes.
Clear the cache after each update. New SQL update files go in `sql/`.

- `sql/update_v8_moderation.sql` - Moderator system membership, reports,
  private profile notes, temporary suspensions and additional staff profiles.
  Fresh installs already include this update.
- `sql/update_v8_firewall.sql` - Firewall and Honeypot Traps under Admin ->
  Settings. Fresh installs already include this update.
- `sql/update_v8_traffic.sql` - Traffic Stats under Admin with daily, monthly
  and yearly charts, visitor locations, CSV export and old-data cleanup. It
  also renames the empty duplicate Builders menu row. Fresh installs already
  include this update.

## Firewall and honeypot

- The firewall is in `firewall/`. It is a GPL derivative of NinjaFirewall.
  Its GPL license is in `firewall/license.txt` and the changes are listed in
  `firewall/NOTICE.txt`.
- The old public installer (`firewall/install.php`) is removed and blocked in
  `.htaccess`. Firewall setup runs from Admin -> Settings -> Firewall.
- Open Admin -> Settings -> Firewall to initialize it, set the administrator
  IP whitelist, and install the `.htaccess` or `.user.ini` loader. Test the
  firewall after installing or removing a loader.
- Open Admin -> Settings -> Honeypot Traps to see probes to decoy paths such
  as `/.env`, `/.git/config`, `/wp-login.php` and `/phpmyadmin`.
- Honeypot logs are in `logs/`. Web access to `logs/` is blocked by
  `logs/.htaccess`.

## Traffic Stats

- The page is at Admin -> Traffic Stats. Public HTML page views are recorded
  on the server as one row per visitor per day. The visitor IP address is not
  stored; rows use a salted SHA-256 hash kept in `cache/traffic-stats.key`.
  Keep `cache/` writable (the hash key and the location source setting are
  stored there).
- Views: 1 Week, 2 Weeks, 3 Weeks, 4 Weeks, a selectable Month/Year view and a
  Year at a glance view. Known bots are excluded by default and can be included
  with the Include bots link.
- Visitor locations: server GeoIP or Cloudflare headers are used when present.
  Otherwise the page asks the free ipwho.is lookup once per hashed IP and
  caches the answer for 30 days. Private and local IPs show as Unknown. US
  states and Canadian provinces are resolved from the region code. If outbound
  HTTPS is blocked on the host, the charts still work and locations stay empty.
- Local GeoIP option: open the Location source box on the Traffic Stats page
  and select Local GeoIP database file. Enter the server path of a MaxMind DB
  (.mmdb) file, such as GeoLite2 Country/City or DB-IP Lite. You can use a full
  path or a path relative to the site folder, for example
  `cache/geodb/GeoLite2-City.mmdb`. Keep the file outside the public site folder
  when possible. In local mode no visitor IP is sent to another server and the
  ipwho.is lookup is not used. If the file is missing or invalid, locations
  show as Unknown and the page shows a warning. The choice is stored in
  `cache/traffic-geoip.conf.php`. No SQL update is needed for this option.
- Retention: data stays until deleted. Use Export CSV to save a copy, then the
  Delete Data Older Than 400 Days button on the page to remove old rows.
- The update SQL renames the empty duplicate Builders menu link to Traffic
  Stats and keeps the real Builders menu and its submenu unchanged.

## Themes

- `templates/tmpl_evo` - the default theme
- `templates/tmpl_alt` - PC and phone layout
- `templates/tmpl_uni` - PC and phone layout, colours from Alt

Alt and Uni use one base template and one phone header file:
`templates/base/css/alt_uni_phone.css`.

## Licence and credit

Dolphin is free software by the BoonEx Group, licensed under Creative Commons
Attribution 3.0. The full text is in `license.txt`.

Dolphin 8 keeps the original copyright notices. Changes to this version are
marked in the files and in the history of this repository.
