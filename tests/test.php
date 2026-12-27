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

foreach (array('index.php', 'member.php', 'profile.php', 'join.php', 'administration/profiles.php', 'report.php', 'reports.php', 'profile_add.php', 'inc/moderation.inc.php') as $file)
    check("file exists: $file", is_file($root . '/' . $file));

foreach (array('honeypot.php', 'dolphin8-loader.php', 'administration/firewall.php', 'administration/honeypot.php',
    'inc/firewall.inc.php', 'inc/path_honeypot.php', 'firewall/firewall.php', 'firewall/dolphin8-loader.php',
    'firewall/license.txt', 'firewall/NOTICE.txt', 'logs/.htaccess', 'sql/update_v8_firewall.sql') as $file)
    check("file exists: $file", is_file($root . '/' . $file));
foreach (array('inc/traffic.inc.php', 'administration/traffic_stats.php', 'plugins/chart4.min.js', 'sql/update_v8_traffic.sql') as $file)
    check("file exists: $file", is_file($root . '/' . $file));
check('folder exists: firewall', is_dir($root . '/firewall'));

// SQL update files for existing sites live in sql/, not in the site root.
// Put each new SQL update file in sql/ and add a setup note here when the
// update needs one. Run the update on a test site and clear the cache.
check('SQL update folder exists: sql', is_dir($root . '/sql'));
$rootSqlFiles = glob($root . '/*.sql');
check('no SQL update files in the site root', empty($rootSqlFiles),
    implode(', ', array_map('basename', (array)$rootSqlFiles)));
check('SQL update folder has update files', count((array)glob($root . '/sql/*.sql')) > 0);
check('moderation update SQL exists: sql/update_v8_moderation.sql', is_file($root . '/sql/update_v8_moderation.sql'));
check('firewall update SQL exists: sql/update_v8_firewall.sql', is_file($root . '/sql/update_v8_firewall.sql'));
check('traffic update SQL exists: sql/update_v8_traffic.sql', is_file($root . '/sql/update_v8_traffic.sql'));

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
$profilesSrc = readSource($root . '/inc/profiles.inc.php', $err);
$posDesign = strpos($profilesSrc, "require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );");
$bRolesBeforeDesign = $profilesSrc !== '' && $posDesign !== false;
foreach (array('GUEST', 'MEMBER', 'ADMIN', 'AFFILIATE', 'MODERATOR') as $sRole) {
    $posRole = strpos($profilesSrc, "define('BX_DOL_ROLE_" . $sRole . "',");
    if ($posRole === false || $posRole > $posDesign)
        $bRolesBeforeDesign = false;
}
check('profile role constants load before design.inc.php', $bRolesBeforeDesign,
    $err !== '' ? $err : 'define BX_DOL_ROLE_MODERATOR before requiring design.inc.php');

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
check('membership install SQL adds the Brand Pro profile block',
    $membershipSql !== '' &&
    strpos($membershipSql, "'Brand Pro badge', '_membership_bcaption_brand_pro', 3, 0, 'PHP'") !== false &&
    strpos($membershipSql, "''brand_pro_block''") !== false &&
    strpos($membershipSql, "'Membership status', '_membership_bcaption_profile_status', 2, 0, 'PHP'") !== false, $err);

$err = '';
$mbpTemplateSrc = readSource($root . '/modules/boonex/membership/classes/BxMbpTemplate.php', $err);
$mbpModuleSrc = readSource($root . '/modules/boonex/membership/classes/BxMbpModule.php', $err);
check('Brand Pro levels use the Brands-Pro.png thumbnail',
    $mbpTemplateSrc !== '' &&
    strpos($mbpTemplateSrc, "templates/dolphin-8/images/Brands-Pro.png") !== false &&
    strpos($mbpTemplateSrc, 'function _getLevelIconUrl(') !== false &&
    strpos($mbpTemplateSrc, 'function displayBrandProBlock(') !== false &&
    $mbpModuleSrc !== '' &&
    strpos($mbpModuleSrc, 'function serviceBrandProBlock(') !== false &&
    strpos($mbpModuleSrc, "is_brand_account(\$iProfileId)") !== false, $err);
check('Brand Pro thumbnail image exists in the dolphin-8 template',
    is_file($root . '/templates/dolphin-8/images/Brands-Pro.png'));
check('Brand Pro page block template exists',
    is_file($root . '/modules/boonex/membership/templates/base/brand_pro_block.html'));
$err = '';
$mbpEnLang = readSource($root . '/modules/boonex/membership/install/langs/en.php', $err);
$mbpRuLang = readSource($root . '/modules/boonex/membership/install/langs/ru.php', $err);
check('Brand Pro page block has a language key',
    $mbpEnLang !== '' && strpos($mbpEnLang, "'_membership_bcaption_brand_pro' => 'Brand Pro'") !== false &&
    $mbpRuLang !== '' && strpos($mbpRuLang, "'_membership_bcaption_brand_pro' => 'Brand Pro'") !== false, $err);

