<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

// Add the Dolphin 8 version lines to the header of every PHP file.
// Usage: php tools/add_version_header.php src/Dolphin-v.7.4.2

$sRoot = rtrim($argv[1] ?? 'src/Dolphin-v.7.4.2', '/');
$sVer1 = ' * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY';
$sVer2 = ' * Coding assistant: Freebuff AI';
$sMark = 'Dolphin version 8 by Dannie Ray Jackson';
$sSkip = 'IMPORTANT: This is a commercial product';

$iChanged = 0;
$iHeader = 0;
$iNoPhp = 0;
$iSkip = 0;
$iAlready = 0;

$aFiles = [];
$oIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sRoot, FilesystemIterator::SKIP_DOTS));
foreach ($oIt as $oFile) {
    $sPath = str_replace('\\', '/', $oFile->getPathname());
    $sRel = substr($sPath, strlen($sRoot) + 1);
    if (substr($oFile->getFilename(), -4) !== '.php') continue;
    if (preg_match('#^(\.git|flash|cache|cache_public|tmp|backup)/#', $sRel)) continue;
    $aFiles[] = [$sPath, $sRel];
}
sort($aFiles);

foreach ($aFiles as [$sPath, $sRel]) {
    $s = file_get_contents($sPath);
    if ($s === false) continue;

    // Already has the line, or has a notice that forbids changes.
    if (strpos($s, $sMark) !== false) { $iAlready++; continue; }
    if (strpos($s, $sSkip) !== false) { $iSkip++; continue; }

    $sEol = (strpos($s, "\r\n") !== false) ? "\r\n" : "\n";

    // Case 1: the standard BoonEx CC-BY docblock. Add our lines before its end.
    if (preg_match('/^\s*\*[ \t]*Copyright \(c\) BoonEx Pty Limited.*\r?\n/m', $s)
        && preg_match('/^([ \t]*\*[ \t]*CC-BY License - http:\/\/creativecommons\.org\/licenses\/by\/3\.0\/[ \t]*\r?\n)/m', $s, $m)
        && strpos($s, $m[1]) < 2000) {
        $s = preg_replace(
            '/^([ \t]*\*[ \t]*CC-BY License - http:\/\/creativecommons\.org\/licenses\/by\/3\.0\/[ \t]*\r?\n)/m',
            '$1' . $sVer1 . $sEol . $sVer2 . $sEol,
            $s,
            1
        );
        $iHeader++;
    } else {
        // Case 2: no header. Add the block after the first PHP open tag.
        $iPos = strpos($s, '<?php');
        if ($iPos === false) { $iNoPhp++; continue; }
        $iPos += 5;
        $sBlock = $sEol . '/**' . $sEol . $sVer1 . $sEol . $sVer2 . $sEol . ' */';
        $s = substr($s, 0, $iPos) . $sBlock . substr($s, $iPos);
    }

    if (file_put_contents($sPath, $s) === false) {
        fwrite(STDERR, "FAILED: $sRel\n");
        continue;
    }
    $iChanged++;
}

echo "changed=$iChanged (standard header=$iHeader) already=$iAlready skipped_commercial=$iSkip no_php_tag=$iNoPhp\n";
