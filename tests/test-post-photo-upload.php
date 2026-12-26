<?php
/**
 * Dolphin 8 - Post photo upload tests.
 *
 * Run from the Dolphin 8 folder:
 *   php tests/test-post-photo-upload.php
 *   php tests/test-post-photo-upload.php --url=http://localhost/dolph8
 *
 * What it does:
 * - Checks the post photo upload handler and class cleanup code.
 * - If the site is installed, sends two test uploads over HTTP:
 *   1. A corrupt PNG that has a valid image header but bad data.
 *   2. A valid PNG while the first resized file name is blocked by a folder.
 * - Checks that each upload returns a clean 400 JSON error and leaves no
 *   photo row, photo file, or new photo album behind.
 *
 * Run this test on a test copy of the site, not on a live site.
 * It saves no photos and removes any test leftovers.
 *
 * Add new checks with check($name, $condition, $detail).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test from the command line: php tests/test-post-photo-upload.php\n");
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
    $data = @file_get_contents($file);
    if ($data === false) {
        $error = 'cannot read ' . $file;
        return '';
    }
    return $data;
}

function httpUpload($url, $cookie, $filename, $content, $mime)
{
    $boundary = '----Dolphin8Test' . md5(uniqid('', true));
    $body = "--$boundary\r\n" .
        "Content-Disposition: form-data; name=\"file\"; filename=\"$filename\"\r\n" .
        "Content-Type: $mime\r\n\r\n" .
        $content . "\r\n" .
        "--$boundary--\r\n";

    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'POST',
            'timeout' => 20,
            'ignore_errors' => true,
            'header' => "User-Agent: Dolphin8-Test/1.0\r\n" .
                "Cookie: $cookie\r\n" .
                "Content-Type: multipart/form-data; boundary=$boundary\r\n" .
                "Content-Length: " . strlen($body) . "\r\n",
            'content' => $body,
        ),
    ));
    $respBody = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m))
        $status = (int)$m[1];
    return array('status' => $status, 'body' => $respBody === false ? '' : $respBody);
}

function hasPhpError($body)
{
    return (bool)preg_match('/Something went wrong|Service temporarily unavailable|Fatal error|Parse error|Uncaught [A-Za-z]+/i', $body);
}

function photoNextId($pdo)
{
    $stmt = $pdo->query("SELECT `AUTO_INCREMENT` FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_photos_main'");
    $iId = $stmt ? (int)$stmt->fetchColumn() : 0;
    if (!$iId)
        $iId = (int)$pdo->query('SELECT COALESCE(MAX(`ID`), 0) + 1 FROM `bx_photos_main`')->fetchColumn();
    return $iId;
}

function photoState($pdo, $uploadPath)
{
    $aFiles = array_values(array_diff((array)scandir($uploadPath), array('.', '..', '.htaccess')));
    sort($aFiles);
    return array(
        'max_id' => (int)$pdo->query('SELECT COALESCE(MAX(`ID`), 0) FROM `bx_photos_main`')->fetchColumn(),
        'album_count' => (int)$pdo->query("SELECT COUNT(*) FROM `sys_albums` WHERE `Caption` = 'My Post Photos'")->fetchColumn(),
        'files' => $aFiles,
        'next_id' => photoNextId($pdo),
    );
}

function checkCleanFailure($label, $res, $before, $pdo, $uploadPath)
{
    $aJson = json_decode($res['body'], true);
    check("$label returns HTTP 400", $res['status'] === 400, 'status ' . $res['status']);
    check("$label returns a clean JSON error",
        is_array($aJson) && !empty($aJson['error']) && is_string($aJson['error']) && !hasPhpError($res['body']),
        'body ' . substr(trim($res['body']), 0, 160));

    $iNewRows = (int)$pdo->query('SELECT COUNT(*) FROM `bx_photos_main` WHERE `ID` > ' . (int)$before['max_id'])->fetchColumn();
    check("$label leaves no new photo row", $iNewRows === 0, "new rows: $iNewRows");

    $after = photoState($pdo, $uploadPath);
    $aNewFiles = array_values(array_diff($after['files'], $before['files']));
    check("$label leaves no new photo file", empty($aNewFiles), 'files: ' . implode(', ', $aNewFiles));
    check("$label does not create the photo album", $after['album_count'] === $before['album_count'],
        "albums before {$before['album_count']}, after {$after['album_count']}");
}

function cleanupTestPhoto($pdo, $uploadPath, $iId)
{
    $iId = (int)$iId;
    if ($iId <= 0)
        return;
    $pdo->exec("DELETE FROM `sys_albums_objects` WHERE `id_object` = $iId");
    $pdo->exec("DELETE FROM `bx_photos_main` WHERE `ID` = $iId");
    foreach (array('png', 'jpg', 'gif') as $sExt)
        @unlink($uploadPath . $iId . '.' . $sExt);
    foreach (array('_m.jpg', '_t.jpg', '_t_2x.jpg', '_rt.jpg', '_ri.jpg') as $sSuffix)
        @unlink($uploadPath . $iId . $sSuffix);
}

echo "Dolphin 8 post photo upload tests\n";
echo "Root: $root\n\n";

// ---------------------------------------------------------------------------
// 1. Handler and class cleanup code.
// ---------------------------------------------------------------------------

$err = '';
$uploadSrc = readSource($root . '/post_photo_upload.php', $err);
check('post photo upload handler catches errors',
    $uploadSrc !== '' && strpos($uploadSrc, 'catch (Throwable $e)') !== false, $err);

$err = '';
$classSrc = readSource($root . '/inc/classes/BxDolPostPhotos.php', $err);
check('post photo class checks that the image data is readable',
    $classSrc !== '' &&
    strpos($classSrc, 'function _isReadableImage') !== false &&
    strpos($classSrc, 'imagecreatefromstring') !== false, $err);
check('post photo class removes failed upload rows and files',
    $classSrc !== '' &&
    strpos($classSrc, 'function _removePhoto') !== false &&
    strpos($classSrc, 'self::_removePhoto') !== false, $err);
check('post photo class cleans up when resizing fails',
    $classSrc !== '' &&
    strpos($classSrc, 'catch (Throwable $e)') !== false &&
    strpos($classSrc, 'if (!$bResizeOk)') !== false, $err);

// ---------------------------------------------------------------------------
// 2. Installed site checks.
// ---------------------------------------------------------------------------

$pdo = null;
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

if ($baseUrl === '' && defined('BX_DOL_URL_ROOT'))
    $baseUrl = rtrim(BX_DOL_URL_ROOT, '/');

$profile = null;
if ($pdo instanceof PDO) {
    $aRows = $pdo->query("SELECT `ID`, `Role`, `Password` FROM `Profiles` WHERE `Status` = 'Active' AND `Password` <> '' AND `Role` > 0 ORDER BY `ID`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($aRows as $aRow) {
        if ((int)$aRow['Role'] & 3) {
            $profile = $aRow;
            break;
        }
    }
}

$uploadPath = $pdo instanceof PDO && defined('BX_DIRECTORY_PATH_ROOT')
    ? BX_DIRECTORY_PATH_ROOT . 'modules/boonex/photos/data/files/'
    : '';
$validFile = $root . '/templates/dolphin-8/images/profile.png';

$skipWhy = '';
if (!($pdo instanceof PDO))
    $skipWhy = 'Dolphin 8 is not installed';
elseif ($baseUrl === '')
    $skipWhy = 'no site URL; pass --url=http://your-site/';
elseif (!$profile)
    $skipWhy = 'no active profile found';
elseif ($uploadPath === '' || !is_dir($uploadPath) || !is_writable($uploadPath))
    $skipWhy = 'photo data folder is not writable';
elseif (!is_file($validFile))
    $skipWhy = 'test picture is missing';

if ($skipWhy !== '') {
    skip('corrupt image upload uploads over HTTP', $skipWhy);
    skip('resize failure upload uploads over HTTP', $skipWhy);
} else {
    $cookie = 'memberID=' . (int)$profile['ID'] . '; memberPassword=' . rawurlencode($profile['Password']);
    $uploadUrl = $baseUrl . '/post_photo_upload.php';
    $aTestIds = array();

    // A 1x1 PNG with a valid header and broken image data. getimagesize()
    // accepts it, but the image decoder cannot read it.
    $corruptPng = hex2bin('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d4944415408d763f8cfc0f01f00050001ff89993d1d0000000049454e44ae426082');

    $before = photoState($pdo, $uploadPath);
    $iTestId = $before['next_id'];
    $aTestIds[] = $iTestId;
    $res = httpUpload($uploadUrl, $cookie, 'corrupt.png', $corruptPng, 'image/png');
    checkCleanFailure('corrupt image upload', $res, $before, $pdo, $uploadPath);

    $iBlockId = photoNextId($pdo);
    $aTestIds[] = $iBlockId;
    $sBlocker = $uploadPath . $iBlockId . '_m.jpg';
    if (file_exists($sBlocker) || !@mkdir($sBlocker)) {
        check('resize failure test blocker folder can be created', false, $sBlocker);
        skip('resize failure upload over HTTP', 'blocker folder could not be created');
    } else {
        $before = photoState($pdo, $uploadPath);
        $res = httpUpload($uploadUrl, $cookie, 'valid.png', file_get_contents($validFile), 'image/png');
        @rmdir($sBlocker);
        checkCleanFailure('resize failure upload', $res, $before, $pdo, $uploadPath);
    }

    foreach ($aTestIds as $iId)
        cleanupTestPhoto($pdo, $uploadPath, $iId);
}

echo "\nResult: $passed passed, $failed failed, $skipped skipped\n";
exit($failed > 0 ? 1 : 0);