$err = '';
$layoutSql = readSource($root . '/sql/update_v8_page_layout.sql', $err);
check('page layout update SQL sets Homepage and Profile defaults and removes BoonEx News',
    $layoutSql !== '' &&
    strpos($layoutSql, "DELETE FROM `sys_page_compose` WHERE `Page` = 'index' AND `Caption` = '_BoonEx News'") !== false &&
    strpos($layoutSql, "`Caption` = '_membership_bcaption_brand_pro'") !== false &&
    strpos($layoutSql, "`Desc` = 'Home Timeline: Post'") !== false &&
    strpos($layoutSql, "`Desc` = 'Profile Timeline: Post'") !== false &&
    strpos($layoutSql, "`Func` = 'PFBlock' AND `Content` = '21'") !== false &&
    strpos($layoutSql, "`Func` = 'Cover'") !== false, $err);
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
    check('fresh install SQL has the Brand Pro profile layout without BoonEx News',
        $freshInstallSql !== '' &&
        strpos($freshInstallSql, "'_BoonEx News'") === false &&
        strpos($freshInstallSql, "('profile', '1200px', 'Profile cover', '_sys_bcpt_profile_cover', 1, 0, 'Cover'") !== false &&
        strpos($freshInstallSql, "('profile', '1200px', 'Profile description block', '_Description', 2, 1, 'Description'") !== false &&
        strpos($freshInstallSql, "('profile', '1200px', 'Profile actions', '_Actions', 3, 2, 'ActionsMenu'") !== false, $err);
} else {
    skip('fresh install SQL Brand Pro checks', 'install folder was removed from this site');
}

// ---------------------------------------------------------------------------
// Moderation: Moderator level, reports, notes and suspensions.
// ---------------------------------------------------------------------------

$err = '';
$moderationSql = readSource($root . '/sql/update_v8_moderation.sql', $err);
check('moderation update SQL exists and is readable', $moderationSql !== '', $err);
foreach (array('sys_reports', 'sys_mod_notes', 'sys_mod_suspensions', 'sys_profile_links') as $table)
    check("moderation update SQL creates $table", strpos($moderationSql, 'CREATE TABLE IF NOT EXISTS `' . $table . '`') !== false);
check('moderation update SQL creates Moderator as a system level',
    strpos($moderationSql, "'Moderator', 'member.png', 'Moderator membership level.', 'yes', 'no', 'no', 5") !== false &&
    strpos($moderationSql, "SET `Active` = 'yes', `Purchasable` = 'no', `Removable` = 'no'") !== false, $err);
check('moderation update SQL grants permissions by action name',
    strpos($moderationSql, "'blog posts edit any post'") !== false &&
    strpos($moderationSql, "'forum edit all'") !== false &&
    strpos($moderationSql, "'groups edit any group'") !== false &&
    strpos($moderationSql, "'comments edit any'") !== false &&
    strpos($moderationSql, "'suspend members'") !== false &&
    strpos($moderationSql, "'moderator access'") !== false, $err);
check('moderation update SQL lets normal member levels report content',
    strpos($moderationSql, "WHERE l.`Name` IN ('Standard', 'Promotion', 'Brand Pro', 'Moderator')") !== false, $err);
check('membership install SQL includes the moderation tables and level',
    $membershipSql !== '' &&
    strpos($membershipSql, 'CREATE TABLE IF NOT EXISTS `sys_reports`') !== false &&
    strpos($membershipSql, "'Moderator', 'member.png', 'Moderator membership level.', 'yes', 'no', 'no', 5") !== false, $err);
if (is_file($root . '/install/sql/v74.sql')) {
    $err = '';
    $freshInstallSql = readSource($root . '/install/sql/v74.sql', $err);
    check('fresh install SQL includes moderation tables and Moderator level',
        $freshInstallSql !== '' &&
        strpos($freshInstallSql, 'CREATE TABLE IF NOT EXISTS `sys_reports`') !== false &&
        strpos($freshInstallSql, 'CREATE TABLE IF NOT EXISTS `sys_mod_notes`') !== false &&
        strpos($freshInstallSql, "'Moderator', 'member.png', 'Moderator membership level.', 'yes', 'no', 'no', 5") !== false, $err);
} else {
    skip('fresh install SQL moderation checks', 'install folder was removed from this site');
}
check('installer syncs Moderator permissions after a module install',
    strpos($installerSrc, 'Moderator system level: Standard permissions plus all moderation actions.') !== false &&
    strpos($installerSrc, 'moderator access') !== false &&
    strpos($installerSrc, 'comments edit any') !== false, $err);

// Test setup for moderation features:
// Existing site: run sql/update_v8_moderation.sql in phpMyAdmin or MySQL, then
// clear the cache from Admin -> Tools -> Cache (or clear the cache folder).
// Fresh install: install/sql/v74.sql and the Membership module install SQL
// include the same preset. Reinstalling the Membership module also runs the
// installer sync and adds missing moderation actions to Moderator.
// 1. Admin -> Settings -> Membership Levels: Moderator is under System, active,
//    not purchasable and not removable. Standard shows "report content".
// 2. As a member, open a profile, a blog post, a wall post and a comment.
//    Each shows a Report link. Open Report, choose one of the 7 kinds, submit.
// 3. As Admin or Moderator, member.php shows Report links for all 7 kinds and
//    "Create another profile". reports.php?kind=<kind> lists only that kind
//    with the reported profile, content link, reported profile IP, reporter
//    thumbnail and name.
// 4. Open the reported profile as staff. Under the cover is Staff status,
//    Notes (add note; list shows author thumbnail, name, date) and the
//    suspension form. Normal members must not see this block.
// 5. Suspend a normal member for 3 days with Send email checked. The profile
//    status becomes Suspended, the member cannot log in, and one email is sent.
//    Lift suspension or let it expire: status returns to Active.
// 6. Create another profile from member.php -> Create another profile.
//    It keeps the Admin or Moderator status and active memberships. Switch
//    profiles from member.php and confirm staff controls stay available.
// 7. As a moderator, edit another member's profile, comment, post, group or
//    forum as allowed by Moderator permissions. Remove "edit any profile" from
//    Moderator in Admin -> Membership Levels and confirm the edit is blocked.
// 8. Run: php tests/test.php --url=http://localhost/dolph8/
$err = '';
$moderationSrc = readSource($root . '/inc/moderation.inc.php', $err);
check('moderation helper has all seven report kinds',
    $moderationSrc !== '' &&
    strpos($moderationSrc, "'adult_content'") !== false &&
    strpos($moderationSrc, "'bullying'") !== false &&
    strpos($moderationSrc, "'scam'") !== false &&
    strpos($moderationSrc, "'spam'") !== false &&
    strpos($moderationSrc, "'stalking'") !== false &&
    strpos($moderationSrc, "'troll'") !== false &&
    strpos($moderationSrc, "'terroristic_threat'") !== false, $err);
