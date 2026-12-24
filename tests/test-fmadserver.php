<?php
/**
 * Dolphin 8 - FM Ad Server test script.
 *
 * Run from the Dolphin 8 folder:
 *   php tests/test-fmadserver.php
 *   php tests/test-fmadserver.php --url=http://localhost/dolph8
 *
 * What it does:
 * - Checks the FM Ad Server module files that ship with this download.
 * - If the site is installed, starts Dolphin 8 and checks the module row,
 *   database tables, settings and helper functions.
 * - If a site URL is given (or the installed site URL is known), loads the
 *   ad serve endpoint for a valid and a bad zone.
 *
 * It changes no ad data. It is safe to run after each new download.
 *
 * Add new checks with check($name, $condition, $detail).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test from the command line: php tests/test-fmadserver.php\n");
}

$root = realpath(__DIR__ . '/..');
$baseUrl = '';
foreach ($argv as $arg) {
    if (strpos($arg, '--url=') === 0)
        $baseUrl = rtrim(substr($arg, 6), '/');
}

$passed = 0;
$failed = 0;
$skipped = 0;

function check($name, $ok, $detail = '')
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "PASS: $name\n";
    } else {
        $failed++;
        echo "FAIL: $name" . ($detail !== '' ? " ($detail)" : '') . "\n";
    }
}

function skip($name, $why)
{
    global $skipped;
    $skipped++;
    echo "SKIP: $name ($why)\n";
}

function readSource($file, &$error = '')
{
    if (!is_file($file)) {
        $error = 'missing file ' . $file;
        return '';
    }
    $data = file_get_contents($file);
    if ($data === false) {
        $error = 'cannot read ' . $file;
        return '';
    }
    return $data;
}

function httpGet($url)
{
    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'timeout' => 15,
            'ignore_errors' => true,
            'header' => "User-Agent: Dolphin8-Test/1.0\r\n",
        ),
    ));
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m))
        $status = (int)$m[1];
    return array('status' => $status, 'body' => $body === false ? '' : $body);
}

echo "Dolphin 8 FM Ad Server tests\n";
echo "Root: $root\n\n";

// ---------------------------------------------------------------------------
// 1. Module files in this download.
// ---------------------------------------------------------------------------

$moduleDir = $root . '/modules/boonex/fmadserver';
check('FM Ad Server module folder exists', is_dir($moduleDir));

$files = array(
    'request.php',
    'classes/BxFmadserverConfig.php',
    'classes/BxFmadserverCron.php',
    'classes/BxFmadserverDb.php',
    'classes/BxFmadserverLib.php',
    'classes/BxFmadserverModule.php',
    'classes/BxFmadserverTemplate.php',
    'classes/pages/serve-ad.php',
    'classes/pages/click-ad.php',
    'classes/pages/admin-overview.php',
    'classes/pages/admin-ads.php',
    'classes/pages/admin-users.php',
    'classes/pages/admin-pricing.php',
    'classes/pages/dashboard.php',
    'classes/pages/create-ad.php',
    'install/installer.php',
    'install/sql/install.sql',
    'js/ad-slot.js',
);
foreach ($files as $file)
    check("module file exists: $file", is_file($moduleDir . '/' . $file));

$err = '';
$lib = readSource($moduleDir . '/classes/BxFmadserverLib.php', $err);

check('ad slot script switches to the mobile zone', strpos(readSource($moduleDir . '/js/ad-slot.js'), 'data-mobile-zone') !== false, $err);
check('article ad uses desktop articles zone and mobile zone',
    strpos($lib, 'data-desktop-zone="articles" data-mobile-zone="mobile"') !== false);
check('article ad source uses the articles zone', strpos($lib, "fmads_url('serveAd', array('zone' => 'articles'))") !== false);

// ---------------------------------------------------------------------------
// 2. Installed site checks.
// ---------------------------------------------------------------------------

$pdo = null;
$moduleInstalled = false;
if (!is_file($root . '/inc/header.inc.php')) {
    skip('installed site checks', 'inc/header.inc.php not found; this is an uninstalled download');
} else {
    $bootError = '';
    chdir($root);
    try {
        require_once 'inc/header.inc.php';
        $pdo = $GLOBALS['MySQL']->getLink();
    } catch (Throwable $e) {
        $bootError = $e->getMessage();
    }
    check('Dolphin 8 starts', $pdo instanceof PDO, $bootError);
}

if ($pdo instanceof PDO) {
    $stmt = $pdo->query("SELECT `path`, `db_prefix` FROM `sys_modules` WHERE `uri` = 'fmadserver'");
    $module = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    $moduleInstalled = (bool)$module;
    check('FM Ad Server is installed in sys_modules', $moduleInstalled);

    if ($moduleInstalled) {
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN, 0);
        $wantTables = array('users', 'ads', 'ad_events', 'ad_daily_stats', 'ad_alerts',
            'user_alerts', 'auto_reload_log', 'wallet_transactions', 'payment_checkouts',
            'settings', 'ad_stats');
        foreach ($wantTables as $short)
            check("table exists: bx_fmadserver_$short", in_array('bx_fmadserver_' . $short, $tables, true));

        $adsColumns = $pdo->query('SHOW COLUMNS FROM `bx_fmadserver_ads`')->fetchAll(PDO::FETCH_COLUMN, 0);
        foreach (array('owner_user_id', 'zone', 'ad_type', 'image_path', 'video_path', 'daily_budget_cents',
                         'total_budget_cents', 'expires_at', 'status', 'pause_reason') as $col)
            check("ads column exists: $col", in_array($col, $adsColumns, true));

        $settings = $pdo->query('SELECT `setting_key` FROM `bx_fmadserver_settings`')->fetchAll(PDO::FETCH_COLUMN, 0);
        foreach (array('free_impressions', 'cpc_cents', 'cpm_cents', 'video_cpc_cents', 'video_cpm_cents',
                         'brand_pro_discount_percent', 'brand_pro_monthly_credit_cents',
                         'low_budget_alert_percent', 'expiry_alert_days', 'wallet_low_alert_cents') as $key)
            check("setting exists: $key", in_array($key, $settings, true));

        if ($err === '') {
            require_once BX_DIRECTORY_PATH_MODULES . 'boonex/fmadserver/classes/BxFmadserverLib.php';

            check('fmads_zones helper exists', function_exists('fmads_zones'));
            check('fmads_pricing helper exists', function_exists('fmads_pricing'));
            check('fmads_ad_rates helper exists', function_exists('fmads_ad_rates'));

            if (function_exists('fmads_zones'))
                check('ad zones are main, mobile, articles, sidebar, video',
                    fmads_zones() === array('main', 'mobile', 'articles', 'sidebar', 'video'));

            if (function_exists('fmads_dollars'))
                check('fmads_dollars formats cents', fmads_dollars(1234) === '12.34', fmads_dollars(1234));

            if (function_exists('fmads_h'))
                check('fmads_h escapes HTML', fmads_h('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;', fmads_h('<b>"x"</b>'));

            if (function_exists('fmads_pricing')) {
                $pricing = fmads_pricing($pdo);
                $keys = array('cpc_cents', 'cpm_cents', 'video_cpc_cents', 'video_cpm_cents',
                    'free_impressions', 'brand_pro_discount_percent', 'brand_pro_monthly_credit_cents',
                    'low_budget_alert_percent', 'expiry_alert_days', 'wallet_low_alert_cents');
                $missing = array_diff($keys, array_keys($pricing));
                check('pricing returns all keys', empty($missing), 'missing ' . implode(', ', $missing));
                check('free impressions is a whole number', is_int($pricing['free_impressions']) && $pricing['free_impressions'] >= 0);
            }

            if (function_exists('fmads_ad_rates')) {
                $rates = fmads_ad_rates(array('cpc_cents' => 10, 'cpm_cents' => 100,
                    'video_cpc_cents' => 20, 'video_cpm_cents' => 200), 'image', false);
                check('image ad rates use image prices', (int)$rates['cpc_cents'] === 10 && (int)$rates['cpm_cents'] === 100);
            }
        } else {
            skip('module helper checks', $err);
        }
    }
}

// ---------------------------------------------------------------------------
// 3. HTTP checks.
// ---------------------------------------------------------------------------

if ($baseUrl === '' && defined('BX_DOL_URL_ROOT'))
    $baseUrl = rtrim(BX_DOL_URL_ROOT, '/');

if ($baseUrl === '' || !$moduleInstalled) {
    skip('HTTP checks', $baseUrl === '' ? 'no site URL; pass --url=http://your-site/' : 'module not installed');
} else {
    $res = httpGet($baseUrl . '/modules/?r=fmadserver/serveAd&zone=bogus');
    check('serveAd rejects an unknown zone (status 400)', $res['status'] === 400, 'status ' . $res['status']);

    $res = httpGet($baseUrl . '/modules/?r=fmadserver/serveAd&zone=main');
    check('serveAd answers for the main zone (200 or 204)',
        in_array($res['status'], array(200, 204), true) &&
        !preg_match('/Something went wrong|Service temporarily unavailable|Fatal error|Parse error|Uncaught [A-Za-z]+/i', $res['body']),
        'status ' . $res['status']);

    $res = httpGet($baseUrl . '/modules/?r=fmadserver/');
    check('ad server home answers (200 or redirect)',
        in_array($res['status'], array(200, 301, 302), true), 'status ' . $res['status']);
}

echo "\nResult: $passed passed, $failed failed, $skipped skipped\n";
exit($failed > 0 ? 1 : 0);
