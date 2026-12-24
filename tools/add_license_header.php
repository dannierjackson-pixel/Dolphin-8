<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

// Put the original BoonEx licence lines back above the version lines.
// Only for Dolphin files that have no licence at all. A file that is
// third party keeps its own notice.
// Usage: php tools/add_license_header.php src/Dolphin-v.7.4.2

$sRoot = rtrim($argv[1] ?? 'src/Dolphin-v.7.4.2', '/');
$sVer = ' * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY';
$sCopy = ' * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/';
$sLic = ' * CC-BY License - http://creativecommons.org/licenses/by/3.0/';

$iChanged = 0;
$iOther = 0;

$oIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sRoot, FilesystemIterator::SKIP_DOTS));
foreach ($oIt as $oFile) {
    $sPath = str_replace('\\', '/', $oFile->getPathname());
    $sRel = substr($sPath, strlen($sRoot) + 1);
    if (substr($oFile->getFilename(), -4) !== '.php') continue;
    if (preg_match('#^(\.git|flash|cache|cache_public|tmp|backup)/#', $sRel)) continue;

    $s = file_get_contents($sPath);
    if ($s === false || strpos($s, $sVer) === false) continue;
    if (strpos($s, 'BoonEx Pty Limited') !== false) continue;

    // A copyright notice at the top of the file belongs to someone else.
    if (stripos(substr($s, 0, 1500), 'copyright') !== false) {
        $iOther++;
        continue;
    }

    $sEol = (strpos($s, "\r\n") !== false) ? "\r\n" : "\n";
    $s = str_replace($sVer, $sCopy . $sEol . $sLic . $sEol . $sVer, $s);
    if (file_put_contents($sPath, $s) === false) {
        fwrite(STDERR, "FAILED: $sRel\n");
        continue;
    }
    $iChanged++;
}

echo "licence_added=$iChanged kept_other_notice=$iOther\n";