check('moderation helper emails the suspended member without exposing the address',
    $moderationSrc !== '' &&
    strpos($moderationSrc, 'function bx_mod_send_suspension_email') !== false &&
    strpos($moderationSrc, 'sendMail($aProfile[\'Email\']') !== false &&
    strpos($moderationSrc, 'function bx_mod_suspend(') !== false &&
    strpos($moderationSrc, '`EmailSent`') !== false, $err);
check('moderation helper checks permissions and suspension expiry',
    $moderationSrc !== '' &&
    strpos($moderationSrc, 'function bx_mod_can(') !== false &&
    strpos($moderationSrc, 'function bx_mod_can_suspend(') !== false &&
    strpos($moderationSrc, 'function bx_mod_expire_suspensions(') !== false &&
    strpos($moderationSrc, "'suspend members'") !== false, $err);

$err = '';
$reportsSrc = readSource($root . '/reports.php', $err);
check('report pages are staff-only and filter by kind',
    $reportsSrc !== '' &&
    strpos($reportsSrc, "bx_mod_can(getLoggedId(), 'moderator access')") !== false &&
    strpos($reportsSrc, 'bx_mod_get_reports($sKind)') !== false &&
    strpos($reportsSrc, 'SignupIP') !== false && strpos($reportsSrc, 'LastLoginIP') !== false, $err);
check('report pages show reporter, profile notes and suspension controls',
    $reportsSrc !== '' &&
    strpos($reportsSrc, 'get_member_thumbnail($iReporter') !== false &&
    strpos($reportsSrc, 'bx_mod_get_notes($iReported)') !== false &&
    strpos($reportsSrc, 'Profile notes') !== false &&
    strpos($reportsSrc, "mod_action\" value=\"suspend\"") !== false &&
    strpos($reportsSrc, "mod_action\" value=\"unsuspend\"") !== false, $err);

$err = '';
$reportSrc = readSource($root . '/report.php', $err);
check('report form requires a report kind and shows the reported profile',
    $reportSrc !== '' &&
    strpos($reportSrc, 'name="kind"') !== false &&
    strpos($reportSrc, 'bx_mod_report_types()') !== false &&
    strpos($reportSrc, 'bx_mod_submit_report') !== false &&
    strpos($reportSrc, 'get_member_thumbnail') !== false, $err);

$err = '';
$profileAddSrc = readSource($root . '/profile_add.php', $err);
check('extra profile page creates and switches staff profiles',
    $profileAddSrc !== '' &&
    strpos($profileAddSrc, 'bx_mod_create_extra_profile') !== false &&
    strpos($profileAddSrc, 'bx_mod_switch_profile') !== false &&
    strpos($profileAddSrc, 'switch_failed') !== false, $err);

$err = '';
$profileSrc = readSource($root . '/profile.php', $err);
check('profile page handles note, suspend and unsuspend actions for staff',
    $profileSrc !== '' &&
    strpos($profileSrc, "\$sModAction == 'add_note'") !== false &&
    strpos($profileSrc, "\$sModAction == 'suspend'") !== false &&
    strpos($profileSrc, "\$sModAction == 'unsuspend'") !== false, $err);

$err = '';
$profileGenSrc = readSource($root . '/templates/base/scripts/BxBaseProfileGenerator.php', $err);
check('profile cover adds the staff-only notes block',
    $profileGenSrc !== '' && strpos($profileGenSrc, 'bx_mod_profile_staff_block') !== false, $err);

$err = '';
$functionsSrc = readSource($root . '/templates/base/scripts/BxBaseFunctions.php', $err);
check('profile actions include the report link',
    $functionsSrc !== '' && strpos($functionsSrc, "bx_mod_report_link('profile'") !== false, $err);

$err = '';
$blogsSrc = readSource($root . '/modules/boonex/blogs/classes/BxBlogsModule.php', $err);
check('blog posts include the report link',
    $blogsSrc !== '' && strpos($blogsSrc, "bx_mod_report_link('blog_post'") !== false, $err);

$err = '';
$wallSrc = readSource($root . '/modules/boonex/wall/classes/BxWallTemplate.php', $err);
check('wall posts include the report link',
    $wallSrc !== '' && substr_count($wallSrc, "bx_mod_report_link('wall_post'") >= 2, $err);

