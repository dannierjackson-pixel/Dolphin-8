# Dolphin 8 test files and tools

This branch holds the Dolphin 8 test scripts, test notes, and build/check tools.
It has no Dolphin 8 site files and no passwords or account data.

Main site code: branch `main`.

## Download

- GitHub: open the `testing-tools` branch, then use **Code > Download ZIP**.
- Git: `git clone -b testing-tools https://github.com/dannierjackson-pixel/Dolphin-8.git`

## Contents

### `tests/`

- `test.php` - general test script. Run from the command line. Checks files,
  installer text, database columns, language keys, and key HTTP pages.
- `test-fmadserver.php` - tests for the FM Ad Server module.
- `test-plan.md` - full manual test plan for Dolphin 8.
- `pending-tests.md` - list of fixed items and items that still need tests.
- `webtest.sh` - fetch pages with curl and show status, title, and error text.

Run the general tests from a Dolphin 8 folder:

```bash
php tests/test.php
php tests/test.php --url=http://localhost/dolph8
php tests/test.php --url=https://your-site.example
```

`test.php` stops web requests with HTTP 403. Use the command line only.

### `tools/`

Build and check scripts:

- `makezip.php` - build the release zip with file modes. It expects the site
  source at `../src/Dolphin-v.7.4.2` (run from a workspace that has `src/`).
- `install-test.sh` - drive the web installer over HTTP.
- `smoke.sh`, `smoke-admin.sh` - check pages as guest and as admin.
- `syntaxcheck.php`, `lint-loop.sh`, `staticcheck.php`, `sigcheck.php`,
  `scan.sh`, `check_stream_pattern.php`, `removed.php` - code checks.
- `add_license_header.php`, `add_version_header.php` - header helpers.
- `php-test.ini`, `theme_options.sql` - test settings and SQL.
- `cron-runner/` - small cron runner for XAMPP/Windows and Linux. Edit
  `jobs.example.json` and save it as `jobs.json` for your own paths.
- `site-helpers/` - one-time helper scripts. Copy a script to the Dolphin 8
  site root, run it in the browser or CLI, then delete it from the site.

Copy the `tests/` and `tools/` folders into your Dolphin 8 folder to use them
there. Do not upload these folders to a live site.

## Notes

- The release zip `Dolphin-v7.4.2-php8.zip` is not on this branch. Run
  `php tools/makezip.php` to build it.
- `tools/install-test.sh` and `tools/smoke-admin.sh` use example login values
  (`admin123`) for a new local test site. Change them for your site.
- Test logs, local database probes, and personal screenshots are not included.
