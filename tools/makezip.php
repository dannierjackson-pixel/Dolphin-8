<?php
// Creates the patched distribution zip with ZipArchive.
// Usage: php tools/makezip.php
//
// The zip also stores unix file modes, because some cheap hosts have no chmod
// tool: most folders 755, most files 644, writable folders 777, writable
// files 666.
$src  = __DIR__ . '/../src/Dolphin-v.7.4.2';
$dest = __DIR__ . '/../Dolphin-v7.4.2-php8.zip';
$root = 'Dolphin-v.7.4.2';

if (!is_dir($src)) {
    fwrite(STDERR, "Missing source tree: $src\n");
    exit(1);
}
if (file_exists($dest)) {
    unlink($dest);
}

$zip = new ZipArchive();
if ($zip->open($dest, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Cannot create $dest\n");
    exit(1);
}

$src = rtrim(str_replace('\\', '/', realpath($src)), '/');
$dirIt = new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS);
$filter = new RecursiveCallbackFilterIterator($dirIt, function ($f) use ($src) {
    $path = str_replace('\\', '/', $f->getPathname());
    // Never put the git history in the release zip.
    if ($f->isDir() && $path === $src . '/.git')
        return false;

    $rel = ltrim(substr($path, strlen($src)), '/');

    // Never put local config, generated language files, caches or uploads in the release zip.
    if ($rel === 'inc/header.inc.php')
        return false;
    if (preg_match('#^langs/lang-[^/]+\.php$#', $rel))
        return false;
    if (preg_match('#^user[0-9]+\.php$#', $rel))
        return false;
    if (substr($rel, -4) === '.log')
        return false;

    $aRuntimeDirs = array(
        'cache/', 'cache_public/', 'tmp/', 'backup/', 'logs/',
        'modules/boonex/fmadserver/uploads/',
        'modules/boonex/videos/data/files/',
        'modules/boonex/sounds/data/files/',
        'modules/boonex/html5av/data/video_comments/',
        'modules/boonex/forum/classes/en/',
        'modules/boonex/forum/js/en/',
        'modules/boonex/forum/layout/base_en/',
        'modules/boonex/forum/layout/uni_en/',
    );
    foreach ($aRuntimeDirs as $sDir) {
        if (strpos($rel, $sDir) === 0 && basename($rel) !== '.htaccess')
            return false;
    }

    return true;
});
$it = new RecursiveIteratorIterator($filter, RecursiveIteratorIterator::SELF_FIRST);

$count = 0;
foreach ($it as $f) {
    $path = str_replace('\\', '/', $f->getPathname());
    $local = $root . '/' . ltrim(substr($path, strlen($src)), '/');
    if ($f->isDir()) {
        $zip->addEmptyDir($local);
    } else {
        $zip->addFile($path, $local);
        $count++;
    }
}

$zip->close();

// ---- Store the file modes in the central directory ----

function bx_zip_mode($sName, $bDir)
{
    // Items that PHP must write on the host.
    $aWritable = array(
        'backup/', 'cache/', 'cache_public/', 'langs/', 'tmp/', 'media/',
        'flash/modules/board/files/',
        'flash/modules/chat/files/',
        'flash/modules/im/files/',
        'flash/modules/mp3/files/',
        'flash/modules/photo/files/',
        'flash/modules/video/files/',
        'flash/modules/video_comments/files/',
        'modules/boonex/videos/data/files/',
        'modules/boonex/sounds/data/files/',
        'modules/boonex/html5av/data/video_comments/',
    );
    $sName = ltrim($sName, '/');
    foreach ($aWritable as $sDir) {
        if (strpos($sName, $sDir) === 0)
            return $bDir ? 0777 : 0666;
    }
    if (preg_match('#^flash/modules/[^/]+/xml/#', $sName))
        return $bDir ? 0777 : 0666;
    if ('sitemap.xml' === $sName || 'flash/modules/global/data/integration.dat' === $sName)
        return 0666;
    if (substr($sName, -4) === '.exe') // ffmpeg needs the exec bit
        return 0755;

    return $bDir ? 0755 : 0644;
}

$data = file_get_contents($dest);
$iEocd = strrpos($data, "PK\x05\x06");
if (false === $iEocd) {
    fwrite(STDERR, "No zip end record\n");
    exit(1);
}
$iCount = unpack('v', substr($data, $iEocd + 10, 2))[1];
$iPos = unpack('V', substr($data, $iEocd + 16, 4))[1];
$fp = fopen($dest, 'r+b');
for ($i = 0; $i < $iCount; $i++) {
    if (substr($data, $iPos, 4) !== "PK\x01\x02")
        break;
    $iNameLen    = unpack('v', substr($data, $iPos + 28, 2))[1];
    $iExtraLen   = unpack('v', substr($data, $iPos + 30, 2))[1];
    $iCommentLen = unpack('v', substr($data, $iPos + 32, 2))[1];
    $sName = substr($data, $iPos + 46, $iNameLen);
    $bDir = substr($sName, -1) === '/';
    if (strpos($sName, $root . '/') === 0)
        $sName = substr($sName, strlen($root) + 1);
    $iMode = bx_zip_mode($sName, $bDir);
    // unix host (3) and version 2.0, then the mode and the DOS folder bit
    fseek($fp, $iPos + 4);
    fwrite($fp, pack('v', 0x031E));
    fseek($fp, $iPos + 38);
    fwrite($fp, pack('V', ($iMode << 16) | ($bDir ? 0x10 : 0)));
    $iPos += 46 + $iNameLen + $iExtraLen + $iCommentLen;
}
fclose($fp);

printf("files=%d size=%d\n", $count, filesize($dest));