$err = '';
$cmtsViewSrc = readSource($root . '/templates/base/scripts/BxBaseCmtsView.php', $err);
check('comments include the report link',
    $cmtsViewSrc !== '' && strpos($cmtsViewSrc, "bx_mod_report_link('comment'") !== false, $err);

$err = '';
$cmtsSrc = readSource($root . '/inc/classes/BxDolCmts.php', $err);
check('moderator comment edit and delete use permissions',
    $cmtsSrc !== '' &&
    strpos($cmtsSrc, "bx_mod_can(getLoggedId(), 'comments edit any')") !== false &&
    strpos($cmtsSrc, "bx_mod_can(getLoggedId(), 'comments remove any')") !== false, $err);

$err = '';
$peditSrc = readSource($root . '/pedit.php', $err);
check('profile edit for moderators is controlled by edit any profile permission',
    $peditSrc !== '' &&
    strpos($peditSrc, "bx_mod_can(\$iMemberID, 'edit any profile')") !== false &&
    strpos($peditSrc, "bx_mod_can(getLoggedId(), 'edit any profile')") !== false, $err);

$err = '';
$modProfilesSrc = readSource($root . '/inc/profiles.inc.php', $err);
$modAdminInc = readSource($root . '/inc/admin.inc.php', $err);
check('profiles helper loads moderation code and checks Moderator level',
    $modProfilesSrc !== '' &&
    strpos($modProfilesSrc, "'moderation.inc.php'") !== false &&
    strpos($modProfilesSrc, 'bx_mod_is_moderator_level($iId)') !== false &&
    strpos($modProfilesSrc, 'DATE_ADD(`DateTime`, INTERVAL `Time` SECOND) > NOW()') !== false, $err);
check('login checks run moderation suspension expiry',
    $modAdminInc !== '' && strpos($modAdminInc, 'bx_mod_expire_suspensions()') !== false &&
    strpos($modAdminInc, "\$GLOBALS['logged']['moderator'] = true") !== false, $err);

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
// Firewall, honeypot, Modules note, labels and profile URL slugs.
// ---------------------------------------------------------------------------

// Test setup for the firewall and honeypot:
// Existing site: upload the new files, run sql/update_v8_firewall.sql, then
// clear the cache. Fresh installs already include the update.
// 1. Admin -> Settings shows Firewall and Honeypot Traps.
// 2. Open Admin -> Settings -> Firewall and press Initialize Firewall.
//    The firewall console link opens firewall/ with the Admin login.
// 3. Install the loader that matches the server (.htaccess on XAMPP, .user.ini
//    on PHP-FPM or CGI). Press Test Firewall. The site must still load.
// 4. Open a decoy path such as /.env or /wp-login.php. It must return the
//    decoy page, not the real site. Admin -> Settings -> Honeypot Traps must
//    show the new event. logs/ must not be readable from the web.
// 5. Run: php tests/test.php --url=http://localhost/dolph8/
$err = '';
$modulesPage = readSource($root . '/administration/templates/base/page_7.html', $err);
$adminSubHeader = readSource($root . '/administration/templates/base/_sub_header.html', $err);
$adminTemplateSrc = readSource($root . '/inc/classes/BxDolTemplateAdmin.php', $err);
$adminModulesSrc = readSource($root . '/administration/modules.php', $err);
check('Modules install note is inside the page header bar',
    $modulesPage !== '' &&
    strpos($modulesPage, 'Installing multiple modules at once does not always work') === false &&
    $adminSubHeader !== '' && strpos($adminSubHeader, '__page_header__') !== false && strpos($adminSubHeader, '__page_header_note__') !== false &&
    $adminTemplateSrc !== '' && strpos($adminTemplateSrc, "case 'page_header_note':") !== false &&
    $adminModulesSrc !== '' && strpos($adminModulesSrc, "'header_note' => 'Installing multiple modules at once does not always work in which case, add one at a time. And Recompile Languages to refresh the list of installed modules.'") !== false, $err);

$err = '';
$moderationSrc = readSource($root . '/inc/moderation.inc.php', $err);
check('moderation labels have a language fallback for existing sites',
    $moderationSrc !== '' &&
    strpos($moderationSrc, "'_mma_report_content' => 'report content'") !== false &&
    strpos($moderationSrc, "'_mma_comments_remove_any' => 'delete any comment'") !== false, $err);

$err = '';
$profilesSrc = readSource($root . '/inc/profiles.inc.php', $err);
check('profile links use dashes between words',
    $profilesSrc !== '' &&
    strpos($profilesSrc, 'function getProfileUrlSlug(') !== false &&
    strpos($profilesSrc, 'preg_replace(\'/[\\s_]+/u\', \'-\', $s)') !== false &&
    strpos($profilesSrc, 'getProfileUrlSlug($sName)') !== false, $err);
check('profile lookup accepts a slug',
    $profilesSrc !== '' && strpos($profilesSrc, 'function getProfileIdBySlug(') !== false, $err);

$err = '';
$adminIncSrc = readSource($root . '/inc/admin.inc.php', $err);
check('profile ID lookup decodes URLs and uses the slug fallback',
    $adminIncSrc !== '' &&
    strpos($adminIncSrc, "rawurldecode((string)\$str)") !== false &&
    strpos($adminIncSrc, 'getProfileIdBySlug($str)') !== false, $err);

