<?php
/**
 * Dolphin 8 - General test script.
 *
 * Run from the Dolphin 8 folder:
 *   php tests/test.php
 *   php tests/test.php --url=http://localhost/dolph8
 *
 * What it does:
 * - Checks the files and install SQL that ship with this download.
 * - If the site is installed, starts Dolphin 8, checks the database
 *   columns and language keys used by member.php and admin profiles.php.
 * - If a site URL is given (or the installed site URL is known), loads
 *   key pages over HTTP and checks that none returns a 503 error.
 *
 * It changes no data. It is safe to run after each new download.
 *
 * Add new checks with check($name, $condition, $detail).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test from the command line: php tests/test.php\n");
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

function hasPhpError($body)
{
    return (bool)preg_match('/Something went wrong|Service temporarily unavailable|Fatal error|Parse error|Uncaught [A-Za-z]+/i', $body);
}

echo "Dolphin 8 general tests\n";
echo "Root: $root\n\n";

// ---------------------------------------------------------------------------
// 1. Files in this download.
// ---------------------------------------------------------------------------

check('PHP 8.0 or newer', version_compare(PHP_VERSION, '8.0.0', '>='), PHP_VERSION);

foreach (array('inc', 'administration', 'modules/boonex', 'templates', 'plugins') as $dir)
    check("folder exists: $dir", is_dir($root . '/' . $dir));

foreach (array('index.php', 'member.php', 'profile.php', 'join.php', 'administration/profiles.php') as $file)
    check("file exists: $file", is_file($root . '/' . $file));

// SQL update files for existing sites live in sql/, not in the site root.
// Put each new SQL update file in sql/ and add a setup note here when the
// update needs one. Run the update on a test site and clear the cache.
check('SQL update folder exists: sql', is_dir($root . '/sql'));
$rootSqlFiles = glob($root . '/*.sql');
check('no SQL update files in the site root', empty($rootSqlFiles),
    implode(', ', array_map('basename', (array)$rootSqlFiles)));
check('SQL update folder has update files', count((array)glob($root . '/sql/*.sql')) > 0);

// ---------------------------------------------------------------------------
// 2. Install page text and fresh install SQL.
// The install folder is often removed from a live site.
// ---------------------------------------------------------------------------

if (!is_dir($root . '/install')) {
    skip('install files checks', 'install folder was removed from this site');
} else {
    check('folder exists: install', true);
    check('file exists: install/index.php', is_file($root . '/install/index.php'));

    $err = '';
    $installPage = readSource($root . '/install/index.php', $err);
    check('install page loads developer name', strpos($installPage, 'Dolphin 8 by Dannie Ray Jackson') !== false, $err);
    check('install page shows Dolphin 8 Phoenix', strpos($installPage, 'Dolphin 8 Phoenix') !== false);

    $err = '';
    $installSql = readSource($root . '/install/sql/v74.sql', $err);
    check('fresh install SQL exists', $installSql !== '', $err);

    $profilesSql = '';
    if (preg_match('/CREATE TABLE `Profiles` \((.*?)\) ENGINE/s', $installSql, $match))
        $profilesSql = $match[1];
    check('fresh install Profiles has SignupIP column', strpos($profilesSql, '`SignupIP`') !== false);
    check('fresh install Profiles has LastLoginIP column', strpos($profilesSql, '`LastLoginIP`') !== false);
    check('fresh install SQL adds SignupIP profile field', (bool)preg_match("/INSERT INTO `sys_profile_fields` VALUES \(\d+,'SignupIP'/", $installSql));
    check('fresh install SQL adds LastLoginIP profile field', (bool)preg_match("/INSERT INTO `sys_profile_fields` VALUES \(\d+,'LastLoginIP'/", $installSql));

    check('fresh install SQL has no member profiles', !preg_match('/INSERT INTO `Profiles`/i', $installSql));
    check('installer creates admin from submitted username and password',
        strpos($installPage, '$_REQUEST[\'admin_username\']') !== false &&
        strpos($installPage, '$_REQUEST[\'admin_password\']') !== false &&
        strpos($installPage, '(`NickName`, `Email`, `Password`, `Salt`, `Status`, `Role`, `DateReg`)') !== false &&
        strpos($installPage, '[$sAdminNameDB, $sSiteEmail, $sAdminPasswordDB, $sSaltDB') !== false);

    // Test setup for the installer HTTPS URL check:
    // 1. Upload Dolphin 8 and open the installer through HTTPS, for example:
    //    https://your-site.example/install/
    // 2. On the Paths Check step, confirm the Site URL field starts with https://.
    // 3. Confirm the page shows the note: "The Site URL must begin with https:// when your site runs on HTTPS."
    // 4. Enter an http:// URL and continue. The installer must change it to https://
    //    before it writes inc/header.inc.php.
    // 5. After install, confirm inc/header.inc.php has $site['url'] = "https://...";
    // 6. Run: php tests/test.php --url=https://your-site.example
    // Local http installs such as http://localhost/dolph8 keep the http:// URL.
    check('installer detects HTTPS and defaults to an HTTPS site URL',
        strpos($installPage, 'function installRequestIsHttps()') !== false &&
        strpos($installPage, '$sScheme = installRequestIsHttps() ? \'https\' : \'http\';') !== false);
    check('installer upgrades an http site URL to https on HTTPS requests',
        strpos($installPage, '0 === stripos($_POST[\'site_url\'], \'http://\')') !== false &&
        strpos($installPage, '$_POST[\'site_url\'] = \'https://\' . substr($_POST[\'site_url\'], 7);') !== false);
    check('installer checks that the site URL begins with https on HTTPS requests',
        strpos($installPage, "installRequestIsHttps() && 0 !== stripos(\$arg0, 'https://')") !== false);
    check('installer shows a note about the https site URL',
        strpos($installPage, 'The Site URL must begin with https:// when your site runs on HTTPS.') !== false);

    $err = '';
    $langEn = readSource($root . '/install/langs/lang-en.php', $err);
    check('language file has SignupIP label', strpos($langEn, '_FieldCaption_SignupIP_View') !== false, $err);
    check('language file has LastLoginIP label', strpos($langEn, '_FieldCaption_LastLoginIP_View') !== false);
    check('language file has member login error', strpos($langEn, '_MEMBER_LOGIN_ERR') !== false);
}

// ---------------------------------------------------------------------------
// Installer and profile thumbnail fixes.
// ---------------------------------------------------------------------------

$err = '';
$installerSrc = readSource($root . '/inc/classes/BxDolInstaller.php', $err);
check('installer SQL keeps line breaks between lines',
    strpos($installerSrc, '$sQuery .= $sStr . "\\n";') !== false, $err);
check('installer SQL does not skip a line that contains only 0',
    strpos($installerSrc, 'if($sStr === \'\' ||') !== false &&
    strpos($installerSrc, 'if(empty($sStr)') === false, $err);

// Test setup for the module install SQL line with value 0:
// 1. Update inc/classes/BxDolInstaller.php from this download.
// 2. In Admin -> Modules, install Membership (one module at a time).
// 3. Confirm the install ends without "Installation of: Membership Failed".
// 4. Run: SELECT * FROM sys_email_templates WHERE Name = 't_BrandProExpire';
//    It must return one row with LangID 0.
// 5. If an earlier install failed partway, run the Membership install again.
//    The install SQL now keeps existing rows and adds only the missing ones.
check('installer member menu recompile rebuilds cache when delete fails',
    strpos($installerSrc, 'createMemberMenuCache();') !== false &&
    strpos($installerSrc, 'if (!$bResult) {') !== false, $err);

$err = '';
$cacheFileSrc = readSource($root . '/inc/classes/BxDolCacheFile.php', $err);
check('cache file delete falls back when unlink fails',
    strpos($cacheFileSrc, "file_put_contents(\$sFile, '<?php \$mixedData=null; ?>')") !== false, $err);

$err = '';
$memberInfoSrc = readSource($root . '/inc/classes/BxDolMemberInfo.php', $err);
check('avatar fields use the default profile image when avatar module is missing',
    substr_count($memberInfoSrc, '!@include_once (BX_DIRECTORY_PATH_MODULES . \'boonex/avatar/include.php\'))') === 3 &&
    substr_count($memberInfoSrc, "getDefaultProfileThumbUrl();") >= 6, $err);

$err = '';
$mainInstallSrc = readSource($root . '/install/index.php', $err);
check('main install SQL keeps line breaks between lines',
    $mainInstallSrc === '' || strpos($mainInstallSrc, '$s_sql .= $s . "\\n";') !== false, $err);

$err = '';
$membershipSql = readSource($root . '/modules/boonex/membership/install/sql/install.sql', $err);
check('membership install SQL adds the Brand Pro email template with LangID 0',
    $membershipSql !== '' && preg_match("/'t_BrandProExpire'.*?'Brand Pro renewal reminder',\\s*0\\s*FROM DUAL/s", $membershipSql) === 1, $err);
check('membership install SQL can run again after a failed install',
    $membershipSql !== '' &&
    strpos($membershipSql, 'INSERT IGNORE INTO `sys_options`') !== false &&
    strpos($membershipSql, 'WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_top`') !== false &&
    strpos($membershipSql, 'WHERE NOT EXISTS (SELECT 1 FROM `sys_page_compose`') !== false &&
    strpos($membershipSql, 'SET @iHandlerId = (SELECT `id` FROM `sys_alerts_handlers`') !== false, $err);

// Test setup for the Brand Pro membership level:
// 1. Fresh install: install/sql/v74.sql creates Brand Pro as a system level.
// 2. Existing install without Brand Pro: run sql/update_v8_brand_pro_membership.sql,
//    or reinstall the Membership module.
// 3. Confirm Admin -> Settings -> Membership Levels lists Brand Pro under System.
// 4. Clear the cache after the update.
check('membership install SQL creates the Brand Pro system level',
    $membershipSql !== '' &&
    strpos($membershipSql, "'Brand Pro', 'member.png', 'Brands Pro membership level.', 'yes', 'yes', 'no', 4") !== false &&
    strpos($membershipSql, "SET `Active` = 'yes', `Purchasable` = 'yes', `Removable` = 'no'") !== false, $err);
check('membership install SQL finds private forum actions by name for Brand Pro',
    $membershipSql !== '' &&
    strpos($membershipSql, "a.`Name` IN ('forum private read', 'forum private post')") !== false &&
    strpos($membershipSql, '`IDAction` IN (28, 29)') === false, $err);
check('membership install SQL adds Brand Pro prices',
    $membershipSql !== '' &&
    strpos($membershipSql, 'SELECT `ID`, 30, 4.99 FROM `sys_acl_levels`') !== false &&
    strpos($membershipSql, 'SELECT `ID`, 365, 49.99 FROM `sys_acl_levels`') !== false, $err);
check('installer syncs Brand Pro permissions after a module install',
    strpos($installerSrc, 'function _syncBrandProPermissions()') !== false &&
    strpos($installerSrc, '$this->_syncBrandProPermissions();') !== false &&
    strpos($installerSrc, "a.`Name` IN ('forum private read', 'forum private post')") !== false, $err);

$err = '';
$brandProUpdateSql = readSource($root . '/sql/update_v8_brand_pro_membership.sql', $err);
check('Brand Pro update SQL makes Brand Pro a system level',
    $brandProUpdateSql !== '' &&
    strpos($brandProUpdateSql, "'Brand Pro', 'member.png', 'Brands Pro membership level.', 'yes', 'yes', 'no', 4") !== false &&
    strpos($brandProUpdateSql, '`Removable` = \'no\'') !== false, $err);
check('Brand Pro update SQL finds private forum actions by name',
    $brandProUpdateSql !== '' &&
    strpos($brandProUpdateSql, "a.`Name` IN ('forum private read', 'forum private post')") !== false &&
    strpos($brandProUpdateSql, '`IDAction` IN (28, 29)') === false, $err);

if (is_file($root . '/install/sql/v74.sql')) {
    $err = '';
    $freshInstallSql = readSource($root . '/install/sql/v74.sql', $err);
    check('fresh install SQL creates the Brand Pro system level',
        $freshInstallSql !== '' &&
        strpos($freshInstallSql, "'Brand Pro', 'member.png', 'Brands Pro membership level.', 'yes', 'yes', 'no', 4") !== false &&
        strpos($freshInstallSql, "a.`Name` IN ('forum private read', 'forum private post')") !== false, $err);
    check('fresh install SQL adds Brand Pro prices',
        $freshInstallSql !== '' &&
        strpos($freshInstallSql, 'SELECT `ID`, 30, 4.99 FROM `sys_acl_levels`') !== false &&
        strpos($freshInstallSql, 'SELECT `ID`, 365, 49.99 FROM `sys_acl_levels`') !== false, $err);
} else {
    skip('fresh install SQL Brand Pro checks', 'install folder was removed from this site');
}

// ---------------------------------------------------------------------------
// Member login by email, username still required at join.
// ---------------------------------------------------------------------------

$err = '';
$design = readSource($root . '/inc/design.inc.php', $err);
$loginFormSrc = '';
if (preg_match('/function getMemberLoginFormCode\b.*?\n}/s', $design, $match))
    $loginFormSrc = $match[0];
check('member login form asks for email',
    $loginFormSrc !== '' && strpos($loginFormSrc, "_t('_Email')") !== false && strpos($loginFormSrc, "_t('_NickName')") === false,
    $err);
check('member login form uses email input', strpos($loginFormSrc, "'type' => 'email'") !== false);

$err = '';
$memberSrc = readSource($root . '/member.php', $err);
check('member login looks up account by email', strpos($memberSrc, "getIDByEmail(\$member['ID'])") !== false, $err);

$err = '';
$profilesSrc = readSource($root . '/inc/profiles.inc.php', $err);
check('login fills an empty signup IP', strpos($profilesSrc, "`SignupIP`=IF(`SignupIP`='', ?, `SignupIP`)") !== false, $err);

$err = '';
$adminInc = readSource($root . '/inc/admin.inc.php', $err);
check('email login helper exists', strpos($adminInc, 'function getIDByEmail') !== false, $err);

$err = '';
$loginJs = readSource($root . '/inc/js/login.js', $err);
check('member login error key is set in script', strpos($loginJs, '_MEMBER_LOGIN_ERR') !== false, $err);

// ---------------------------------------------------------------------------
// 3. Installed site checks.
// ---------------------------------------------------------------------------

$pdo = null;
if (!is_file($root . '/inc/header.inc.php')) {
    skip('installed site checks', 'inc/header.inc.php not found; this is an uninstalled download');
} else {
    $bootError = '';
    unset($dir, $site, $db, $err, $m, $file, $folder, $fileName, $match);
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
    $tables = array_map('strtolower', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN, 0));
    foreach (array('Profiles', 'sys_options', 'sys_profile_fields', 'sys_modules', 'sys_localization_keys', 'sys_page_compose') as $table)
        check("table exists: $table", in_array(strtolower($table), $tables, true));

    $columns = $pdo->query('SHOW COLUMNS FROM `Profiles`')->fetchAll(PDO::FETCH_COLUMN, 0);
    foreach (array('SignupIP', 'LastLoginIP', 'AccountType', 'BrandName', 'BrandCategory', 'BrandWebsite', 'BrandAbout') as $col)
        check("Profiles column exists: $col", in_array($col, $columns, true));

    $fieldCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_profile_fields` WHERE `Name` IN ('SignupIP','LastLoginIP')")->fetchColumn();
    check('profile fields stored for IP fields', $fieldCount === 2, "found $fieldCount of 2");

    $keyCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `Key` IN ('_FieldCaption_SignupIP_View','_FieldCaption_LastLoginIP_View','_bx_ip_changed','_adm_txt_mp_ip_changed')")->fetchColumn();
    check('language keys stored for IP fields and badges', $keyCount === 4, "found $keyCount of 4");

    $memberErrKey = (int)$pdo->query("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `Key` = '_MEMBER_LOGIN_ERR'")->fetchColumn();
    check('member login error language key stored', $memberErrKey === 1);

    $compiledLang = readSource($root . '/langs/lang-en.php', $err);
    check('compiled language file has IP field labels',
        $compiledLang !== '' &&
        strpos($compiledLang, '_FieldCaption_SignupIP_View') !== false &&
        strpos($compiledLang, '_FieldCaption_LastLoginIP_View') !== false,
        $err !== '' ? $err : 'recompile the languages in Admin Panel');

    $nickRequired = (int)$pdo->query("SELECT `Mandatory` FROM `sys_profile_fields` WHERE `Name` = 'NickName'")->fetchColumn();
    check('username still required at join', $nickRequired === 1);

    // admin profiles.php uses `tp`.`column` names from the Profiles table.
    $src = readSource($root . '/administration/profiles.php', $err);
    preg_match_all('/`tp`\.`([A-Za-z0-9_]+)`/', $src, $m);
    $used = array_values(array_unique($m[1]));
    $missing = array_values(array_diff($used, $columns));
    check('admin profiles.php columns exist in Profiles', empty($missing), $err !== '' ? $err : 'missing ' . implode(', ', $missing));

    // bx_login() updates these columns on member.php login.
    $src = readSource($root . '/inc/profiles.inc.php', $err);
    $missing = array();
    if (preg_match('/function bx_login\b.*?UPDATE `Profiles` SET (.*?) WHERE/s', $src, $m)) {
        preg_match_all('/`([A-Za-z0-9_]+)`\s*=/', $m[1], $mm);
        $missing = array_values(array_diff(array_unique($mm[1]), $columns));
    }
    check('member.php login columns exist in Profiles', empty($missing), $err !== '' ? $err : 'missing ' . implode(', ', $missing));
}

// ---------------------------------------------------------------------------
// 4. HTTP checks.
// ---------------------------------------------------------------------------

if ($baseUrl === '' && defined('BX_DOL_URL_ROOT'))
    $baseUrl = rtrim(BX_DOL_URL_ROOT, '/');

if ($baseUrl === '') {
    skip('HTTP checks', 'no site URL; pass --url=http://your-site/');
} else {
    if (stripos($baseUrl, 'https://') === 0) {
        $headerErr = '';
        $headerSrc = readSource($root . '/inc/header.inc.php', $headerErr);
        check('installed site URL uses https when the site runs on HTTPS',
            $headerSrc !== '' && (bool)preg_match('/\$site\[\'url\'\]\s*=\s*["\']https:\/\//i', $headerSrc),
            $headerErr !== '' ? $headerErr : 'set $site[\'url\'] to https:// in inc/header.inc.php');
    }

    $pages = array(
        '/' => array(200),
        '/member.php' => array(200),
        '/administration/profiles.php' => array(200, 301, 302),
    );
    foreach ($pages as $path => $okCodes) {
        $res = httpGet($baseUrl . $path);
        $ok = in_array($res['status'], $okCodes, true) && !hasPhpError($res['body']);
        check("HTTP $path loads (status {$res['status']})", $ok, $res['status'] === 0 ? 'no response' : 'status ' . $res['status']);
    }
}

echo "\nResult: $passed passed, $failed failed, $skipped skipped\n";
exit($failed > 0 ? 1 : 0);
