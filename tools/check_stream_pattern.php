<?php
/**
 * Check the live stream form patterns without a browser.
 * Run from the site root: php tools/check_stream_pattern.php
 */
chdir(isset($argv[1]) ? $argv[1] : '.');
require_once('inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/blogs/classes/BxBlogsStream.php');

$aCases = array(
    '',
    'http://localhost/dv8/',
    'https://stream.example.com/wowza/play.html?name=live',
    'http://stream.example.com:8080/live/stream.m3u8',
    'rtmp://stream.example.com/live/stream',
    'javascript:alert(1)',
    'https://evil.example.net/player',
    'http://stream.example.com.evil.net/live/stream.m3u8',
);

echo 'hosts=[' . getParam('bx_blogs_stream_hosts') . "]\n";
echo 'pattern=' . BxBlogsStream::getCheckerPattern() . "\n\n";

foreach ($aCases as $sUrl) {
    $bPreg = (bool)preg_match(BxBlogsStream::getCheckerPattern(), $sUrl);
    $bUrl = BxBlogsStream::isUrlAllowed($sUrl);
    printf("%-58s preg=%d helper=%d %s\n", "'" . $sUrl . "'", $bPreg, $bUrl, $bPreg === $bUrl ? '' : 'MISMATCH');
}