$err = '';
$firewallIncSrc = readSource($root . '/inc/firewall.inc.php', $err);
check('firewall helper initializes, whitelists and installs loaders',
    $firewallIncSrc !== '' &&
    strpos($firewallIncSrc, 'function firewall_initialize_from_cms(') !== false &&
    strpos($firewallIncSrc, 'function firewall_install_htaccess(') !== false &&
    strpos($firewallIncSrc, 'function firewall_install_userini(') !== false &&
    strpos($firewallIncSrc, 'dolphin8-firewall-loader.php') !== false &&
    strpos($firewallIncSrc, 'dolphin8-loader.php') !== false &&
    strpos($firewallIncSrc, "_adm_mmi_firewall") !== false, $err);

$err = '';
$adminDesignSrc = readSource($root . '/inc/admin_design.inc.php', $err);
check('admin pages set the firewall bypass cookie for logged-in admins',
    $adminDesignSrc !== '' &&
    strpos($adminDesignSrc, 'firewall_set_admin_bypass_cookie()') !== false &&
    strpos($adminDesignSrc, "!empty(\$GLOBALS['logged']['admin'])") !== false, $err);

$err = '';
$firewallPanelSrc = readSource($root . '/administration/firewall.php', $err);
check('Dashboard firewall page has setup, whitelist, loader and test actions',
    $firewallPanelSrc !== '' &&
    strpos($firewallPanelSrc, "'initialize'") !== false &&
    strpos($firewallPanelSrc, "'whitelist_save'") !== false &&
    strpos($firewallPanelSrc, "'install_htaccess'") !== false &&
    strpos($firewallPanelSrc, "'install_userini'") !== false &&
    strpos($firewallPanelSrc, "'test'") !== false, $err);

$err = '';
$honeypotPanelSrc = readSource($root . '/administration/honeypot.php', $err);
check('Dashboard honeypot page reads the trap log and canary records',
    $honeypotPanelSrc !== '' &&
    strpos($honeypotPanelSrc, 'PathHoneypot::readEvents') !== false &&
    strpos($honeypotPanelSrc, 'PathHoneypot::readCanaries') !== false &&
    strpos($honeypotPanelSrc, 'PathHoneypot::stats') !== false, $err);

$err = '';
$firewallEngineSrc = readSource($root . '/firewall/firewall.php', $err);
$firewallLicenseSrc = readSource($root . '/firewall/license.txt', $err);
$firewallNoticeSrc = readSource($root . '/firewall/NOTICE.txt', $err);
check('firewall keeps the GPL license and derivative notice',
    $firewallLicenseSrc !== '' && strlen($firewallLicenseSrc) > 30000 &&
    strpos($firewallLicenseSrc, 'GNU GENERAL PUBLIC LICENSE') !== false &&
    $firewallNoticeSrc !== '' &&
    strpos($firewallNoticeSrc, 'NinjaFirewall 4.3.2') !== false &&
    strpos($firewallNoticeSrc, 'Changes made for Dolphin 8') !== false &&
    strpos($firewallNoticeSrc, 'license.txt') !== false, $err);
check('firewall engine is rebranded for Dolphin 8 and has no public installer',
    $firewallEngineSrc !== '' &&
    strpos($firewallEngineSrc, 'Dolphin 8 Firewall') !== false &&
    strpos($firewallEngineSrc, 'X-Dolphin8-Firewall') !== false &&
    strpos($firewallEngineSrc, '/administration/') !== false &&
    strpos($firewallEngineSrc, 'install.php') === false, $err);

check('public firewall installer is removed', !file_exists($root . '/firewall/install.php'));
$err = '';
$firewallLoginSrc = readSource($root . '/firewall/login.php', $err);
check('firewall login points to Admin -> Settings -> Firewall, not a public installer',
    $firewallLoginSrc !== '' &&
    strpos($firewallLoginSrc, 'install.php') === false &&
    strpos($firewallLoginSrc, 'Settings -> Firewall') !== false, $err);

$err = '';
$htaccessSrc = readSource($root . '/.htaccess', $err);
check('root .htaccess routes decoy probes to honeypot.php',
    $htaccessSrc !== '' &&
    strpos($htaccessSrc, 'RewriteRule ^\\.env([./-]|$) honeypot.php') !== false &&
    strpos($htaccessSrc, 'wp-login\\.php') !== false &&
    strpos($htaccessSrc, 'phpmyadmin') !== false, $err);
check('root .htaccess blocks the old public firewall installer',
    $htaccessSrc !== '' &&
    strpos($htaccessSrc, 'RewriteRule ^firewall/install\\.php$ - [F,L,NC]') !== false, $err);

$err = '';
$honeypotSrc = readSource($root . '/honeypot.php', $err);
$pathHoneypotSrc = readSource($root . '/inc/path_honeypot.php', $err);
check('honeypot handler logs probe events to logs/',
    $honeypotSrc !== '' && strpos($honeypotSrc, 'PathHoneypot::handle()') !== false &&
    $pathHoneypotSrc !== '' &&
    strpos($pathHoneypotSrc, 'path-honeypot.log') !== false &&
    strpos($pathHoneypotSrc, "'logs'") !== false, $err);

$err = '';
$firewallSql = readSource($root . '/sql/update_v8_firewall.sql', $err);
check('firewall update SQL adds Firewall and Honeypot Traps under Settings',
    $firewallSql !== '' &&
    strpos($firewallSql, "'firewall', '_adm_mmi_firewall'") !== false &&
    strpos($firewallSql, "'honeypot', '_adm_mmi_honeypot'") !== false &&
    strpos($firewallSql, "WHERE s.`name` = 'settings'") !== false &&
    strpos($firewallSql, "'_adm_mmi_firewall'") !== false, $err);
if (is_file($root . '/install/sql/v74.sql')) {
    $err = '';
    $freshInstallSql = readSource($root . '/install/sql/v74.sql', $err);
    check('fresh install SQL includes Firewall and Honeypot Traps under Settings',
        $freshInstallSql !== '' &&
        strpos($freshInstallSql, "'firewall', '_adm_mmi_firewall'") !== false &&
        strpos($freshInstallSql, "'honeypot', '_adm_mmi_honeypot'") !== false, $err);
    check('fresh install SQL includes Traffic Stats tables and menu item',
        $freshInstallSql !== '' &&
        strpos($freshInstallSql, 'CREATE TABLE IF NOT EXISTS `sys_traffic_visits`') !== false &&
        strpos($freshInstallSql, 'sys_traffic_geo_cache') !== false &&
        strpos($freshInstallSql, "'traffic_stats', '_adm_mmi_traffic_stats'") !== false, $err);
} else {
    skip('fresh install SQL firewall checks', 'install folder was removed from this site');
}

$err = '';
$trafficIncSrc = readSource($root . '/inc/traffic.inc.php', $err);
check('traffic helper records visits, location and old-data cleanup',
    $trafficIncSrc !== '' &&
    strpos($trafficIncSrc, 'function bx_traffic_track_request') !== false &&
    strpos($trafficIncSrc, 'function bx_traffic_geo_lookup_ip') !== false &&
    strpos($trafficIncSrc, 'function bx_traffic_purge_old') !== false &&
    strpos($trafficIncSrc, 'ipwho.is') !== false &&
    strpos($trafficIncSrc, 'Dolphin8-Test') !== false, $err);

$err = '';
$trafficGeoipSrc = readSource($root . '/inc/traffic_geoip.inc.php', $err);
check('traffic helper supports a local MaxMind DB GeoIP file with no online fallback',
    $trafficIncSrc !== '' &&
    strpos($trafficIncSrc, 'function bx_traffic_geo_local_lookup') !== false &&
    strpos($trafficIncSrc, 'function bx_traffic_geo_save_settings') !== false &&
    strpos($trafficIncSrc, 'function bx_traffic_geo_local_path') !== false &&
    strpos($trafficIncSrc, "BX_DIRECTORY_PATH_INC . 'traffic_geoip.inc.php'") !== false &&
    strpos($trafficIncSrc, "bx_traffic_geo_settings()['source'] === 'local'") !== false &&
    $trafficGeoipSrc !== '' &&
    strpos($trafficGeoipSrc, 'class BxTrafficGeoIpReader') !== false &&
    strpos($trafficGeoipSrc, 'METADATA_MARKER') !== false, $err);

$err = '';
$dbIncSrc = readSource($root . '/inc/db.inc.php', $err);
check('traffic tracking runs from the shared database bootstrap',
    $dbIncSrc !== '' &&
    strpos($dbIncSrc, 'traffic.inc.php') !== false &&
    strpos($dbIncSrc, 'bx_traffic_track_request()') !== false, $err);

$err = '';
$trafficPageSrc = readSource($root . '/administration/traffic_stats.php', $err);
check('Traffic Stats page has 1-4 week, month, year, location, export and cleanup views',
    $trafficPageSrc !== '' &&
    strpos($trafficPageSrc, "7 => '1 Week'") !== false &&
    strpos($trafficPageSrc, "14 => '2 Weeks'") !== false &&
    strpos($trafficPageSrc, "28 => '4 Weeks'") !== false &&
    strpos($trafficPageSrc, "'view' => 'month'") !== false &&
    strpos($trafficPageSrc, "'view' => 'year'") !== false &&
    strpos($trafficPageSrc, 'United States (states)') !== false &&
    strpos($trafficPageSrc, 'Canada (provinces and territories)') !== false &&
    strpos($trafficPageSrc, "['action'] === 'export'") !== false &&
    strpos($trafficPageSrc, "'traffic_action'") !== false &&
    strpos($trafficPageSrc, 'trafficChart') !== false, $err);

$err = '';
check('Traffic Stats page content has a small margin inside the white box',
    $trafficPageSrc !== '' &&
    strpos($trafficPageSrc, 'padding:5px 8px;height:auto;overflow:visible;') !== false, $err);

$err = '';
check('Traffic Stats page has a local GeoIP database location source option',
    $trafficPageSrc !== '' &&
    strpos($trafficPageSrc, "['traffic_action'] === 'geo_settings'") !== false &&
    strpos($trafficPageSrc, 'Location source') !== false &&
    strpos($trafficPageSrc, 'name="geo_source"') !== false &&
    strpos($trafficPageSrc, 'name="geo_file"') !== false &&
    strpos($trafficPageSrc, 'No visitor IP is sent to another server') !== false, $err);

$err = '';
$trafficSql = readSource($root . '/sql/update_v8_traffic.sql', $err);
check('traffic update SQL creates tables and renames the empty Builders row',
    $trafficSql !== '' &&
    strpos($trafficSql, 'CREATE TABLE IF NOT EXISTS `sys_traffic_visits`') !== false &&
    strpos($trafficSql, 'CREATE TABLE IF NOT EXISTS `sys_traffic_geo_cache`') !== false &&
    strpos($trafficSql, "SET `name` = 'traffic_stats'") !== false &&
    strpos($trafficSql, "`title` = '_adm_mmi_builders'") !== false &&
    strpos($trafficSql, "'_adm_mmi_traffic_stats'") !== false, $err);

// ---------------------------------------------------------------------------
// FM Ad Server geo-targeting and local GeoIP option.
// ---------------------------------------------------------------------------

$err = '';
$fmadsLib = readSource($root . '/modules/boonex/fmadserver/classes/BxFmadserverLib.php', $err);
$fmadsModule = readSource($root . '/modules/boonex/fmadserver/classes/BxFmadserverModule.php', $err);
$fmadsTemplate = readSource($root . '/modules/boonex/fmadserver/classes/BxFmadserverTemplate.php', $err);
$fmadsServe = readSource($root . '/modules/boonex/fmadserver/classes/pages/serve-ad.php', $err);
$fmadsCreate = readSource($root . '/modules/boonex/fmadserver/classes/pages/create-ad.php', $err);
$fmadsEdit = readSource($root . '/modules/boonex/fmadserver/classes/pages/edit-ad.php', $err);
$fmadsGeoSql = readSource($root . '/sql/fmadserver/update_v8_fmadserver_geo_targeting.sql', $err);
check('FM Ad Server geo targeting has local and traffic location sources',
    $fmadsLib !== '' &&
    strpos($fmadsLib, 'function fmads_geo_local_validate(') !== false &&
    strpos($fmadsLib, 'function fmads_local_geo_lookup(') !== false &&
    strpos($fmadsLib, 'function fmads_visitor_geo(') !== false &&
    strpos($fmadsLib, 'function fmads_ad_matches_geo(') !== false &&
    strpos($fmadsLib, "\$sSource === 'local'") !== false &&
    strpos($fmadsLib, 'BxTrafficGeoIpReader') !== false, $err);
check('FM Ad Server admin form saves the GeoIP source and file',
    $fmadsModule !== '' && strpos($fmadsModule, "fmads_setting_set(\$pdo, 'geo_source'") !== false &&
    strpos($fmadsModule, "fmads_setting_set(\$pdo, 'geo_file'") !== false &&
    $fmadsTemplate !== '' && strpos($fmadsTemplate, 'name="geo_source"') !== false &&
    strpos($fmadsTemplate, 'name="geo_file"') !== false, $err);
check('FM Ad Server ad forms and serve page use country and region targeting',
    $fmadsServe !== '' && strpos($fmadsServe, 'a.target_countries, a.target_regions') !== false &&
    strpos($fmadsServe, 'fmads_ad_matches_geo(') !== false &&
    $fmadsCreate !== '' && strpos($fmadsCreate, 'name="target_countries[]"') !== false &&
    strpos($fmadsCreate, 'name="target_regions[]"') !== false &&
    $fmadsEdit !== '' && strpos($fmadsEdit, 'name="target_countries[]"') !== false &&
    strpos($fmadsEdit, 'name="target_regions[]"') !== false, $err);
check('FM Ad Server geo update SQL is portable and keeps existing data',
    $fmadsGeoSql !== '' &&
    strpos($fmadsGeoSql, 'target_countries') !== false &&
    strpos($fmadsGeoSql, 'target_regions') !== false &&
    strpos($fmadsGeoSql, "'geo_source', 'traffic'") !== false &&
    strpos($fmadsGeoSql, "'geo_file', ''") !== false &&
    strpos($fmadsGeoSql, 'information_schema') !== false &&
    strpos($fmadsGeoSql, 'PREPARE stmt') !== false, $err);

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

    foreach (array('sys_reports', 'sys_mod_notes', 'sys_mod_suspensions', 'sys_profile_links') as $table)
        check("moderation table exists: $table", in_array(strtolower($table), $tables, true));

    $modLevel = $pdo->query("SELECT `ID`, `Active`, `Purchasable`, `Removable` FROM `sys_acl_levels` WHERE `Name` = 'Moderator' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check('Moderator system level is active and not removable',
        !empty($modLevel) && $modLevel['Active'] === 'yes' && $modLevel['Purchasable'] === 'no' && $modLevel['Removable'] === 'no');

    $reportStandard = (int)$pdo->query("SELECT COUNT(*) FROM `sys_acl_matrix` m JOIN `sys_acl_levels` l ON l.`ID` = m.`IDLevel` JOIN `sys_acl_actions` a ON a.`ID` = m.`IDAction` WHERE l.`Name` = 'Standard' AND a.`Name` = 'report content'")->fetchColumn();
    check('Standard members can report content', $reportStandard > 0);

    $modPermissionCount = (int)$pdo->query("SELECT COUNT(DISTINCT a.`Name`) FROM `sys_acl_matrix` m JOIN `sys_acl_levels` l ON l.`ID` = m.`IDLevel` JOIN `sys_acl_actions` a ON a.`ID` = m.`IDAction` WHERE l.`Name` = 'Moderator' AND a.`Name` IN ('report content','moderator access','moderator notes','edit any profile','create additional profile','suspend members','suspend send email','comments edit any','comments remove any')")->fetchColumn();
    check('Moderator level has the new moderation permissions', $modPermissionCount === 9, "found $modPermissionCount of 9");

    $modModulePermissions = (int)$pdo->query("SELECT COUNT(DISTINCT a.`Name`) FROM `sys_acl_matrix` m JOIN `sys_acl_levels` l ON l.`ID` = m.`IDLevel` JOIN `sys_acl_actions` a ON a.`ID` = m.`IDAction` WHERE l.`Name` = 'Moderator' AND a.`Name` IN ('forum edit all','blog posts edit any post','groups edit any group')")->fetchColumn();
    check('Moderator level has module edit permissions when modules are installed', $modModulePermissions === 3, "found $modModulePermissions of 3");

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

    $fwMenuCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_menu_admin` WHERE `name` IN ('firewall','honeypot') AND `parent_id` IN (SELECT `id` FROM `sys_menu_admin` WHERE `name` = 'settings')")->fetchColumn();
    check('Firewall and Honeypot Traps are under the Settings menu', $fwMenuCount === 2, "found $fwMenuCount of 2");

    $fwLangCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `Key` IN ('_adm_mmi_firewall','_adm_mmi_honeypot')")->fetchColumn();
    check('language keys stored for Firewall and Honeypot Traps menu items', $fwLangCount === 2, "found $fwLangCount of 2");

    $trafficTableCount = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('sys_traffic_visits','sys_traffic_geo_cache')")->fetchColumn();
    check('traffic stats tables exist', $trafficTableCount === 2, "found $trafficTableCount of 2");

    $trafficMenuCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_menu_admin` WHERE `parent_id` = 0 AND `name` = 'traffic_stats' AND `title` = '_adm_mmi_traffic_stats' AND `url` LIKE '%traffic_stats.php'")->fetchColumn();
    check('Traffic Stats menu item exists at top level', $trafficMenuCount === 1, "found $trafficMenuCount");

    $buildersTopCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_menu_admin` WHERE `parent_id` = 0 AND `title` = '_adm_mmi_builders'")->fetchColumn();
    check('one Builders top-level menu remains', $buildersTopCount === 1, "found $buildersTopCount");

    $emptyBuildersCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_menu_admin` WHERE `title` = '_adm_mmi_builders' AND `name` = '' AND (`url` = '' OR `url` IS NULL)")->fetchColumn();
    check('no empty duplicate Builders menu row remains', $emptyBuildersCount === 0, "found $emptyBuildersCount");

    $trafficLangCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `Key` = '_adm_mmi_traffic_stats'")->fetchColumn();
    check('language key stored for Traffic Stats menu item', $trafficLangCount === 1, "found $trafficLangCount");

    $brandProBlockCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'profile' AND `Caption` = '_membership_bcaption_brand_pro' AND `Func` = 'PHP' AND `Column` = 3 AND `Order` = 0")->fetchColumn();
    check('profile page has the Brand Pro block in the right column', $brandProBlockCount === 1, "found $brandProBlockCount");

    $brandProKeyCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_localization_keys` WHERE `Key` = '_membership_bcaption_brand_pro'")->fetchColumn();
    check('language key stored for the Brand Pro page block', $brandProKeyCount === 1, "found $brandProKeyCount");

    $boonexNewsCount = (int)$pdo->query("SELECT COUNT(*) FROM `sys_page_compose` WHERE `Page` = 'index' AND `Caption` = '_BoonEx News'")->fetchColumn();
    check('BoonEx News block is removed from the Homepage', $boonexNewsCount === 0, "found $boonexNewsCount");

    $adsGeoTable = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'bx_fmadserver_ads'")->fetchColumn();
    if ($adsGeoTable > 0) {
        $adsGeoColumns = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'bx_fmadserver_ads' AND column_name IN ('target_countries','target_regions')")->fetchColumn();
        check('FM Ad Server ads table has geo target columns', $adsGeoColumns === 2, "found $adsGeoColumns of 2");
        $adsGeoSettings = (int)$pdo->query("SELECT COUNT(*) FROM `bx_fmadserver_settings` WHERE `setting_key` IN ('geo_source','geo_file')")->fetchColumn();
        check('FM Ad Server geo settings exist', $adsGeoSettings === 2, "found $adsGeoSettings of 2");
    } else {
        skip('FM Ad Server geo database checks', 'bx_fmadserver_ads table not found');
    }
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
        '/reports.php' => array(200),
        '/report.php' => array(200, 301, 302),
        '/profile_add.php' => array(200, 301, 302),
        '/administration/firewall.php' => array(200, 301, 302),
        '/administration/honeypot.php' => array(200, 301, 302),
        '/administration/traffic_stats.php' => array(200, 301, 302),
        '/firewall/ping.php' => array(200),
    );
    foreach ($pages as $path => $okCodes) {
        $res = httpGet($baseUrl . $path);
        $ok = in_array($res['status'], $okCodes, true) && !hasPhpError($res['body']);
        check("HTTP $path loads (status {$res['status']})", $ok, $res['status'] === 0 ? 'no response' : 'status ' . $res['status']);
    }
    $res = httpGet($baseUrl . '/firewall/install.php');
    check('HTTP /firewall/install.php is blocked or missing',
        in_array($res['status'], array(403, 404), true), 'status ' . $res['status']);

}

echo "\nResult: $passed passed, $failed failed, $skipped skipped\n";
exit($failed > 0 ? 1 : 0);
