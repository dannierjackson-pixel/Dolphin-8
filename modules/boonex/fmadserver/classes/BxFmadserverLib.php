<?php
/**
 * Family Market CMS - Client Ad Server
 * Shared helpers used by the Dolphin 8 module pages.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

if (!defined('ADS_ZONES'))
    define('ADS_ZONES', array('main', 'mobile', 'articles', 'sidebar', 'video'));

if (!defined('ADS_MAX_UPLOAD_BYTES'))
    define('ADS_MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

if (!defined('ADS_MAX_VIDEO_UPLOAD_BYTES'))
    define('ADS_MAX_VIDEO_UPLOAD_BYTES', 25 * 1024 * 1024);

if (!defined('ADS_MAX_VIDEO_DURATION'))
    define('ADS_MAX_VIDEO_DURATION', 60);

if (!defined('ADS_CLICK_DEDUPE_SECONDS'))
    define('ADS_CLICK_DEDUPE_SECONDS', 86400);

if (!defined('ADS_ALLOWED_VIDEO_TYPES'))
    define('ADS_ALLOWED_VIDEO_TYPES', array(
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ));

if (!defined('ADS_ALLOWED_IMAGE_TYPES'))
    define('ADS_ALLOWED_IMAGE_TYPES', array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ));

if (!defined('ADS_CURRENCY'))
    define('ADS_CURRENCY', 'USD');

if (!defined('ADS_TOPUP_PRESETS_CENTS'))
    define('ADS_TOPUP_PRESETS_CENTS', array(1000, 2500, 5000, 10000));

/**
 * HTML-escape a string for safe output.
 */
function fmads_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format integer cents as a currency string (e.g. 1234 -> "12.34").
 */
function fmads_dollars($cents)
{
    return number_format(((int)$cents) / 100, 2);
}

/**
 * Return the configured list of ad zones.
 */
function fmads_zones()
{
    return ADS_ZONES;
}

/**
 * Build a Dolphin module action URL.
 * Example: fmads_url('ad', array('id' => 5)) gives modules/?r=fmadserver/ad&id=5
 */
function fmads_url($sAction = '', $aParams = array())
{
    $sUrl = BX_DOL_URL_ROOT . 'modules/?r=fmadserver/';
    if ($sAction !== '') {
        $sAction = preg_replace_callback('/-([a-z])/', function ($m) {
            return strtoupper($m[1]);
        }, ltrim((string)$sAction, '/'));
        $sUrl .= $sAction;
    }
    if (!empty($aParams))
        $sUrl .= '&' . http_build_query($aParams);
    return $sUrl;
}

/**
 * Public URL of a file inside the module folder.
 */
function fmads_module_asset($sPath)
{
    $sHomeUrl = isset($GLOBALS['fmads_home_url']) && $GLOBALS['fmads_home_url']
        ? $GLOBALS['fmads_home_url']
        : BX_DOL_URL_ROOT . 'modules/boonex/fmadserver/';
    return rtrim($sHomeUrl, '/') . '/' . ltrim((string)$sPath, '/');
}

/**
 * Upload folder path and public URL.
 */
function fmads_upload_dir()
{
    $sPath = isset($GLOBALS['fmads_home_path']) && $GLOBALS['fmads_home_path']
        ? $GLOBALS['fmads_home_path'] . 'uploads/'
        : BX_DIRECTORY_PATH_MODULES . 'boonex/fmadserver/uploads/';
    return rtrim($sPath, '/\\') . DIRECTORY_SEPARATOR;
}

function fmads_upload_url()
{
    $sUrl = isset($GLOBALS['fmads_home_url']) && $GLOBALS['fmads_home_url']
        ? $GLOBALS['fmads_home_url'] . 'uploads/'
        : BX_DOL_URL_ROOT . 'modules/boonex/fmadserver/uploads/';
    return rtrim($sUrl, '/') . '/';
}

/**
 * Build a public URL for one uploaded ad file stored as "uploads/filename.ext".
 */
function fmads_upload_url_for($filePath)
{
    $path = ltrim((string)$filePath, '/');
    if (stripos($path, 'uploads/') === 0)
        $path = substr($path, 8);
    return fmads_upload_url() . rawurlencode($path);
}

/**
 * Build a public URL for an uploaded image stored as "uploads/filename.ext".
 */
function fmads_image_url($imagePath)
{
    return fmads_upload_url_for($imagePath);
}

/**
 * Check and store one uploaded ad image.
 * Returns the database path ("uploads/name.ext") when the file is good.
 */
function fmads_store_upload($file, &$error = null)
{
    $error = '';

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Choose an image file smaller than 2 MB.';
        return null;
    }

    if ((int)($file['size'] ?? 0) > ADS_MAX_UPLOAD_BYTES) {
        $error = 'The image must be no larger than 2 MB.';
        return null;
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    $allowed = ADS_ALLOWED_IMAGE_TYPES;

    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        $error = 'Upload a valid JPEG, PNG, GIF, or WebP image.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpPath);

    if (!is_string($mime) || !isset($allowed[$mime]) || @getimagesize($tmpPath) === false) {
        $error = 'Upload a valid JPEG, PNG, GIF, or WebP image.';
        return null;
    }

    $uploadDir = fmads_upload_dir();

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $error = 'Could not prepare the image upload directory.';
        return null;
    }

    if (!is_writable($uploadDir)) {
        $error = 'The image upload directory is not writable.';
        return null;
    }

    $filename = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
        $error = 'The image could not be saved.';
        return null;
    }

    return 'uploads/' . $filename;
}

/**
 * Check and store one uploaded ad video (MP4 or WebM).
 * Returns the database path ("uploads/name.ext") when the file is good.
 */
function fmads_store_video_upload($file, &$error = null)
{
    $error = '';

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Choose a video file smaller than 25 MB.';
        return null;
    }

    if ((int)($file['size'] ?? 0) > ADS_MAX_VIDEO_UPLOAD_BYTES) {
        $error = 'The video must be no larger than 25 MB.';
        return null;
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    $allowed = ADS_ALLOWED_VIDEO_TYPES;

    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        $error = 'Upload a valid MP4 or WebM video.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpPath);

    if (!is_string($mime) || !isset($allowed[$mime])) {
        $error = 'Upload a valid MP4 or WebM video.';
        return null;
    }

    $uploadDir = fmads_upload_dir();

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $error = 'Could not prepare the upload directory.';
        return null;
    }

    if (!is_writable($uploadDir)) {
        $error = 'The upload directory is not writable.';
        return null;
    }

    $filename = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
        $error = 'The video could not be saved.';
        return null;
    }

    return 'uploads/' . $filename;
}

/**
 * Read a big-endian unsigned integer from bytes.
 */
function fmads_be_uint($bytes)
{
    $value = 0;
    $len = strlen((string)$bytes);
    for ($i = 0; $i < $len; $i++)
        $value = ($value * 256) + ord($bytes[$i]);
    return $value;
}

/**
 * Read one MP4 box header at the current file position.
 */
function fmads_mp4_box($fh, $limit)
{
    $pos = ftell($fh);
    if ($pos === false || $pos + 8 > $limit)
        return null;

    $hdr = fread($fh, 8);
    if (!is_string($hdr) || strlen($hdr) < 8)
        return null;

    $sizeParts = unpack('N', substr($hdr, 0, 4));
    $size = (int)$sizeParts[1];
    $type = substr($hdr, 4, 4);
    $headerLen = 8;

    if ($size === 1) {
        if ($pos + 16 > $limit)
            return null;
        $ext = fread($fh, 8);
        if (!is_string($ext) || strlen($ext) < 8)
            return null;
        $hi = unpack('N', substr($ext, 0, 4));
        $lo = unpack('N', substr($ext, 4, 4));
        $size = ((int)$hi[1] * 4294967296) + (int)$lo[1];
        $headerLen = 16;
    } elseif ($size === 0) {
        $size = $limit - $pos;
    }

    if ($size < $headerLen || $pos + $size > $limit)
        return null;

    return array(
        'type' => $type,
        'payload_start' => $pos + $headerLen,
        'payload_len' => (int)$size - $headerLen,
        'next' => $pos + (int)$size,
    );
}

/**
 * Read bytes from one box payload, with an optional read limit.
 */
function fmads_mp4_payload($fh, $start, $len, $max = null)
{
    $readLen = $max === null ? $len : min($len, $max);
    fseek($fh, $start);
    if ($readLen <= 0)
        return '';
    $data = fread($fh, $readLen);
    return is_string($data) ? $data : null;
}

/**
 * Read timescale and duration from a movie or media header box.
 */
function fmads_mp4_time_header($fh, $start, $len)
{
    $data = fmads_mp4_payload($fh, $start, $len, 32);
    if (!is_string($data) || strlen($data) < 20)
        return null;

    $version = ord($data[0]);

    if ($version === 1) {
        if (strlen($data) < 32)
            return null;
        $timescale = fmads_be_uint(substr($data, 20, 4));
        $duration = fmads_be_uint(substr($data, 24, 8));
    } else {
        $timescale = fmads_be_uint(substr($data, 12, 4));
        $duration = fmads_be_uint(substr($data, 16, 4));
    }

    if ($timescale <= 0)
        return null;

    return array('timescale' => (int)$timescale, 'duration' => $duration);
}

/**
 * Read the track id from a tkhd box payload.
 */
function fmads_mp4_tkhd_track_id($fh, $start, $len)
{
    $data = fmads_mp4_payload($fh, $start, $len, 24);
    if (!is_string($data) || strlen($data) < 16)
        return 0;

    if (ord($data[0]) === 1) {
        if (strlen($data) < 24)
            return 0;
        return (int)fmads_be_uint(substr($data, 20, 4));
    }

    return (int)fmads_be_uint(substr($data, 12, 4));
}

/**
 * Read fragment duration, track timescales and default sample durations
 * from the moov box.
 */
function fmads_mp4_moov_info($fh, $start, $end)
{
    $info = array(
        'timescale' => 0,
        'duration' => 0,
        'mehd' => 0,
        'track_timescales' => array(),
        'trex_defaults' => array(),
        'track_seconds' => 0.0,
    );

    fseek($fh, $start);
    while (ftell($fh) < $end) {
        $child = fmads_mp4_box($fh, $end);
        if ($child === null)
            break;

        if ($child['type'] === 'mvhd') {
            $header = fmads_mp4_time_header($fh, $child['payload_start'], $child['payload_len']);
            if ($header !== null) {
                $info['timescale'] = $header['timescale'];
                $info['duration'] = $header['duration'];
            }
        } elseif ($child['type'] === 'mvex') {
            $mvexEnd = $child['payload_start'] + $child['payload_len'];
            fseek($fh, $child['payload_start']);
            while (ftell($fh) < $mvexEnd) {
                $sub = fmads_mp4_box($fh, $mvexEnd);
                if ($sub === null)
                    break;

                if ($sub['type'] === 'mehd') {
                    $data = fmads_mp4_payload($fh, $sub['payload_start'], $sub['payload_len'], 12);
                    if (is_string($data) && strlen($data) >= 8) {
                        $duration = ord($data[0]) === 1
                            ? (strlen($data) >= 12 ? fmads_be_uint(substr($data, 4, 8)) : 0)
                            : fmads_be_uint(substr($data, 4, 4));
                        if ($duration > 0)
                            $info['mehd'] = $duration;
                    }
                } elseif ($sub['type'] === 'trex') {
                    $data = fmads_mp4_payload($fh, $sub['payload_start'], $sub['payload_len'], 24);
                    if (is_string($data) && strlen($data) >= 16) {
                        $trackId = (int)fmads_be_uint(substr($data, 4, 4));
                        $defaultDuration = (int)fmads_be_uint(substr($data, 12, 4));
                        if ($trackId > 0)
                            $info['trex_defaults'][$trackId] = $defaultDuration;
                    }
                }

                fseek($fh, $sub['next']);
            }
        } elseif ($child['type'] === 'trak') {
            $trakEnd = $child['payload_start'] + $child['payload_len'];
            $trackId = 0;
            $mediaScale = 0;
            $mediaDuration = 0;
            fseek($fh, $child['payload_start']);

            while (ftell($fh) < $trakEnd) {
                $sub = fmads_mp4_box($fh, $trakEnd);
                if ($sub === null)
                    break;

                if ($sub['type'] === 'tkhd') {
                    $trackId = fmads_mp4_tkhd_track_id($fh, $sub['payload_start'], $sub['payload_len']);
                } elseif ($sub['type'] === 'mdia') {
                    $mdiaEnd = $sub['payload_start'] + $sub['payload_len'];
                    fseek($fh, $sub['payload_start']);
                    while (ftell($fh) < $mdiaEnd) {
                        $mdiaChild = fmads_mp4_box($fh, $mdiaEnd);
                        if ($mdiaChild === null)
                            break;
                        if ($mdiaChild['type'] === 'mdhd') {
                            $mdhd = fmads_mp4_time_header($fh, $mdiaChild['payload_start'], $mdiaChild['payload_len']);
                            if ($mdhd !== null) {
                                $mediaScale = $mdhd['timescale'];
                                $mediaDuration = $mdhd['duration'];
                            }
                        }
                        fseek($fh, $mdiaChild['next']);
                    }
                }

                fseek($fh, $sub['next']);
            }

            if ($trackId > 0 && $mediaScale > 0) {
                $info['track_timescales'][$trackId] = $mediaScale;
                if ($mediaDuration > 0) {
                    $seconds = $mediaDuration / $mediaScale;
                    if ($seconds > $info['track_seconds'])
                        $info['track_seconds'] = $seconds;
                }
            }
        }

        fseek($fh, $child['next']);
    }

    return $info;
}

/**
 * Read the duration in seconds from a segment index (sidx) box.
 */
function fmads_mp4_sidx_duration($fh, $start, $len)
{
    $data = fmads_mp4_payload($fh, $start, $len);
    if (!is_string($data) || strlen($data) < 24)
        return null;

    $version = ord($data[0]);
    $timescale = fmads_be_uint(substr($data, 8, 4));
    if ($timescale <= 0)
        return null;

    $entriesStart = $version === 1 ? 32 : 24;
    if (strlen($data) < $entriesStart)
        return null;

    $countData = unpack('n', substr($data, $entriesStart - 2, 2));
    $count = (int)$countData[1];
    $sum = 0;

    for ($i = 0; $i < $count; $i++) {
        $pos = $entriesStart + ($i * 12);
        if ($pos + 12 > strlen($data))
            break;
        $sum += fmads_be_uint(substr($data, $pos + 4, 4));
    }

    if ($sum <= 0)
        return null;

    return $sum / $timescale;
}

/**
 * Read the total sample duration from one trun box.
 */
function fmads_mp4_trun_duration($fh, $start, $len, $defaultDuration, &$known)
{
    $known = false;
    $data = fmads_mp4_payload($fh, $start, $len);
    if (!is_string($data) || strlen($data) < 8)
        return 0;

    $flagsData = unpack('N', substr($data, 0, 4));
    $flags = (int)$flagsData[1] & 0xFFFFFF;
    $sampleCount = fmads_be_uint(substr($data, 4, 4));
    if ($sampleCount > 10000000)
        return 0;

    $offset = 8;
    if ($flags & 0x000001)
        $offset += 4;
    if ($flags & 0x000004)
        $offset += 4;

    if ($flags & 0x000100) {
        $recordSize = 4
            + (($flags & 0x000200) ? 4 : 0)
            + (($flags & 0x000400) ? 4 : 0)
            + (($flags & 0x000800) ? 4 : 0);
        if ($offset + ($sampleCount * $recordSize) > strlen($data))
            return 0;
        $sum = 0;
        for ($i = 0; $i < $sampleCount; $i++)
            $sum += fmads_be_uint(substr($data, $offset + ($i * $recordSize), 4));
        $known = true;
        return $sum;
    }

    if ($defaultDuration > 0) {
        $known = true;
        return $sampleCount * $defaultDuration;
    }

    return 0;
}

/**
 * Add fragment sample durations from one moof box to per-track totals.
 */
function fmads_mp4_moof_collect($fh, $start, $end, $trexDefaults, &$trackTotals)
{
    fseek($fh, $start);
    while (ftell($fh) < $end) {
        $traf = fmads_mp4_box($fh, $end);
        if ($traf === null)
            break;

        if ($traf['type'] === 'traf') {
            $trafEnd = $traf['payload_start'] + $traf['payload_len'];
            $trackId = 0;
            $tfhdDefault = 0;
            $truns = array();
            fseek($fh, $traf['payload_start']);

            while (ftell($fh) < $trafEnd) {
                $child = fmads_mp4_box($fh, $trafEnd);
                if ($child === null)
                    break;

                if ($child['type'] === 'tfhd') {
                    $data = fmads_mp4_payload($fh, $child['payload_start'], $child['payload_len'], 64);
                    if (is_string($data) && strlen($data) >= 8) {
                        $flagsData = unpack('N', substr($data, 0, 4));
                        $flags = (int)$flagsData[1] & 0xFFFFFF;
                        $trackId = (int)fmads_be_uint(substr($data, 4, 4));
                        $offset = 8;
                        if ($flags & 0x000001)
                            $offset += 8;
                        if ($flags & 0x000002)
                            $offset += 4;
                        if (($flags & 0x000008) && strlen($data) >= $offset + 4) {
                            $tfhdDefault = fmads_be_uint(substr($data, $offset, 4));
                            $offset += 4;
                        }
                    }
                } elseif ($child['type'] === 'trun') {
                    $truns[] = array($child['payload_start'], $child['payload_len']);
                }

                fseek($fh, $child['next']);
            }

            if ($trackId > 0) {
                $defaultDuration = $tfhdDefault > 0
                    ? $tfhdDefault
                    : (isset($trexDefaults[$trackId]) ? (int)$trexDefaults[$trackId] : 0);
                if (!isset($trackTotals[$trackId]))
                    $trackTotals[$trackId] = 0;

                foreach ($truns as $trun) {
                    $known = false;
                    $sum = fmads_mp4_trun_duration($fh, $trun[0], $trun[1], $defaultDuration, $known);
                    if ($known)
                        $trackTotals[$trackId] += $sum;
                }
            }
        }

        fseek($fh, $traf['next']);
    }
}

/**
 * Read the duration in seconds from an MP4 file, including fragmented MP4.
 */
function fmads_mp4_duration($fh)
{
    $stat = fstat($fh);
    if (!$stat || empty($stat['size']))
        return null;
    $limit = (int)$stat['size'];

    $timescale = 0;
    $duration = 0;
    $mehd = 0;
    $trackTimescales = array();
    $trexDefaults = array();
    $trackSeconds = 0.0;
    $sidxSeconds = null;
    $trackTotals = array();

    fseek($fh, 0);
    while (ftell($fh) < $limit) {
        $box = fmads_mp4_box($fh, $limit);
        if ($box === null)
            break;

        if ($box['type'] === 'moov') {
            $info = fmads_mp4_moov_info($fh, $box['payload_start'], $box['payload_start'] + $box['payload_len']);
            $timescale = $info['timescale'];
            $duration = $info['duration'];
            $mehd = $info['mehd'];
            $trackTimescales = $info['track_timescales'];
            $trexDefaults = $info['trex_defaults'];
            $trackSeconds = $info['track_seconds'];
        } elseif ($box['type'] === 'sidx') {
            $seconds = fmads_mp4_sidx_duration($fh, $box['payload_start'], $box['payload_len']);
            if ($seconds !== null && $seconds > 0)
                $sidxSeconds = $sidxSeconds === null ? $seconds : $sidxSeconds + $seconds;
        } elseif ($box['type'] === 'moof') {
            fmads_mp4_moof_collect(
                $fh,
                $box['payload_start'],
                $box['payload_start'] + $box['payload_len'],
                $trexDefaults,
                $trackTotals
            );
        }

        fseek($fh, $box['next']);
    }

    $candidates = array();
    if ($timescale > 0 && $duration > 0)
        $candidates[] = $duration / $timescale;
    if ($trackSeconds > 0)
        $candidates[] = $trackSeconds;
    if ($timescale > 0 && $mehd > 0)
        $candidates[] = $mehd / $timescale;
    if ($sidxSeconds !== null && $sidxSeconds > 0)
        $candidates[] = $sidxSeconds;

    foreach ($trackTotals as $trackId => $total) {
        if ($total <= 0)
            continue;
        $scale = !empty($trackTimescales[$trackId]) ? $trackTimescales[$trackId] : $timescale;
        if ($scale > 0)
            $candidates[] = $total / $scale;
    }

    if ($candidates === array())
        return null;

    return max($candidates);
}

/**
 * Read one EBML element id at the current file position.
 */
function fmads_ebml_id($fh, $limit)
{
    $pos = ftell($fh);
    if ($pos === false || $pos + 1 > $limit)
        return null;

    $first = fread($fh, 1);
    if (!is_string($first) || $first === '')
        return null;

    $b = ord($first);
    if ($b & 0x80)
        $len = 1;
    elseif ($b & 0x40)
        $len = 2;
    elseif ($b & 0x20)
        $len = 3;
    elseif ($b & 0x10)
        $len = 4;
    else
        return null;

    if ($pos + $len > $limit)
        return null;

    $rest = $len > 1 ? fread($fh, $len - 1) : '';
    if (!is_string($rest) || strlen($rest) < $len - 1)
        return null;

    return $first . $rest;
}

/**
 * Read one EBML element size at the current file position.
 * Returns -1 when the size is unknown.
 */
function fmads_ebml_size($fh, $limit)
{
    $pos = ftell($fh);
    if ($pos === false || $pos + 1 > $limit)
        return null;

    $first = fread($fh, 1);
    if (!is_string($first) || $first === '')
        return null;

    $b = ord($first);
    $len = 0;
    for ($i = 1; $i <= 8; $i++) {
        if ($b & (1 << (8 - $i))) {
            $len = $i;
            break;
        }
    }
    if ($len === 0 || $pos + $len > $limit)
        return null;

    $rest = $len > 1 ? fread($fh, $len - 1) : '';
    if (!is_string($rest) || strlen($rest) < $len - 1)
        return null;

    $mask = (1 << (8 - $len)) - 1;
    $value = $b & $mask;
    $allOnes = $mask;
    for ($i = 0; $i < $len - 1; $i++) {
        $byte = ord($rest[$i]);
        $value = ($value * 256) + $byte;
        $allOnes = ($allOnes * 256) + 255;
    }

    return $value === $allOnes ? -1 : $value;
}

/**
 * Read duration in seconds from a WebM Segment Info element.
 */
function fmads_webm_info_duration($fh, $start, $end)
{
    $timecodeScale = 1000000;
    $duration = null;
    fseek($fh, $start);

    while (ftell($fh) < $end) {
        $id = fmads_ebml_id($fh, $end);
        if ($id === null)
            return null;
        $size = fmads_ebml_size($fh, $end);
        if ($size === null || $size < 0)
            return null;
        $dataStart = ftell($fh);
        if ($dataStart + $size > $end)
            return null;

        if ($id === "\x2A\xD7\xB1") {
            if ($size < 1 || $size > 8)
                return null;
            $bytes = fread($fh, $size);
            if (!is_string($bytes) || strlen($bytes) < $size)
                return null;
            $timecodeScale = fmads_be_uint($bytes);
        } elseif ($id === "\x44\x89") {
            if ($size === 4) {
                $bytes = fread($fh, 4);
                if (!is_string($bytes) || strlen($bytes) < 4)
                    return null;
                $value = unpack('G', $bytes);
                $duration = (float)$value[1];
            } elseif ($size === 8) {
                $bytes = fread($fh, 8);
                if (!is_string($bytes) || strlen($bytes) < 8)
                    return null;
                $value = unpack('E', $bytes);
                $duration = (float)$value[1];
            } else {
                return null;
            }
        }

        fseek($fh, $dataStart + $size);
    }

    if ($duration === null || $timecodeScale <= 0 || !is_finite($duration) || $duration <= 0)
        return null;

    return ($duration * $timecodeScale) / 1000000000.0;
}

/**
 * Read the duration in seconds from a WebM file.
 */
function fmads_webm_duration($fh)
{
    $stat = fstat($fh);
    if (!$stat || empty($stat['size']))
        return null;
    $limit = (int)$stat['size'];

    fseek($fh, 0);
    while (ftell($fh) < $limit) {
        $id = fmads_ebml_id($fh, $limit);
        if ($id === null)
            return null;
        $size = fmads_ebml_size($fh, $limit);
        if ($size === null)
            return null;
        $dataStart = ftell($fh);

        if ($id === "\x18\x53\x80\x67") {
            $segEnd = $size < 0 ? $limit : min($limit, $dataStart + $size);

            while (ftell($fh) < $segEnd) {
                $childId = fmads_ebml_id($fh, $segEnd);
                if ($childId === null)
                    return null;
                $childSize = fmads_ebml_size($fh, $segEnd);
                if ($childSize === null)
                    return null;
                $childStart = ftell($fh);

                if ($childId === "\x15\x49\xA9\x66") {
                    if ($childSize < 0 || $childStart + $childSize > $segEnd)
                        return null;
                    return fmads_webm_info_duration($fh, $childStart, $childStart + $childSize);
                }

                if ($childId === "\x1F\x43\xB6\x75" || $childSize < 0)
                    return null;

                fseek($fh, $childStart + $childSize);
            }

            return null;
        }

        if ($size < 0 || $dataStart + $size > $limit)
            return null;
        fseek($fh, $dataStart + $size);
    }

    return null;
}

/**
 * Check the uploaded video length on the server and return whole seconds.
 * Returns null and sets $error when the file has no readable length or is too long.
 */
function fmads_video_duration_seconds($uploadPath, &$error = null)
{
    $error = '';

    $base = realpath(fmads_upload_dir());
    if ($base === false) {
        $error = 'The uploaded video could not be found.';
        return null;
    }

    $rel = ltrim((string)$uploadPath, '/');
    if (stripos($rel, 'uploads/') === 0)
        $rel = substr($rel, 8);

    $file = realpath($base . DIRECTORY_SEPARATOR . $rel);
    if ($file === false || !is_file($file) || strpos($file, $base . DIRECTORY_SEPARATOR) !== 0) {
        $error = 'The uploaded video could not be found.';
        return null;
    }

    $fh = @fopen($file, 'rb');
    if (!$fh) {
        $error = 'The uploaded video could not be read.';
        return null;
    }

    $magic = fread($fh, 4);
    rewind($fh);

    if ($magic === "\x1A\x45\xDF\xA3")
        $seconds = fmads_webm_duration($fh);
    else
        $seconds = fmads_mp4_duration($fh);

    fclose($fh);

    if ($seconds === null || !is_finite($seconds) || $seconds <= 0) {
        $error = 'Could not read the video length. Use a standard MP4 or WebM file.';
        return null;
    }

    if ($seconds > ADS_MAX_VIDEO_DURATION + 0.05) {
        $error = 'The video is ' . round($seconds) . ' seconds long. The limit is 60 seconds.';
        return null;
    }

    $rounded = (int)round($seconds);
    if ($rounded < 1)
        $rounded = 1;
    if ($rounded > ADS_MAX_VIDEO_DURATION)
        $rounded = ADS_MAX_VIDEO_DURATION;

    return $rounded;
}

/**
 * Remove one stored ad file. Files outside the uploads folder are never touched.
 */
function fmads_delete_image($imagePath)
{
    $base = realpath(fmads_upload_dir());
    if ($base === false)
        return;

    $rel = ltrim((string)$imagePath, '/');
    if (stripos($rel, 'uploads/') === 0)
        $rel = substr($rel, 8);

    $target = realpath($base . DIRECTORY_SEPARATOR . $rel);
    if ($target === false || !is_file($target))
        return;

    if (strpos($target, $base . DIRECTORY_SEPARATOR) !== 0)
        return;

    @unlink($target);
}

/**
 * Build the click-tracking URL for an ad id.
 */
function fmads_click_url($adId)
{
    return fmads_url('clickAd', array('id' => (int)$adId));
}

/**
 * Simple boolean check that a value is a valid http(s) URL of reasonable length.
 */
function fmads_is_http_url($url, $maxLen = 2048)
{
    $url = (string)$url;
    if ($url === '' || strlen($url) > $maxLen)
        return false;
    if (filter_var($url, FILTER_VALIDATE_URL) === false)
        return false;
    $scheme = parse_url($url, PHP_URL_SCHEME);
    return in_array($scheme, array('http', 'https'), true);
}

/**
 * Read one ad server setting from the module settings table.
 */
function fmads_setting_get($pdo, $key, $default = '')
{
    try {
        $stmt = $pdo->prepare(
            'SELECT setting_value FROM `bx_fmadserver_settings` WHERE setting_key = :key LIMIT 1'
        );
        $stmt->execute(array('key' => $key));
        $row = $stmt->fetch();
        if ($row !== false && isset($row['setting_value']))
            return (string)$row['setting_value'];
    } catch (Throwable $e) {
        // Table not available yet.
    }
    return $default;
}

/**
 * Save one ad server setting.
 */
function fmads_setting_set($pdo, $key, $value)
{
    $stmt = $pdo->prepare(
        'INSERT INTO `bx_fmadserver_settings` (setting_key, setting_value)
         VALUES (:key, :value)
         ON DUPLICATE KEY UPDATE setting_value = :value2'
    );
    $stmt->execute(array(
        'key' => $key,
        'value' => (string)$value,
        'value2' => (string)$value,
    ));
}

/**
 * Geo targeting helpers.
 * Local mode reads a MaxMind DB (.mmdb) file on this server and never sends
 * the visitor IP to another server. Traffic mode reuses the Traffic Stats
 * location source and its cache.
 */
function fmads_require_traffic_helpers()
{
    if (!defined('BX_DIRECTORY_PATH_INC'))
        return;

    $sTraffic = BX_DIRECTORY_PATH_INC . 'traffic.inc.php';
    if (!function_exists('bx_traffic_geo_resolve') && is_file($sTraffic))
        require_once($sTraffic);

    $sReader = BX_DIRECTORY_PATH_INC . 'traffic_geoip.inc.php';
    if (!class_exists('BxTrafficGeoIpReader') && is_file($sReader))
        require_once($sReader);
}

/**
 * Empty geo answer.
 */
function fmads_geo_empty()
{
    return array(
        'country_code' => '',
        'country_name' => '',
        'region_code' => '',
        'region_name' => '',
    );
}

/**
 * ISO 3166-1 alpha-2 country codes and English names.
 */
function fmads_countries()
{
    return array(
        'AD' => 'Andorra', 'AE' => 'United Arab Emirates', 'AF' => 'Afghanistan',
        'AG' => 'Antigua and Barbuda', 'AI' => 'Anguilla', 'AL' => 'Albania',
        'AM' => 'Armenia', 'AO' => 'Angola', 'AQ' => 'Antarctica', 'AR' => 'Argentina',
        'AS' => 'American Samoa', 'AT' => 'Austria', 'AU' => 'Australia', 'AW' => 'Aruba',
        'AX' => 'Aland Islands', 'AZ' => 'Azerbaijan', 'BA' => 'Bosnia and Herzegovina',
        'BB' => 'Barbados', 'BD' => 'Bangladesh', 'BE' => 'Belgium', 'BF' => 'Burkina Faso',
        'BG' => 'Bulgaria', 'BH' => 'Bahrain', 'BI' => 'Burundi', 'BJ' => 'Benin',
        'BL' => 'Saint Barthelemy', 'BM' => 'Bermuda', 'BN' => 'Brunei',
        'BO' => 'Bolivia', 'BQ' => 'Caribbean Netherlands', 'BR' => 'Brazil',
        'BS' => 'Bahamas', 'BT' => 'Bhutan', 'BV' => 'Bouvet Island', 'BW' => 'Botswana',
        'BY' => 'Belarus', 'BZ' => 'Belize', 'CA' => 'Canada', 'CC' => 'Cocos (Keeling) Islands',
        'CD' => 'DR Congo', 'CF' => 'Central African Republic', 'CG' => 'Congo',
        'CH' => 'Switzerland', 'CI' => 'Ivory Coast', 'CK' => 'Cook Islands', 'CL' => 'Chile',
        'CM' => 'Cameroon', 'CN' => 'China', 'CO' => 'Colombia', 'CR' => 'Costa Rica',
        'CU' => 'Cuba', 'CV' => 'Cape Verde', 'CW' => 'Curacao', 'CX' => 'Christmas Island',
        'CY' => 'Cyprus', 'CZ' => 'Czechia', 'DE' => 'Germany', 'DJ' => 'Djibouti',
        'DK' => 'Denmark', 'DM' => 'Dominica', 'DO' => 'Dominican Republic', 'DZ' => 'Algeria',
        'EC' => 'Ecuador', 'EE' => 'Estonia', 'EG' => 'Egypt', 'EH' => 'Western Sahara',
        'ER' => 'Eritrea', 'ES' => 'Spain', 'ET' => 'Ethiopia', 'FI' => 'Finland',
        'FJ' => 'Fiji', 'FK' => 'Falkland Islands', 'FM' => 'Micronesia',
        'FO' => 'Faroe Islands', 'FR' => 'France', 'GA' => 'Gabon', 'GB' => 'United Kingdom',
        'GD' => 'Grenada', 'GE' => 'Georgia', 'GF' => 'French Guiana', 'GG' => 'Guernsey',
        'GH' => 'Ghana', 'GI' => 'Gibraltar', 'GL' => 'Greenland', 'GM' => 'Gambia',
        'GN' => 'Guinea', 'GP' => 'Guadeloupe', 'GQ' => 'Equatorial Guinea', 'GR' => 'Greece',
        'GS' => 'South Georgia and the South Sandwich Islands', 'GT' => 'Guatemala',
        'GU' => 'Guam', 'GW' => 'Guinea-Bissau', 'GY' => 'Guyana', 'HK' => 'Hong Kong',
        'HM' => 'Heard Island and McDonald Islands', 'HN' => 'Honduras', 'HR' => 'Croatia',
        'HT' => 'Haiti', 'HU' => 'Hungary', 'ID' => 'Indonesia', 'IE' => 'Ireland',
        'IL' => 'Israel', 'IM' => 'Isle of Man', 'IN' => 'India',
        'IO' => 'British Indian Ocean Territory', 'IQ' => 'Iraq', 'IR' => 'Iran',
        'IS' => 'Iceland', 'IT' => 'Italy', 'JE' => 'Jersey', 'JM' => 'Jamaica',
        'JO' => 'Jordan', 'JP' => 'Japan', 'KE' => 'Kenya', 'KG' => 'Kyrgyzstan',
        'KH' => 'Cambodia', 'KI' => 'Kiribati', 'KM' => 'Comoros',
        'KN' => 'Saint Kitts and Nevis', 'KP' => 'North Korea', 'KR' => 'South Korea',
        'KW' => 'Kuwait', 'KY' => 'Cayman Islands', 'KZ' => 'Kazakhstan', 'LA' => 'Laos',
        'LB' => 'Lebanon', 'LC' => 'Saint Lucia', 'LI' => 'Liechtenstein', 'LK' => 'Sri Lanka',
        'LR' => 'Liberia', 'LS' => 'Lesotho', 'LT' => 'Lithuania', 'LU' => 'Luxembourg',
        'LV' => 'Latvia', 'LY' => 'Libya', 'MA' => 'Morocco', 'MC' => 'Monaco',
        'MD' => 'Moldova', 'ME' => 'Montenegro', 'MF' => 'Saint Martin', 'MG' => 'Madagascar',
        'MH' => 'Marshall Islands', 'MK' => 'North Macedonia', 'ML' => 'Mali',
        'MM' => 'Myanmar', 'MN' => 'Mongolia', 'MO' => 'Macao',
        'MP' => 'Northern Mariana Islands', 'MQ' => 'Martinique', 'MR' => 'Mauritania',
        'MS' => 'Montserrat', 'MT' => 'Malta', 'MU' => 'Mauritius', 'MV' => 'Maldives',
        'MW' => 'Malawi', 'MX' => 'Mexico', 'MY' => 'Malaysia', 'MZ' => 'Mozambique',
        'NA' => 'Namibia', 'NC' => 'New Caledonia', 'NE' => 'Niger', 'NF' => 'Norfolk Island',
        'NG' => 'Nigeria', 'NI' => 'Nicaragua', 'NL' => 'Netherlands', 'NO' => 'Norway',
        'NP' => 'Nepal', 'NR' => 'Nauru', 'NU' => 'Niue', 'NZ' => 'New Zealand', 'OM' => 'Oman',
        'PA' => 'Panama', 'PE' => 'Peru', 'PF' => 'French Polynesia', 'PG' => 'Papua New Guinea',
        'PH' => 'Philippines', 'PK' => 'Pakistan', 'PL' => 'Poland',
        'PM' => 'Saint Pierre and Miquelon', 'PN' => 'Pitcairn Islands', 'PR' => 'Puerto Rico',
        'PS' => 'Palestine', 'PT' => 'Portugal', 'PW' => 'Palau', 'PY' => 'Paraguay',
        'QA' => 'Qatar', 'RE' => 'Reunion', 'RO' => 'Romania', 'RS' => 'Serbia',
        'RU' => 'Russia', 'RW' => 'Rwanda', 'SA' => 'Saudi Arabia', 'SB' => 'Solomon Islands',
        'SC' => 'Seychelles', 'SD' => 'Sudan', 'SE' => 'Sweden', 'SG' => 'Singapore',
        'SH' => 'Saint Helena', 'SI' => 'Slovenia', 'SJ' => 'Svalbard and Jan Mayen',
        'SK' => 'Slovakia', 'SL' => 'Sierra Leone', 'SM' => 'San Marino', 'SN' => 'Senegal',
        'SO' => 'Somalia', 'SR' => 'Suriname', 'SS' => 'South Sudan',
        'ST' => 'Sao Tome and Principe', 'SV' => 'El Salvador', 'SX' => 'Sint Maarten',
        'SY' => 'Syria', 'SZ' => 'Eswatini', 'TC' => 'Turks and Caicos Islands',
        'TD' => 'Chad', 'TF' => 'French Southern Territories', 'TG' => 'Togo',
        'TH' => 'Thailand', 'TJ' => 'Tajikistan', 'TK' => 'Tokelau', 'TL' => 'Timor-Leste',
        'TM' => 'Turkmenistan', 'TN' => 'Tunisia', 'TO' => 'Tonga', 'TR' => 'Turkey',
        'TT' => 'Trinidad and Tobago', 'TV' => 'Tuvalu', 'TW' => 'Taiwan',
        'TZ' => 'Tanzania', 'UA' => 'Ukraine', 'UG' => 'Uganda',
        'UM' => 'United States Minor Outlying Islands', 'US' => 'United States', 'UY' => 'Uruguay',
        'UZ' => 'Uzbekistan', 'VA' => 'Vatican City', 'VC' => 'Saint Vincent and the Grenadines',
        'VE' => 'Venezuela', 'VG' => 'British Virgin Islands', 'VI' => 'U.S. Virgin Islands',
        'VN' => 'Vietnam', 'VU' => 'Vanuatu', 'WF' => 'Wallis and Futuna', 'WS' => 'Samoa',
        'YE' => 'Yemen', 'YT' => 'Mayotte', 'ZA' => 'South Africa', 'ZM' => 'Zambia',
        'ZW' => 'Zimbabwe',
    );
}

/**
 * Country name for an ISO code, or the code itself when it is unknown.
 */
function fmads_country_name($sCode)
{
    $sCode = strtoupper(trim((string)$sCode));
    if ($sCode === '')
        return '';
    $aCountries = fmads_countries();
    return isset($aCountries[$sCode]) ? $aCountries[$sCode] : $sCode;
}

/**
 * US states and Canadian provinces/territories as country-region options.
 */
function fmads_region_options()
{
    fmads_require_traffic_helpers();

    $aStates = function_exists('bx_traffic_us_states') ? bx_traffic_us_states() : array();
    $aProvinces = function_exists('bx_traffic_ca_provinces') ? bx_traffic_ca_provinces() : array();

    if (empty($aStates)) {
        $aStates = array(
            'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas',
            'CA' => 'California', 'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware',
            'DC' => 'District of Columbia', 'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii',
            'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa',
            'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine',
            'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota',
            'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska',
            'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico',
            'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio',
            'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island',
            'SC' => 'South Carolina', 'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas',
            'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia', 'WA' => 'Washington',
            'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
        );
    }
    if (empty($aProvinces)) {
        $aProvinces = array(
            'AB' => 'Alberta', 'BC' => 'British Columbia', 'MB' => 'Manitoba',
            'NB' => 'New Brunswick', 'NL' => 'Newfoundland and Labrador', 'NS' => 'Nova Scotia',
            'NT' => 'Northwest Territories', 'NU' => 'Nunavut', 'ON' => 'Ontario',
            'PE' => 'Prince Edward Island', 'QC' => 'Quebec', 'SK' => 'Saskatchewan',
            'YT' => 'Yukon',
        );
    }

    $aOptions = array();
    foreach ($aStates as $sCode => $sName)
        $aOptions['US-' . strtoupper($sCode)] = $sName . ' (US-' . strtoupper($sCode) . ')';
    foreach ($aProvinces as $sCode => $sName)
        $aOptions['CA-' . strtoupper($sCode)] = $sName . ' (CA-' . strtoupper($sCode) . ')';

    return $aOptions;
}

/**
 * Region name for a country and region code.
 */
function fmads_region_name($sCountry, $sRegion, $sFallback = '')
{
    $sCountry = strtoupper(trim((string)$sCountry));
    $sRegion = strtoupper(trim((string)$sRegion));
    if ($sCountry === '' || $sRegion === '')
        return (string)$sFallback;

    $aOptions = fmads_region_options();
    $sKey = $sCountry . '-' . $sRegion;
    if (isset($aOptions[$sKey])) {
        $sName = $aOptions[$sKey];
        $iPos = strrpos($sName, ' (');
        return $iPos === false ? $sName : substr($sName, 0, $iPos);
    }
    return $sFallback !== '' ? (string)$sFallback : $sRegion;
}

/**
 * Normalize selected target codes from an array or comma/newline string.
 */
function fmads_normalize_target_list($mixed, $allowed, $maxLen = 0)
{
    $aAllowed = array();
    foreach ((array)$allowed as $mKey => $mValue) {
        if (is_int($mKey))
            $aAllowed[strtoupper(trim((string)$mValue))] = true;
        else
            $aAllowed[strtoupper(trim((string)$mKey))] = true;
    }

    if (is_array($mixed)) {
        $aRaw = $mixed;
    } else {
        $aRaw = preg_split('/[\s,;]+/', (string)$mixed, -1, PREG_SPLIT_NO_EMPTY);
    }

    $aOut = array();
    foreach ($aRaw as $mValue) {
        if (is_array($mValue))
            continue;
        $sCode = strtoupper(trim((string)$mValue));
        if ($sCode === '' || !isset($aAllowed[$sCode]) || in_array($sCode, $aOut, true))
            continue;
        if ($maxLen > 0) {
            $sCandidate = implode(',', array_merge($aOut, array($sCode)));
            if (strlen($sCandidate) > $maxLen)
                continue;
        }
        $aOut[] = $sCode;
    }
    return implode(',', $aOut);
}

/**
 * True when an ad's location targets match the visitor location.
 */
function fmads_ad_matches_geo($targetCountries, $targetRegions, $geo)
{
    $sCountries = trim((string)$targetCountries);
    $sRegions = trim((string)$targetRegions);
    if ($sCountries === '' && $sRegions === '')
        return true;

    if (!is_array($geo))
        $geo = fmads_geo_empty();
    $sCountry = strtoupper(trim((string)($geo['country_code'] ?? '')));
    if ($sCountry === '')
        return false;

    $aCountries = $sCountries === '' ? array() : array_filter(array_map('trim', explode(',', strtoupper($sCountries))));
    if (in_array($sCountry, $aCountries, true))
        return true;

    $sRegion = strtoupper(trim((string)($geo['region_code'] ?? '')));
    if ($sRegion === '' || $sRegions === '')
        return false;
    $aRegions = array_filter(array_map('trim', explode(',', strtoupper($sRegions))));
    return in_array($sCountry . '-' . $sRegion, $aRegions, true);
}

/**
 * Human readable text for an ad's location targets.
 */
function fmads_targeting_text($targetCountries, $targetRegions)
{
    $aCountries = array_filter(array_map('trim', explode(',', strtoupper((string)$targetCountries))));
    $aRegions = array_filter(array_map('trim', explode(',', strtoupper((string)$targetRegions))));
    if (empty($aCountries) && empty($aRegions))
        return 'All locations';

    $aRegionOptions = fmads_region_options();
    $aParts = array();
    if (!empty($aCountries)) {
        $aNames = array();
        foreach ($aCountries as $sCode)
            $aNames[] = fmads_country_name($sCode) . ' (' . $sCode . ')';
        $aParts[] = 'Countries: ' . implode(', ', $aNames);
    }
    if (!empty($aRegions)) {
        $aNames = array();
        foreach ($aRegions as $sKey)
            $aNames[] = isset($aRegionOptions[$sKey]) ? $aRegionOptions[$sKey] : $sKey;
        $aParts[] = 'Regions: ' . implode(', ', $aNames);
    }
    return implode('; ', $aParts);
}

/**
 * Resolve a local GeoIP database file path.
 */
function fmads_geo_local_path($sFile)
{
    $sFile = trim((string)$sFile);
    if ($sFile === '')
        return '';

    fmads_require_traffic_helpers();
    if (function_exists('bx_traffic_geo_local_path'))
        return bx_traffic_geo_local_path($sFile);

    if ($sFile[0] === '/' || substr($sFile, 0, 2) === '\\\\')
        return $sFile;
    if (strlen($sFile) > 2 && ctype_alpha($sFile[0]) && $sFile[1] === ':' && ($sFile[2] === '\\' || $sFile[2] === '/'))
        return $sFile;

    $sRoot = defined('BX_DIRECTORY_PATH_ROOT') ? BX_DIRECTORY_PATH_ROOT : dirname(__DIR__, 4) . DIRECTORY_SEPARATOR;
    $sRelative = str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $sFile);
    return rtrim($sRoot, '/\\') . DIRECTORY_SEPARATOR . ltrim($sRelative, '/\\');
}

/**
 * Validate a local GeoIP database file and return its details.
 */
function fmads_geo_local_validate($sFile)
{
    $sFile = trim((string)$sFile);
    $sPath = fmads_geo_local_path($sFile);
    if ($sFile === '')
        return array('ok' => false, 'path' => '', 'desc' => '', 'build' => 0, 'error' => 'Enter the server path of the GeoIP database file.');
    if ($sPath === '' || !is_file($sPath) || !is_readable($sPath))
        return array('ok' => false, 'path' => $sPath, 'desc' => '', 'build' => 0, 'error' => 'The GeoIP database file was not found or is not readable: ' . $sPath);

    fmads_require_traffic_helpers();
    if (!class_exists('BxTrafficGeoIpReader'))
        return array('ok' => false, 'path' => $sPath, 'desc' => '', 'build' => 0, 'error' => 'The local GeoIP reader is not available.');

    try {
        $oReader = new BxTrafficGeoIpReader($sPath);
        $aMeta = $oReader->getMetadata();
        return array(
            'ok' => true,
            'path' => $sPath,
            'desc' => (string)$oReader->getDescription(),
            'build' => (int)($aMeta['build_epoch'] ?? 0),
            'error' => '',
        );
    } catch (Throwable $e) {
        return array('ok' => false, 'path' => $sPath, 'desc' => '', 'build' => 0, 'error' => $e->getMessage());
    }
}

/**
 * Convert an MMDB record into the geo array used by the module.
 */
function fmads_geo_from_mmdb_record($aRecord)
{
    if (!is_array($aRecord))
        return fmads_geo_empty();

    fmads_require_traffic_helpers();
    if (function_exists('bx_traffic_geo_from_mmdb_record'))
        return bx_traffic_geo_from_mmdb_record($aRecord);

    $aGeo = fmads_geo_empty();
    foreach (array('country', 'registered_country') as $sKey) {
        if (!empty($aRecord[$sKey]['iso_code'])) {
            $aGeo['country_code'] = strtoupper(substr((string)$aRecord[$sKey]['iso_code'], 0, 2));
            $aGeo['country_name'] = fmads_country_name($aGeo['country_code']);
            break;
        }
    }
    if ($aGeo['country_code'] === '')
        return fmads_geo_empty();
    if (!empty($aRecord['subdivisions'][0]['iso_code'])) {
        $aGeo['region_code'] = strtoupper(substr((string)$aRecord['subdivisions'][0]['iso_code'], 0, 16));
        $aGeo['region_name'] = fmads_region_name($aGeo['country_code'], $aGeo['region_code']);
    }
    return $aGeo;
}

/**
 * Look up one visitor IP in a local MaxMind DB file. Never uses the network.
 */
function fmads_local_geo_lookup($sIp, $sFile)
{
    $aEmpty = fmads_geo_empty();
    $sPath = fmads_geo_local_path($sFile);
    if ($sPath === '' || !is_file($sPath) || !is_readable($sPath))
        return $aEmpty;

    fmads_require_traffic_helpers();
    if (!class_exists('BxTrafficGeoIpReader'))
        return $aEmpty;

    try {
        $oReader = new BxTrafficGeoIpReader($sPath);
        $aRecord = $oReader->lookup($sIp);
    } catch (Throwable $e) {
        return $aEmpty;
    }
    if (!is_array($aRecord))
        return $aEmpty;
    return fmads_geo_from_mmdb_record($aRecord);
}

/**
 * Visitor IP address (Cloudflare header first).
 */
function fmads_client_ip()
{
    $aCandidates = array();
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']))
        $aCandidates[] = $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['REMOTE_ADDR']))
        $aCandidates[] = $_SERVER['REMOTE_ADDR'];
    foreach ($aCandidates as $sIp) {
        $sIp = trim((string)$sIp);
        if (filter_var($sIp, FILTER_VALIDATE_IP))
            return $sIp;
    }
    return '';
}

function fmads_is_public_ip($sIp)
{
    $sIp = trim((string)$sIp);
    if ($sIp === '')
        return false;
    if (function_exists('bx_traffic_is_public_ip'))
        return bx_traffic_is_public_ip($sIp);
    return filter_var($sIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * Country/region from Cloudflare or server GeoIP headers, or null when absent.
 */
function fmads_geo_from_headers()
{
    $sCountry = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? '')));
    $sRegion = strtoupper(trim((string)($_SERVER['HTTP_CF_REGION'] ?? $_SERVER['GEOIP_REGION'] ?? '')));
    if ($sCountry === '' || $sCountry === 'XX' || $sCountry === 'T1')
        return null;
    if (in_array($sCountry, array('US', 'CA'), true) && $sRegion === '')
        return null;
    return array(
        'country_code' => $sCountry,
        'country_name' => fmads_country_name($sCountry),
        'region_code' => substr($sRegion, 0, 16),
        'region_name' => fmads_region_name($sCountry, $sRegion),
    );
}

/**
 * Resolve the current visitor location for ad targeting.
 */
function fmads_visitor_geo($pdo = null)
{
    $aEmpty = fmads_geo_empty();
    fmads_require_traffic_helpers();

    $sIp = fmads_client_ip();
    if ($sIp === '' || !fmads_is_public_ip($sIp))
        return $aEmpty;

    $aHeaders = fmads_geo_from_headers();
    if (is_array($aHeaders))
        return $aHeaders;

    if ($pdo === null) {
        if (!empty($GLOBALS['fmads_pdo']))
            $pdo = $GLOBALS['fmads_pdo'];
        elseif (!empty($GLOBALS['MySQL']) && is_object($GLOBALS['MySQL']))
            $pdo = $GLOBALS['MySQL']->getLink();
    }

    $sSource = $pdo ? fmads_setting_get($pdo, 'geo_source', 'traffic') : 'traffic';
    $sFile = $pdo ? fmads_setting_get($pdo, 'geo_file', '') : '';

    if ($sSource === 'local') {
        // Local mode never falls back to an online lookup.
        return fmads_local_geo_lookup($sIp, $sFile);
    }

    if (function_exists('bx_traffic_tables_exist') && bx_traffic_tables_exist() && function_exists('bx_traffic_geo_for_visitor'))
        return bx_traffic_geo_for_visitor($sIp);
    if (function_exists('bx_traffic_geo_resolve'))
        return bx_traffic_geo_resolve($sIp);
    return $aEmpty;
}

/**
 * Status text for the Ad Server admin GeoIP section.
 */
function fmads_geo_admin_status($pdo, $sSource, $sFile)
{
    fmads_require_traffic_helpers();

    if ($sSource === 'local') {
        $aCheck = fmads_geo_local_validate($sFile);
        if (empty($aCheck['ok']))
            return 'Local GeoIP problem: ' . $aCheck['error'] . ' Locations stay Unknown and geo-targeted ads are not served. No online lookup is used.';
        return 'Current file: ' . $aCheck['path'] . ' (' . $aCheck['desc']
            . (!empty($aCheck['build']) ? ', built ' . date('Y-m-d', (int)$aCheck['build']) : '')
            . '). Local mode never sends a visitor IP to another server.';
    }

    if (function_exists('bx_traffic_geo_settings')) {
        $aTraffic = bx_traffic_geo_settings(true);
        if (($aTraffic['source'] ?? 'online') === 'local') {
            $aCheck = fmads_geo_local_validate((string)($aTraffic['file'] ?? ''));
            if (empty($aCheck['ok']))
                return 'Traffic Stats uses a local GeoIP file, but it has a problem: ' . $aCheck['error'] . ' Locations stay Unknown and geo-targeted ads are not served.';
            return 'Traffic Stats local GeoIP file: ' . $aCheck['path'] . ' (' . $aCheck['desc']
                . (!empty($aCheck['build']) ? ', built ' . date('Y-m-d', (int)$aCheck['build']) : '')
                . '). No visitor IP is sent to another server.';
        }
    }

    return 'Traffic Stats location source is online (ipwho.is lookup). Geo-targeted ads use the same location answers. Choose the local GeoIP option to keep visitor IPs on this server.';
}

/**
 * Check whether the Articles iframe is enabled for blog posts.
 */
function fmads_articles_iframe_enabled($pdo = null)
{
    if ($pdo === null) {
        if (!empty($GLOBALS['fmads_pdo']))
            $pdo = $GLOBALS['fmads_pdo'];
        elseif (isset($GLOBALS['MySQL']) && is_object($GLOBALS['MySQL']))
            $pdo = $GLOBALS['MySQL']->getLink();
    }

    if (!$pdo)
        return false;

    return fmads_setting_get($pdo, 'articles_iframe_enabled', '0') === '1';
}

/**
 * HTML for the Articles ad iframe used in blog posts.
 */
function fmads_articles_iframe_html()
{
    return '<iframe data-ad-src="' . fmads_url('serveAd', array('zone' => 'articles'))
        . '" data-desktop-zone="articles" data-mobile-zone="mobile" title="Advertisement" loading="lazy" style="border:0;width:100%;height:150px;"></iframe>';
}

/**
 * Return the Articles iframe when the admin enabled it.
 */
function fmads_articles_iframe($pdo = null)
{
    if (!fmads_articles_iframe_enabled($pdo))
        return '';

    return fmads_articles_iframe_html();
}

/**
 * Remove the managed Articles iframe from blog post text.
 */
function fmads_articles_iframe_strip($sText)
{
    return preg_replace(
        '~<iframe\b[^>]*(?:data-ad-src|src)=["\'][^"\']*r=fmadserver/serveAd[^"\']*zone=articles[^"\']*["\'][^>]*>\s*</iframe>~is',
        '',
        (string)$sText
    );
}

/**
 * Put the Articles iframe at the bottom of blog post text, or remove it.
 */
function fmads_articles_iframe_apply($sText, $pdo = null)
{
    $sText = rtrim((string)fmads_articles_iframe_strip($sText));

    if (!fmads_articles_iframe_enabled($pdo))
        return $sText;

    $sIframe = fmads_articles_iframe_html();
    return $sText === '' ? $sIframe : $sText . "\n" . $sIframe;
}

/**
 * Put an inactive video ad slot in the first horizontal 16:9 video embed.
 * A small script starts the slot only once per page view, including after
 * AJAX-loaded posts. Later slots stay inactive and are removed.
 */
function fmads_video_ads_apply($sHtml)
{
    static $bSlotUsed = false;

    if ($bSlotUsed)
        return $sHtml;
    if (!is_string($sHtml) || stripos($sHtml, 'video-container') === false)
        return $sHtml;
    if (strpos($sHtml, 'fmads-video-ad-slot') !== false)
        return $sHtml;

    if (empty($GLOBALS['fmads_pdo'])) {
        if (!class_exists('BxDolModule')) {
            if (!defined('BX_DIRECTORY_PATH_CLASSES'))
                return $sHtml;
            require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');
        }
        $oModule = BxDolModule::getInstance('BxFmadserverModule');
        if (!$oModule || empty($GLOBALS['fmads_pdo']))
            return $sHtml;
    }

    try {
        $pdo = $GLOBALS['fmads_pdo'];
        $stmt = $pdo->prepare(
            "SELECT a.id
             FROM `bx_fmadserver_ads` AS a
             JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
             WHERE a.zone = 'video' AND a.ad_type = 'video'
               AND a.status = 'active' AND a.video_path <> ''
               AND u.status = 'active'
             LIMIT 1"
        );
        $stmt->execute();
        if (!$stmt->fetch())
            return $sHtml;
    } catch (Throwable $e) {
        return $sHtml;
    }

    $bPrev = libxml_use_internal_errors(true);
    $oDoc = new DOMDocument('1.0', 'UTF-8');
    $oDoc->loadHTML('<?xml encoding="utf-8" ?><div id="bx-video-content">' . $sHtml . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($bPrev);

    $oXpath = new DOMXPath($oDoc);
    $aNodes = array();
    foreach ($oXpath->query('//div') as $oDiv) {
        $aClasses = preg_split('/\s+/', trim($oDiv->getAttribute('class')));
        if (!in_array('video-container', $aClasses) || in_array('video-container-vertical', $aClasses))
            continue;
        if ($oXpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " fmads-video-ad-slot ")]', $oDiv)->length > 0)
            continue;
        $aNodes[] = $oDiv;
    }

    if ($aNodes === array())
        return $sHtml;

    // Only the first horizontal 16:9 embed in this response gets a slot.
    // The slot script limits the whole page view to one video ad.
    $oWrapper = $aNodes[0];
    $sIframeUrl = fmads_url('serveAd', array('zone' => 'video', 'overlay' => 1));

    $sStyle = trim($oWrapper->getAttribute('style'));
    if (stripos($sStyle, 'position') === false)
        $oWrapper->setAttribute('style', trim($sStyle . ';position:relative;overflow:hidden;', ';'));

    $oSlot = $oDoc->createElement('div');
    $oSlot->setAttribute('class', 'fmads-video-ad-slot');
    $oSlot->setAttribute('data-fmads-pending', '1');
    $oSlot->setAttribute('data-fmads-src', $sIframeUrl);
    $oSlot->setAttribute('style', 'position:absolute;top:0;left:0;width:100%;height:100%;z-index:2;background:#000;display:none;');

    $sScript = <<<'JS'
(function () {
    var slots = document.querySelectorAll('.fmads-video-ad-slot[data-fmads-pending]');
    if (!slots.length)
        return;
    if (window.fmadsVideoAdShown) {
        for (var i = 0; i < slots.length; i++) {
            if (slots[i].parentNode)
                slots[i].parentNode.removeChild(slots[i]);
        }
        return;
    }
    window.fmadsVideoAdShown = true;
    var slot = slots[0];
    slot.removeAttribute('data-fmads-pending');
    slot.style.display = 'block';
    var iframe = document.createElement('iframe');
    iframe.src = slot.getAttribute('data-fmads-src') || '';
    iframe.title = 'Video advertisement';
    iframe.setAttribute('allow', 'autoplay');
    iframe.setAttribute('scrolling', 'no');
    iframe.style.cssText = 'display:block;width:100%;height:100%;border:0;';
    slot.appendChild(iframe);
    for (var j = 1; j < slots.length; j++) {
        if (slots[j].parentNode)
            slots[j].parentNode.removeChild(slots[j]);
    }
})();
JS;

    $oScript = $oDoc->createElement('script');
    $oScript->appendChild($oDoc->createTextNode($sScript));
    $oWrapper->insertBefore($oSlot, $oWrapper->firstChild);
    $oWrapper->appendChild($oScript);
    $bSlotUsed = true;

    $oRoot = $oDoc->getElementById('bx-video-content');
    if (!$oRoot)
        return $sHtml;

    $sResult = '';
    foreach ($oRoot->childNodes as $oChild)
        $sResult .= $oDoc->saveHTML($oChild);

    return $sResult;
}

/**
 * Wallet balance in cents for a user (sum of all ledger rows).
 */
function fmads_wallet_balance($pdo, $userId)
{
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(amount_cents), 0) AS balance
         FROM `bx_fmadserver_wallet_transactions`
         WHERE user_id = :user_id'
    );
    $stmt->execute(array('user_id' => (int)$userId));
    $row = $stmt->fetch();
    return (int)($row['balance'] ?? 0);
}

/**
 * Add one impression or click to the event log and the daily totals.
 */
function fmads_record_ad_event($pdo, $adId, $eventType)
{
    $columns = array('impression' => 'impressions', 'click' => 'clicks');
    if (!isset($columns[$eventType]))
        return;

    $event = $pdo->prepare(
        "INSERT INTO `bx_fmadserver_ad_events` (ad_id, event_type)
         VALUES (:ad_id, :type)"
    );
    $event->execute(array('ad_id' => (int)$adId, 'type' => $eventType));

    $column = $columns[$eventType];
    $daily = $pdo->prepare(
        "INSERT INTO `bx_fmadserver_ad_daily_stats` (ad_id, stat_date, {$column})
         VALUES (:ad_id, :stat_date, 1)
         ON DUPLICATE KEY UPDATE {$column} = {$column} + 1"
    );
    $daily->execute(array(
        'ad_id' => (int)$adId,
        'stat_date' => date('Y-m-d'),
    ));
}

/**
 * Daily impression and click counts for one ad, oldest day first.
 * Days with no rows are filled with zero.
 */
function fmads_ad_daily_stats($pdo, $adId, $days = 14)
{
    $days = max(1, min(90, (int)$days));
    $start = new DateTimeImmutable('today -' . ($days - 1) . ' days');
    $byDate = array();

    try {
        $stmt = $pdo->prepare(
            'SELECT stat_date, impressions, clicks
             FROM `bx_fmadserver_ad_daily_stats`
             WHERE ad_id = :ad_id AND stat_date >= :start
             ORDER BY stat_date ASC'
        );
        $stmt->execute(array(
            'ad_id' => (int)$adId,
            'start' => $start->format('Y-m-d'),
        ));
        foreach ($stmt->fetchAll() as $row)
            $byDate[(string)$row['stat_date']] = $row;
    } catch (Throwable $e) {
        // Show zero counts when the statistics table is not ready.
    }

    $rows = array();
    for ($i = 0; $i < $days; $i++) {
        $date = $start->modify('+' . $i . ' days')->format('Y-m-d');
        $rows[] = array(
            'date' => $date,
            'impressions' => isset($byDate[$date]) ? (int)$byDate[$date]['impressions'] : 0,
            'clicks' => isset($byDate[$date]) ? (int)$byDate[$date]['clicks'] : 0,
        );
    }

    return $rows;
}

/**
 * Small bar chart for one daily count column. Works with CSS only.
 */
function fmads_daily_chart_html($rows, $key, $title, $unit)
{
    $max = 0;
    $total = 0;
    foreach ($rows as $row) {
        $value = (int)$row[$key];
        $max = max($max, $value);
        $total += $value;
    }

    $html = '<div class="stat-chart-block">'
        . '<h3>' . fmads_h($title) . ' <span class="note">(last ' . count($rows)
        . ' days · total ' . number_format($total) . ')</span></h3>'
        . '<div class="stat-chart-scroll"><div class="stat-chart" role="img" aria-label="'
        . fmads_h($title) . '">';

    foreach ($rows as $row) {
        $value = (int)$row[$key];
        $height = $max > 0 ? (int)round($value / $max * 100) : 0;
        $date = new DateTimeImmutable($row['date']);
        $tip = $date->format('M j, Y') . ': ' . number_format($value) . ' ' . $unit;
        $html .= '<div class="stat-chart-col" title="' . fmads_h($tip) . '">'
            . '<div class="stat-chart-bar" style="height:' . $height . '%"></div>'
            . '<span class="stat-chart-label">' . fmads_h($date->format('M j')) . '</span>'
            . '</div>';
    }

    $html .= '</div></div></div>';
    return $html;
}

/**
 * Profile ID of a Brand Pro member, found by email. Zero when not found.
 */
function fmads_brand_pro_profile($pdo, $email)
{
    static $cache = array();

    $email = strtolower(trim((string)$email));
    if ($email === '')
        return 0;

    if (array_key_exists($email, $cache))
        return $cache[$email];

    $cache[$email] = 0;
    try {
        $stmt = $pdo->prepare(
            "SELECT p.ID
             FROM `Profiles` AS p
             JOIN `sys_acl_levels_members` AS m ON m.IDMember = p.ID
             JOIN `sys_acl_levels` AS l ON l.ID = m.IDLevel
             WHERE LOWER(p.Email) = :email
               AND l.Name = 'Brand Pro'
               AND l.Active = 'yes'
               AND m.DateStarts <= :now_start
               AND (m.DateExpires IS NULL OR m.DateExpires > :now_end)
             LIMIT 1"
        );
        $now = date('Y-m-d H:i:s');
        $stmt->execute(array(
            'email' => $email,
            'now_start' => $now,
            'now_end' => $now,
        ));
        $cache[$email] = (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('Brand Pro lookup failed: ' . $e->getMessage());
    }

    return $cache[$email];
}

function fmads_is_brand_pro_email($pdo, $email)
{
    return fmads_brand_pro_profile($pdo, $email) > 0;
}

/**
 * Profile ID of a Brand Pro member, checked by profile id only.
 */
function fmads_brand_pro_profile_by_id($pdo, $profileId)
{
    static $cache = array();

    $profileId = (int)$profileId;
    if ($profileId <= 0)
        return 0;

    if (array_key_exists($profileId, $cache))
        return $cache[$profileId];

    $cache[$profileId] = 0;
    try {
        $stmt = $pdo->prepare(
            "SELECT p.ID
             FROM `Profiles` AS p
             JOIN `sys_acl_levels_members` AS m ON m.IDMember = p.ID
             JOIN `sys_acl_levels` AS l ON l.ID = m.IDLevel
             WHERE p.ID = :id
               AND l.Name = 'Brand Pro'
               AND l.Active = 'yes'
               AND m.DateStarts <= :now_start
               AND (m.DateExpires IS NULL OR m.DateExpires > :now_end)
             LIMIT 1"
        );
        $now = date('Y-m-d H:i:s');
        $stmt->execute(array(
            'id' => $profileId,
            'now_start' => $now,
            'now_end' => $now,
        ));
        $cache[$profileId] = (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('Brand Pro profile lookup failed: ' . $e->getMessage());
    }

    return $cache[$profileId];
}

/**
 * Site profile details and Brand Pro status by profile id.
 */
function fmads_site_profile($pdo, $profileId)
{
    static $cache = array();

    $profileId = (int)$profileId;
    if ($profileId <= 0)
        return false;

    if (array_key_exists($profileId, $cache))
        return $cache[$profileId];

    $cache[$profileId] = false;
    try {
        $stmt = $pdo->prepare(
            "SELECT p.ID, p.NickName, p.Email, p.Status,
                    CASE WHEN EXISTS (
                        SELECT 1
                        FROM `sys_acl_levels_members` AS m
                        JOIN `sys_acl_levels` AS l ON l.ID = m.IDLevel
                        WHERE m.IDMember = p.ID
                          AND l.Name = 'Brand Pro'
                          AND l.Active = 'yes'
                          AND m.DateStarts <= :now_start
                          AND (m.DateExpires IS NULL OR m.DateExpires > :now_end)
                    ) THEN 1 ELSE 0 END AS brand_pro_active
             FROM `Profiles` AS p
             WHERE p.ID = :id
             LIMIT 1"
        );
        $now = date('Y-m-d H:i:s');
        $stmt->execute(array(
            'id' => $profileId,
            'now_start' => $now,
            'now_end' => $now,
        ));
        $row = $stmt->fetch();
        if ($row)
            $cache[$profileId] = $row;
    } catch (Throwable $e) {
        error_log('Site profile lookup failed: ' . $e->getMessage());
    }

    return $cache[$profileId];
}

/**
 * Brand Pro profile ID for one ad server user.
 * An explicit profile link is used first; email match is the legacy fallback.
 */
function fmads_brand_pro_profile_for_user($pdo, $user)
{
    if (!is_array($user))
        return 0;

    $profileId = (int)($user['profile_id'] ?? 0);
    if ($profileId > 0)
        return fmads_brand_pro_profile_by_id($pdo, $profileId) > 0 ? $profileId : 0;

    return fmads_brand_pro_profile($pdo, (string)($user['email'] ?? ''));
}

/**
 * True when the ad server account belongs to a Brand Pro member.
 */
function fmads_is_brand_pro_user($pdo, $user)
{
    return is_array($user) && fmads_brand_pro_profile_for_user($pdo, $user) > 0;
}

/**
 * Add the monthly free ad credit once per month to a Brand Pro member wallet.
 * Returns the amount added in cents (0 when nothing was added).
 */
function fmads_brand_pro_grant_monthly_credit($pdo, $user)
{
    if (!is_array($user) || empty($user['id']) || empty($user['email']))
        return 0;

    $pricing = fmads_pricing($pdo);
    $cents = max(0, (int)($pricing['brand_pro_monthly_credit_cents'] ?? 0));
    if ($cents <= 0 || !fmads_is_brand_pro_user($pdo, $user))
        return 0;

    $month = date('Y-m');
    $reference = 'brandpro_credit_' . $month . '_' . (int)$user['id'];

    try {
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO `bx_fmadserver_wallet_transactions`
                (user_id, amount_cents, currency, transaction_type, provider_reference, description)
             VALUES
                (:user_id, :amount_cents, :currency, 'brand_credit', :reference, :description)"
        );
        $stmt->execute(array(
            'user_id' => (int)$user['id'],
            'amount_cents' => $cents,
            'currency' => ADS_CURRENCY,
            'reference' => $reference,
            'description' => 'Brand Pro monthly ad credit (' . $month . ')',
        ));
        return $stmt->rowCount() > 0 ? $cents : 0;
    } catch (Throwable $e) {
        error_log('Brand Pro monthly credit failed: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Ad prices and the free impression allowance.
 */
function fmads_pricing($pdo)
{
    $pricing = array(
        'cpc_cents'        => 0,
        'cpm_cents'        => 0,
        'video_cpc_cents'  => 0,
        'video_cpm_cents'  => 0,
        'free_impressions' => 1000,
        'brand_pro_discount_percent' => 20,
        'brand_pro_monthly_credit_cents' => 500,
        'low_budget_alert_percent' => 20,
        'expiry_alert_days' => 3,
        'wallet_low_alert_cents' => 500,
    );

    try {
        $stmt = $pdo->query(
            "SELECT setting_key, setting_value
             FROM `bx_fmadserver_settings`
             WHERE setting_key IN ('cpc_cents', 'cpm_cents', 'video_cpc_cents', 'video_cpm_cents',
                                   'free_impressions', 'brand_pro_discount_percent',
                                   'brand_pro_monthly_credit_cents',
                                   'low_budget_alert_percent', 'expiry_alert_days',
                                   'wallet_low_alert_cents')"
        );
        foreach ($stmt->fetchAll() as $row) {
            $key = (string)$row['setting_key'];
            if (array_key_exists($key, $pricing) && ctype_digit((string)$row['setting_value']))
                $pricing[$key] = (int)$row['setting_value'];
        }
    } catch (Throwable $e) {
        // Keep defaults.
    }

    return $pricing;
}

/**
 * Save the ad prices.
 */
function fmads_save_pricing($pdo, $cpcCents, $cpmCents, $freeImpressions, $videoCpcCents = 0, $videoCpmCents = 0, $brandDiscountPercent = 0, $brandCreditCents = 0, $lowBudgetPercent = 20, $expiryAlertDays = 3, $walletLowAlertCents = 500)
{
    fmads_setting_set($pdo, 'cpc_cents', (int)$cpcCents);
    fmads_setting_set($pdo, 'cpm_cents', (int)$cpmCents);
    fmads_setting_set($pdo, 'video_cpc_cents', (int)$videoCpcCents);
    fmads_setting_set($pdo, 'video_cpm_cents', (int)$videoCpmCents);
    fmads_setting_set($pdo, 'free_impressions', (int)$freeImpressions);
    fmads_setting_set($pdo, 'brand_pro_discount_percent', max(0, min(100, (int)$brandDiscountPercent)));
    fmads_setting_set($pdo, 'brand_pro_monthly_credit_cents', max(0, (int)$brandCreditCents));
    fmads_setting_set($pdo, 'low_budget_alert_percent', max(0, min(100, (int)$lowBudgetPercent)));
    fmads_setting_set($pdo, 'expiry_alert_days', max(0, min(365, (int)$expiryAlertDays)));
    fmads_setting_set($pdo, 'wallet_low_alert_cents', max(0, (int)$walletLowAlertCents));
}

/**
 * Click and impression prices for one ad type.
 * Brand Pro members get the configured discount.
 */
function fmads_ad_rates($pricing, $adType, $isBrandPro = false)
{
    if ((string)$adType === 'video') {
        $cpc = max(0, (int)($pricing['video_cpc_cents'] ?? 0));
        $cpm = max(0, (int)($pricing['video_cpm_cents'] ?? 0));
    } else {
        $cpc = max(0, (int)($pricing['cpc_cents'] ?? 0));
        $cpm = max(0, (int)($pricing['cpm_cents'] ?? 0));
    }

    if ($isBrandPro) {
        $discount = max(0, min(100, (int)($pricing['brand_pro_discount_percent'] ?? 0)));
        if ($discount > 0) {
            $cpc = (int)round($cpc * (100 - $discount) / 100);
            $cpm = (int)round($cpm * (100 - $discount) / 100);
        }
    }

    return array(
        'cpc_cents' => $cpc,
        'cpm_cents' => $cpm,
    );
}

/**
 * Plain text about the Brand Pro ad benefit, or an empty string when off.
 */
function fmads_brand_pro_benefit_text($pricing, $isBrandPro = false)
{
    $parts = array();
    $discount = max(0, min(100, (int)($pricing['brand_pro_discount_percent'] ?? 0)));
    $credit = max(0, (int)($pricing['brand_pro_monthly_credit_cents'] ?? 0));

    if ($discount > 0)
        $parts[] = $discount . '% off all ad prices';
    if ($credit > 0)
        $parts[] = '$' . fmads_dollars($credit) . ' free ad credit each month';

    if ($parts === array())
        return '';

    $list = implode(' and ', $parts);
    return $isBrandPro
        ? 'Your Brand Pro benefit: ' . $list . '.'
        : 'Brand Pro members get ' . $list . '.';
}

/**
 * Link to the Dolphin membership page where Brand Pro is sold.
 */
function fmads_brand_pro_link()
{
    return BX_DOL_URL_ROOT . 'modules/?r=membership/join';
}

/**
 * Read a dollar amount typed by an admin and return whole cents.
 */
function fmads_dollars_to_cents($text)
{
    $text = trim((string)$text);

    if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $text))
        return null;

    $cents = (int)round(((float)$text) * 100);
    if ($cents < 0 || $cents > 100000)
        return null;

    return $cents;
}

/**
 * One plain sentence about the current prices, for advertisers.
 */
function fmads_pricing_summary($pricing, $isBrandPro = false)
{
    $free = max(0, (int)($pricing['free_impressions'] ?? 0));
    $parts = array();

    foreach (array('image' => 'Image ads', 'video' => 'Video ads') as $type => $label) {
        $rates = fmads_ad_rates($pricing, $type, $isBrandPro);
        $costs = array();
        if ($rates['cpm_cents'] > 0)
            $costs[] = '$' . fmads_dollars($rates['cpm_cents']) . ' per 1,000 impressions';
        if ($rates['cpc_cents'] > 0)
            $costs[] = '$' . fmads_dollars($rates['cpc_cents']) . ' per click';
        if ($costs !== array())
            $parts[] = $label . ': ' . implode(' and ', $costs);
    }

    $discount = max(0, min(100, (int)($pricing['brand_pro_discount_percent'] ?? 0)));
    $prefix = ($isBrandPro && $discount > 0) ? 'Your Brand Pro discount is applied. ' : '';

    if ($parts === array()) {
        return $prefix . ($free > 0
            ? 'Each ad gets ' . number_format($free) . ' free impressions. Ads run free after that.'
            : 'Ads run free. There is no charge for impressions or clicks.');
    }

    $freeText = $free > 0
        ? 'Each ad gets ' . number_format($free) . ' free impressions. After that, '
        : '';

    return $prefix . $freeText . implode('; ', $parts) . '. These charges are paid from your wallet.';
}

/**
 * Read a budget typed by an advertiser. Returns cents, or null when invalid.
 * An empty field or 0 means no limit.
 */
function fmads_budget_to_cents($text)
{
    $text = trim((string)$text);
    if ($text === '')
        return 0;

    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $text))
        return null;

    $cents = (int)round(((float)$text) * 100);
    if ($cents < 0 || $cents > 100000000)
        return null;

    return $cents;
}

/**
 * Money spent so far on one ad. Set $todayOnly to true for today only.
 */
function fmads_ad_spend_cents($pdo, $adId, $todayOnly = false)
{
    try {
        $sql = 'SELECT COALESCE(SUM(spend_cents), 0)
                FROM `bx_fmadserver_ad_daily_stats`
                WHERE ad_id = :ad_id';
        $params = array('ad_id' => (int)$adId);

        if ($todayOnly) {
            $sql .= ' AND stat_date = :today';
            $params['today'] = date('Y-m-d');
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Charge an ad owner wallet and add the charge to the ad daily spend.
 */
function fmads_charge_ad_wallet($pdo, $userId, $adId, $cents, $description)
{
    $cents = (int)$cents;
    if ($cents <= 0)
        return;

    fmads_charge_wallet($pdo, $userId, $cents, $description);

    $stmt = $pdo->prepare(
        "INSERT INTO `bx_fmadserver_ad_daily_stats` (ad_id, stat_date, spend_cents)
         VALUES (:ad_id, :stat_date, :cents)
         ON DUPLICATE KEY UPDATE spend_cents = spend_cents + VALUES(spend_cents)"
    );
    $stmt->execute(array(
        'ad_id' => (int)$adId,
        'stat_date' => date('Y-m-d'),
        'cents' => $cents,
    ));
}

/**
 * Add one charge to an advertiser wallet.
 */
function fmads_charge_wallet($pdo, $userId, $cents, $description)
{
    if ((int)$cents <= 0)
        return;

    $stmt = $pdo->prepare(
        "INSERT INTO `bx_fmadserver_wallet_transactions`
            (user_id, amount_cents, currency, transaction_type, description)
         VALUES
            (:user_id, :amount_cents, :currency, 'ad_charge', :description)"
    );
    $stmt->execute(array(
        'user_id'      => (int)$userId,
        'amount_cents' => -abs((int)$cents),
        'currency'     => ADS_CURRENCY,
        'description'  => mb_substr((string)$description, 0, 255),
    ));
}

/**
 * Read an optional end date typed by an advertiser. Empty means no end date.
 * Returns YYYY-MM-DD, an empty string, or null when invalid or in the past.
 */
function fmads_expires_date_to_db($text)
{
    $text = trim((string)$text);
    if ($text === '')
        return '';

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $text))
        return null;

    try {
        $date = new DateTimeImmutable($text);
    } catch (Throwable $e) {
        return null;
    }

    if ($date->format('Y-m-d') !== $text || $text < date('Y-m-d'))
        return null;

    return $text;
}

/**
 * Budget, expiry, and pause state for one ad.
 */
function fmads_ad_alert_state($pricing, $ad, $totalSpent, $todaySpent, $today = '')
{
    $today = $today !== '' ? $today : date('Y-m-d');
    $totalBudget = max(0, (int)($ad['total_budget_cents'] ?? 0));
    $dailyBudget = max(0, (int)($ad['daily_budget_cents'] ?? 0));
    $totalSpent = max(0, (int)$totalSpent);
    $todaySpent = max(0, (int)$todaySpent);

    $lowPercent = max(0, min(100, (int)($pricing['low_budget_alert_percent'] ?? 20)));
    $expiryDays = max(0, min(365, (int)($pricing['expiry_alert_days'] ?? 3)));

    $expiresAt = '';
    if (!empty($ad['expires_at']) && (string)$ad['expires_at'] !== '0000-00-00')
        $expiresAt = substr((string)$ad['expires_at'], 0, 10);

    $daysLeft = null;
    if ($expiresAt !== '') {
        try {
            $dateToday = new DateTimeImmutable($today);
            $dateExpires = new DateTimeImmutable($expiresAt);
            $daysLeft = (int)$dateToday->diff($dateExpires)->format('%r%a');
        } catch (Throwable $e) {
            $expiresAt = '';
            $daysLeft = null;
        }
    }

    $totalRemaining = $totalBudget > 0 ? max(0, $totalBudget - $totalSpent) : 0;
    $dailyRemaining = $dailyBudget > 0 ? max(0, $dailyBudget - $todaySpent) : 0;
    $totalThreshold = ($lowPercent > 0 && $totalBudget > 0) ? max(1, (int)round($totalBudget * $lowPercent / 100)) : 0;
    $dailyThreshold = ($lowPercent > 0 && $dailyBudget > 0) ? max(1, (int)round($dailyBudget * $lowPercent / 100)) : 0;

    return array(
        'today' => $today,
        'total_budget' => $totalBudget,
        'daily_budget' => $dailyBudget,
        'total_spent' => $totalSpent,
        'today_spent' => $todaySpent,
        'total_remaining' => $totalRemaining,
        'daily_remaining' => $dailyRemaining,
        'total_reached' => ($totalBudget > 0 && $totalSpent >= $totalBudget),
        'daily_reached' => ($dailyBudget > 0 && $todaySpent >= $dailyBudget),
        'expired' => ($expiresAt !== '' && $daysLeft !== null && $daysLeft < 0),
        'expires_at' => $expiresAt,
        'days_left' => $daysLeft,
        'low_budget' => ($totalThreshold > 0 && $totalBudget > 0 && $totalRemaining > 0 && $totalRemaining <= $totalThreshold),
        'low_daily_budget' => ($dailyThreshold > 0 && $dailyBudget > 0 && $dailyRemaining > 0 && $dailyRemaining <= $dailyThreshold),
        'expiring' => ($expiresAt !== '' && $daysLeft !== null && $expiryDays > 0 && $daysLeft >= 0 && $daysLeft <= $expiryDays),
        'low_budget_percent' => $lowPercent,
        'expiry_alert_days' => $expiryDays,
    );
}

/**
 * Alert items for one ad: low budget, low daily budget, and ending soon.
 */
function fmads_ad_alert_items($pricing, $ad, $totalSpent, $todaySpent, $today = '')
{
    $state = fmads_ad_alert_state($pricing, $ad, $totalSpent, $todaySpent, $today);
    $items = array();

    if ($state['low_budget']) {
        $items[] = array(
            'type' => 'low_budget',
            'key' => 'total:' . $state['total_budget'],
            'top_up' => true,
            'remaining' => $state['total_remaining'],
            'budget' => $state['total_budget'],
            'message' => 'Total budget is low: $' . fmads_dollars($state['total_remaining'])
                . ' left of $' . fmads_dollars($state['total_budget']) . '.',
        );
    }

    if ($state['low_daily_budget']) {
        $items[] = array(
            'type' => 'low_daily_budget',
            'key' => 'daily:' . $state['today'] . ':' . $state['daily_budget'],
            'top_up' => true,
            'remaining' => $state['daily_remaining'],
            'budget' => $state['daily_budget'],
            'message' => 'Today\'s budget is low: $' . fmads_dollars($state['daily_remaining'])
                . ' left of $' . fmads_dollars($state['daily_budget']) . '.',
        );
    }

    if ($state['expiring']) {
        $date = new DateTimeImmutable($state['expires_at']);
        $expiresOn = $date->format('M j, Y');
        $daysLeft = (int)$state['days_left'];
        $expireText = $daysLeft === 0 ? 'today' : 'in ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's');
        $items[] = array(
            'type' => 'expiry',
            'key' => 'expiry:' . $state['expires_at'],
            'expires_on' => $expiresOn,
            'expire_text' => $expireText,
            'message' => $daysLeft === 0
                ? 'This ad ends today and pauses after today.'
                : 'This ad ends on ' . $expiresOn . ' (' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') . ' left).',
        );
    }

    return array($state, $items);
}

/**
 * Short text for a paused ad reason.
 */
function fmads_pause_reason_short($reason)
{
    switch ((string)$reason) {
        case 'total_budget': return 'Total budget reached';
        case 'daily_budget': return 'Daily budget reached (starts again tomorrow)';
        case 'expiry': return 'End date passed';
        case 'wallet': return 'Wallet empty (pauses until you add funds)';
        default: return '';
    }
}

/**
 * Full text for a paused ad reason.
 */
function fmads_pause_reason_text($reason)
{
    switch ((string)$reason) {
        case 'total_budget':
            return 'This ad is paused because it reached its total budget. Raise the total budget and send the ad for review to start it again.';
        case 'daily_budget':
            return 'This ad is paused because it reached today\'s budget. It starts again tomorrow.';
        case 'expiry':
            return 'This ad is paused because its end date has passed. Change the end date and send the ad for review to start it again.';
        case 'wallet':
            return 'This ad is paused because your wallet is empty. Add funds to start it again. It starts again automatically after a top-up.';
        default:
            return 'This ad is paused, so it does not show on the site.';
    }
}

/**
 * Claim one alert before sending its email, to stop duplicate emails.
 */
function fmads_claim_ad_alert($pdo, $adId, $type, $key)
{
    $params = array(
        'ad_id' => (int)$adId,
        'type' => (string)$type,
        'key' => (string)$key,
    );

    $check = $pdo->prepare(
        'SELECT id FROM `bx_fmadserver_ad_alerts`
         WHERE ad_id = :ad_id AND alert_type = :type AND alert_key = :key
         LIMIT 1'
    );
    $check->execute($params);
    if ($check->fetchColumn())
        return false;

    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO `bx_fmadserver_ad_alerts` (ad_id, alert_type, alert_key)
         VALUES (:ad_id, :type, :key)"
    );
    $stmt->execute($params);
    return true;
}

function fmads_release_ad_alert($pdo, $adId, $type, $key)
{
    $stmt = $pdo->prepare(
        'DELETE FROM `bx_fmadserver_ad_alerts`
         WHERE ad_id = :ad_id AND alert_type = :type AND alert_key = :key'
    );
    $stmt->execute(array(
        'ad_id' => (int)$adId,
        'type' => (string)$type,
        'key' => (string)$key,
    ));
}

/**
 * Send one alert email through the Dolphin email helper.
 */
function fmads_send_ad_alert_email($oTemplates, $templateName, $to, $keys)
{
    if ($to === '')
        return false;

    $aTemplate = $oTemplates->parseTemplate($templateName, $keys, 0);
    if (empty($aTemplate['subject']) || empty($aTemplate['body']))
        return false;

    return (bool)sendMail($to, $aTemplate['subject'], $aTemplate['body']);
}

/**
 * Auto-pause ads for budget, expiry or an empty wallet, resume the automatic
 * pauses when the blocker clears, and send the related email notices once.
 */
function fmads_process_ad_alerts($pdo)
{
    $pricing = fmads_pricing($pdo);
    $today = date('Y-m-d');
    $freeLimit = max(0, (int)$pricing['free_impressions']);
    $lowWalletCents = max(0, (int)($pricing['wallet_low_alert_cents'] ?? 500));

    try {
        $stmt = $pdo->query(
            "SELECT a.id, a.owner_user_id, a.name, a.status, a.pause_reason, a.ad_type,
                    a.daily_budget_cents, a.total_budget_cents, a.expires_at,
                    u.email AS owner_email, u.display_name AS owner_name,
                    u.status AS owner_status, u.profile_id AS owner_profile_id,
                    (SELECT COUNT(*) FROM `bx_fmadserver_ad_events` AS e
                      WHERE e.ad_id = a.id AND e.event_type = 'impression') AS impression_count
             FROM `bx_fmadserver_ads` AS a
             JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
             WHERE a.status IN ('active', 'paused')"
        );
    } catch (Throwable $e) {
        error_log('Ad alert scan failed: ' . $e->getMessage());
        return 0;
    }

    $rows = $stmt->fetchAll();
    if (!$rows)
        return 0;

    bx_import('BxDolEmailTemplates');
    $oTemplates = new BxDolEmailTemplates();
    $iSent = 0;
    $ownerCache = array();
    $walletNeededOwners = array();

    foreach ($rows as $ad) {
        $iAdId = (int)$ad['id'];
        $iOwnerId = (int)$ad['owner_user_id'];
        $ownerEmail = trim((string)$ad['owner_email']);
        $ownerName = (string)$ad['owner_name'];
        $ownerStatus = (string)$ad['owner_status'];

        if (!isset($ownerCache[$iOwnerId])) {
            $ownerUser = array(
                'id' => $iOwnerId,
                'email' => $ownerEmail,
                'profile_id' => (int)($ad['owner_profile_id'] ?? 0),
            );
            $isOwnerBrandPro = fmads_is_brand_pro_user($pdo, $ownerUser);
            if ($isOwnerBrandPro)
                fmads_brand_pro_grant_monthly_credit($pdo, $ownerUser);

            $ownerCache[$iOwnerId] = array(
                'brand_pro' => $isOwnerBrandPro,
                'balance' => fmads_wallet_balance($pdo, $iOwnerId),
                'owner' => $ownerUser,
                'display_name' => $ownerName,
                'status' => $ownerStatus,
            );
        }

        $ownerData = $ownerCache[$iOwnerId];
        $isBrandPro = !empty($ownerData['brand_pro']);
        $iTotalSpent = fmads_ad_spend_cents($pdo, $iAdId, false);
        $iTodaySpent = fmads_ad_spend_cents($pdo, $iAdId, true);
        list($state, $items) = fmads_ad_alert_items($pricing, $ad, $iTotalSpent, $iTodaySpent, $today);

        $adType = ((string)($ad['ad_type'] ?? 'image') === 'video') ? 'video' : 'image';
        $rates = fmads_ad_rates($pricing, $adType, $isBrandPro);
        $hasPrices = ($rates['cpm_cents'] > 0 || $rates['cpc_cents'] > 0);
        $walletBlocked = $hasPrices
            && (int)($ad['impression_count'] ?? 0) >= $freeLimit
            && (int)$ownerData['balance'] <= 0;

        $sStatus = (string)$ad['status'];
        $sReason = (string)$ad['pause_reason'];
        $bPausedNow = false;
        $bResumedNow = false;

        if ($sStatus === 'active') {
            $sNewReason = '';
            if ($state['expired'])
                $sNewReason = 'expiry';
            elseif ($state['total_reached'])
                $sNewReason = 'total_budget';
            elseif ($state['daily_reached'])
                $sNewReason = 'daily_budget';
            elseif ($walletBlocked)
                $sNewReason = 'wallet';

            if ($sNewReason !== '') {
                $update = $pdo->prepare(
                    "UPDATE `bx_fmadserver_ads`
                     SET status = 'paused', pause_reason = :reason
                     WHERE id = :id AND status = 'active'"
                );
                $update->execute(array('reason' => $sNewReason, 'id' => $iAdId));
                if ($update->rowCount() === 1) {
                    $sStatus = 'paused';
                    $sReason = $sNewReason;
                    $bPausedNow = true;
                }
            }
        } elseif ($sStatus === 'paused' && in_array($sReason, array('daily_budget', 'wallet'), true)) {
            $sNewReason = '';
            if ($state['expired'])
                $sNewReason = 'expiry';
            elseif ($state['total_reached'])
                $sNewReason = 'total_budget';
            elseif ($state['daily_reached'])
                $sNewReason = 'daily_budget';
            elseif ($walletBlocked)
                $sNewReason = 'wallet';

            if ($sNewReason === '') {
                $update = $pdo->prepare(
                    "UPDATE `bx_fmadserver_ads`
                     SET status = 'active', pause_reason = ''
                     WHERE id = :id AND status = 'paused' AND pause_reason = :old_reason"
                );
                $update->execute(array('id' => $iAdId, 'old_reason' => $sReason));
                if ($update->rowCount() === 1) {
                    $sStatus = 'active';
                    $sReason = '';
                    $bResumedNow = true;
                }
            } elseif ($sNewReason !== $sReason) {
                $update = $pdo->prepare(
                    "UPDATE `bx_fmadserver_ads`
                     SET pause_reason = :reason
                     WHERE id = :id AND status = 'paused' AND pause_reason = :old_reason"
                );
                $update->execute(array(
                    'reason' => $sNewReason,
                    'id' => $iAdId,
                    'old_reason' => $sReason,
                ));
                if ($update->rowCount() === 1)
                    $sReason = $sNewReason;
            }
        }

        $bOwnerCanEmail = ($ownerStatus === 'active' && $ownerEmail !== '');

        if ($bPausedNow && $bOwnerCanEmail) {
            $aKeys = array(
                'DisplayName' => $ownerName,
                'AdName' => (string)$ad['name'],
                'ReasonText' => fmads_pause_reason_text($sReason),
                'AdLink' => fmads_url('ad', array('id' => $iAdId)),
                'EditLink' => fmads_url('editAd', array('id' => $iAdId)),
                'TopUpLink' => fmads_url('topUp'),
                'DashboardLink' => fmads_url('dashboard'),
            );
            $aKeys = array_map('fmads_h', $aKeys);
            if (fmads_send_ad_alert_email($oTemplates, 'fmads_ad_paused', $ownerEmail, $aKeys))
                $iSent++;
        }

        if ($bResumedNow && $bOwnerCanEmail) {
            $aKeys = array(
                'DisplayName' => $ownerName,
                'AdName' => (string)$ad['name'],
                'AdLink' => fmads_url('ad', array('id' => $iAdId)),
                'DashboardLink' => fmads_url('dashboard'),
            );
            $aKeys = array_map('fmads_h', $aKeys);
            if (fmads_send_ad_alert_email($oTemplates, 'fmads_ad_resumed', $ownerEmail, $aKeys))
                $iSent++;
        }

        if ($hasPrices && (int)($ad['impression_count'] ?? 0) >= $freeLimit && $sStatus === 'active')
            $walletNeededOwners[$iOwnerId] = true;

        if ($state['expired'])
            continue;
        if (!($sStatus === 'active' || ($sStatus === 'paused' && $sReason === 'daily_budget')))
            continue;
        if (!$bOwnerCanEmail)
            continue;

        foreach ($items as $item) {
            if (!fmads_claim_ad_alert($pdo, $iAdId, $item['type'], $item['key']))
                continue;

            $sTemplate = $item['type'] === 'expiry'
                ? 'fmads_ad_expiry'
                : ($item['type'] === 'low_daily_budget' ? 'fmads_ad_low_daily_budget' : 'fmads_ad_low_budget');

            $aKeys = array(
                'DisplayName' => $ownerName,
                'AdName' => (string)$ad['name'],
                'AdLink' => fmads_url('ad', array('id' => $iAdId)),
                'DashboardLink' => fmads_url('dashboard'),
            );
            if ($item['type'] === 'expiry') {
                $aKeys['ExpiresOn'] = $item['expires_on'];
                $aKeys['ExpireText'] = $item['expire_text'];
            } else {
                $aKeys['Remaining'] = '$' . fmads_dollars($item['remaining']);
                $aKeys['Budget'] = '$' . fmads_dollars($item['budget']);
                $aKeys['TopUpLink'] = fmads_url('topUp');
            }
            $aKeys = array_map('fmads_h', $aKeys);

            if (!fmads_send_ad_alert_email($oTemplates, $sTemplate, $ownerEmail, $aKeys))
                fmads_release_ad_alert($pdo, $iAdId, $item['type'], $item['key']);
            else
                $iSent++;
        }
    }

    // Low wallet warnings: one email per low-balance period.
    if ($lowWalletCents > 0) {
        foreach ($ownerCache as $iOwnerId => $ownerData) {
            $iBalance = (int)$ownerData['balance'];

            if ($iBalance > $lowWalletCents) {
                fmads_clear_user_alert($pdo, $iOwnerId, 'low_wallet');
                continue;
            }

            if ($iBalance <= 0 || empty($walletNeededOwners[$iOwnerId]))
                continue;
            if ((string)$ownerData['status'] !== 'active')
                continue;

            $ownerEmail = trim((string)($ownerData['owner']['email'] ?? ''));
            if ($ownerEmail === '')
                continue;

            $alertKey = 'threshold:' . $lowWalletCents;
            if (!fmads_claim_user_alert($pdo, $iOwnerId, 'low_wallet', $alertKey))
                continue;

            $aKeys = array(
                'DisplayName' => (string)($ownerData['display_name'] ?? $ownerEmail),
                'Balance' => '$' . fmads_dollars($iBalance),
                'Threshold' => '$' . fmads_dollars($lowWalletCents),
                'TopUpLink' => fmads_url('topUp'),
                'DashboardLink' => fmads_url('dashboard'),
            );
            $aKeys = array_map('fmads_h', $aKeys);

            if (!fmads_send_ad_alert_email($oTemplates, 'fmads_wallet_low', $ownerEmail, $aKeys))
                fmads_release_user_alert($pdo, $iOwnerId, 'low_wallet', $alertKey);
            else
                $iSent++;
        }
    }

    return $iSent;
}

/**
 * Claim one account-level alert before sending its email.
 */
function fmads_claim_user_alert($pdo, $userId, $type, $key)
{
    try {
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO `bx_fmadserver_user_alerts` (user_id, alert_type, alert_key)
             VALUES (:user_id, :type, :key)"
        );
        $stmt->execute(array(
            'user_id' => (int)$userId,
            'type' => (string)$type,
            'key' => (string)$key,
        ));
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function fmads_release_user_alert($pdo, $userId, $type, $key)
{
    try {
        $stmt = $pdo->prepare(
            'DELETE FROM `bx_fmadserver_user_alerts`
             WHERE user_id = :user_id AND alert_type = :type AND alert_key = :key'
        );
        $stmt->execute(array(
            'user_id' => (int)$userId,
            'type' => (string)$type,
            'key' => (string)$key,
        ));
    } catch (Throwable $e) {
        // Keep going when the alert table is not ready.
    }
}

function fmads_clear_user_alert($pdo, $userId, $type)
{
    try {
        $stmt = $pdo->prepare(
            'DELETE FROM `bx_fmadserver_user_alerts`
             WHERE user_id = :user_id AND alert_type = :type'
        );
        $stmt->execute(array('user_id' => (int)$userId, 'type' => (string)$type));
    } catch (Throwable $e) {
        // Keep going when the alert table is not ready.
    }
}

/**
 * Send one weekly performance summary to each active user with ads.
 * The week key prevents duplicate emails for the same ISO week.
 */
function fmads_send_weekly_summaries($pdo)
{
    $pricing = fmads_pricing($pdo);
    $weekKey = 'week:' . date('o-\WW');
    $startDate = date('Y-m-d', strtotime('today -6 days'));
    $endDate = date('Y-m-d');

    try {
        $stmt = $pdo->query(
            "SELECT u.id, u.email, u.display_name, u.profile_id, u.status
             FROM `bx_fmadserver_users` AS u
             WHERE u.status = 'active'
               AND EXISTS (SELECT 1 FROM `bx_fmadserver_ads` AS a WHERE a.owner_user_id = u.id)"
        );
        $users = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('Weekly summary user scan failed: ' . $e->getMessage());
        return 0;
    }

    if (!$users)
        return 0;

    bx_import('BxDolEmailTemplates');
    $oTemplates = new BxDolEmailTemplates();
    $iSent = 0;

    foreach ($users as $user) {
        $iUserId = (int)$user['id'];
        $email = trim((string)$user['email']);
        if ($email === '')
            continue;

        if (!fmads_claim_user_alert($pdo, $iUserId, 'weekly_summary', $weekKey))
            continue;

        if (fmads_is_brand_pro_user($pdo, $user))
            fmads_brand_pro_grant_monthly_credit($pdo, $user);

        try {
            $statStmt = $pdo->prepare(
                "SELECT a.id, a.name, a.status,
                        COALESCE(SUM(s.impressions), 0) AS impressions,
                        COALESCE(SUM(s.clicks), 0) AS clicks,
                        COALESCE(SUM(s.spend_cents), 0) AS spend_cents
                 FROM `bx_fmadserver_ads` AS a
                 LEFT JOIN `bx_fmadserver_ad_daily_stats` AS s
                        ON s.ad_id = a.id AND s.stat_date >= :start_date AND s.stat_date <= :end_date
                 WHERE a.owner_user_id = :user_id
                 GROUP BY a.id, a.name, a.status
                 ORDER BY a.created_at DESC"
            );
            $statStmt->execute(array(
                'start_date' => $startDate,
                'end_date' => $endDate,
                'user_id' => $iUserId,
            ));
            $ads = $statStmt->fetchAll();
        } catch (Throwable $e) {
            fmads_release_user_alert($pdo, $iUserId, 'weekly_summary', $weekKey);
            error_log('Weekly summary stats failed: ' . $e->getMessage());
            continue;
        }

        if (!$ads) {
            fmads_release_user_alert($pdo, $iUserId, 'weekly_summary', $weekKey);
            continue;
        }

        $rowsHtml = '';
        $totalImpressions = 0;
        $totalClicks = 0;
        $totalSpend = 0;
        foreach ($ads as $ad) {
            $imp = (int)$ad['impressions'];
            $clk = (int)$ad['clicks'];
            $spend = (int)$ad['spend_cents'];
            $totalImpressions += $imp;
            $totalClicks += $clk;
            $totalSpend += $spend;
            $rowsHtml .= '<tr>'
                . '<td>' . fmads_h($ad['name']) . '</td>'
                . '<td>' . fmads_h($ad['status']) . '</td>'
                . '<td align="right">' . number_format($imp) . '</td>'
                . '<td align="right">' . number_format($clk) . '</td>'
                . '<td align="right">$' . fmads_h(fmads_dollars($spend)) . '</td>'
                . '</tr>';
        }

        $balance = fmads_wallet_balance($pdo, $iUserId);
        $aKeys = array(
            'DisplayName' => (string)$user['display_name'],
            'WeekStart' => $startDate,
            'WeekEnd' => $endDate,
            'AdStatsRows' => $rowsHtml,
            'TotalImpressions' => number_format($totalImpressions),
            'TotalClicks' => number_format($totalClicks),
            'TotalSpend' => '$' . fmads_dollars($totalSpend),
            'WalletBalance' => '$' . fmads_dollars($balance),
            'TopUpLink' => fmads_url('topUp'),
            'DashboardLink' => fmads_url('dashboard'),
        );
        foreach (array('DisplayName', 'WeekStart', 'WeekEnd', 'TotalImpressions', 'TotalClicks', 'TotalSpend', 'WalletBalance', 'TopUpLink', 'DashboardLink') as $key)
            $aKeys[$key] = fmads_h($aKeys[$key]);

        if (!fmads_send_ad_alert_email($oTemplates, 'fmads_weekly_summary', $email, $aKeys))
            fmads_release_user_alert($pdo, $iUserId, 'weekly_summary', $weekKey);
        else
            $iSent++;
    }

    return $iSent;
}

/**
 * Mark an automatic reload as paid and credit the wallet once.
 */
function fmads_auto_reload_complete($pdo, $attemptKey, $userId, $amountCents, $currency, $paymentIntentId)
{
    $attemptKey = trim((string)$attemptKey);
    $paymentIntentId = trim((string)$paymentIntentId);
    $userId = (int)$userId;
    $amountCents = (int)$amountCents;

    if ($attemptKey === '' || $paymentIntentId === '' || $userId <= 0 || $amountCents <= 0)
        return false;

    $currency = strtoupper(trim((string)$currency));
    if ($currency === '' || strlen($currency) !== 3)
        $currency = ADS_CURRENCY;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT id, status
             FROM `bx_fmadserver_auto_reload_log`
             WHERE attempt_key = :attempt_key AND user_id = :user_id
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->execute(array('attempt_key' => $attemptKey, 'user_id' => $userId));
        $log = $stmt->fetch();

        if (!$log) {
            $pdo->rollBack();
            return false;
        }

        $upd = $pdo->prepare(
            "UPDATE `bx_fmadserver_auto_reload_log`
             SET status = 'succeeded', payment_intent_id = :pi, error_message = ''
             WHERE id = :id AND status <> 'succeeded'"
        );
        $upd->execute(array('pi' => $paymentIntentId, 'id' => $log['id']));

        if ($upd->rowCount() === 1) {
            $ledger = $pdo->prepare(
                "INSERT IGNORE INTO `bx_fmadserver_wallet_transactions`
                    (user_id, amount_cents, currency, transaction_type,
                     provider_reference, description)
                 VALUES
                    (:user_id, :amount_cents, :currency, 'top_up',
                     :provider_reference, 'Automatic top-up')"
            );
            $ledger->execute(array(
                'user_id' => $userId,
                'amount_cents' => $amountCents,
                'currency' => $currency,
                'provider_reference' => $paymentIntentId,
            ));
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction())
            $pdo->rollBack();
        error_log('Auto-reload completion failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Charge saved cards off-session when a wallet is at or below the low threshold.
 */
function fmads_process_auto_reloads($pdo)
{
    if (!fmads_stripe_configured($pdo))
        return 0;

    $pricing = fmads_pricing($pdo);
    $threshold = max(0, (int)($pricing['wallet_low_alert_cents'] ?? 500));

    try {
        $stmt = $pdo->query(
            "SELECT id, email, display_name, profile_id, auto_reload_amount_cents,
                    stripe_customer_id, stripe_payment_method_id
             FROM `bx_fmadserver_users`
             WHERE status = 'active'
               AND auto_reload_enabled = 1
               AND auto_reload_amount_cents > 0
               AND stripe_customer_id IS NOT NULL AND stripe_customer_id <> ''
               AND stripe_payment_method_id IS NOT NULL AND stripe_payment_method_id <> ''"
        );
        $users = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('Auto-reload scan failed: ' . $e->getMessage());
        return 0;
    }

    if (!$users)
        return 0;

    $iCharged = 0;

    foreach ($users as $user) {
        $iUserId = (int)$user['id'];
        $amount = (int)$user['auto_reload_amount_cents'];
        if (!in_array($amount, ADS_TOPUP_PRESETS_CENTS, true))
            continue;

        if (fmads_wallet_balance($pdo, $iUserId) > $threshold)
            continue;

        try {
            $recent = $pdo->prepare(
                "SELECT id FROM `bx_fmadserver_auto_reload_log`
                 WHERE user_id = :user_id AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                 LIMIT 1"
            );
            $recent->execute(array('user_id' => $iUserId));
            if ($recent->fetchColumn())
                continue;
        } catch (Throwable $e) {
            continue;
        }

        $attemptKey = 'ar_' . $iUserId . '_' . time() . '_' . bin2hex(random_bytes(8));

        try {
            $insert = $pdo->prepare(
                "INSERT INTO `bx_fmadserver_auto_reload_log`
                    (user_id, attempt_key, amount_cents, currency, status, error_message)
                 VALUES
                    (:user_id, :attempt_key, :amount_cents, :currency, 'pending', '')"
            );
            $insert->execute(array(
                'user_id' => $iUserId,
                'attempt_key' => $attemptKey,
                'amount_cents' => $amount,
                'currency' => ADS_CURRENCY,
            ));
        } catch (Throwable $e) {
            error_log('Auto-reload log insert failed: ' . $e->getMessage());
            continue;
        }

        try {
            $pi = fmads_stripe_request($pdo, 'POST', 'payment_intents', array(
                'amount' => (string)$amount,
                'currency' => strtolower(ADS_CURRENCY),
                'customer' => (string)$user['stripe_customer_id'],
                'payment_method' => (string)$user['stripe_payment_method_id'],
                'off_session' => 'true',
                'confirm' => 'true',
                'description' => 'Automatic wallet top-up',
                'metadata[user_id]' => (string)$iUserId,
                'metadata[auto_reload]' => '1',
                'metadata[attempt_key]' => $attemptKey,
            ), array('Idempotency-Key: ' . $attemptKey));

            $piId = (string)($pi['id'] ?? '');
            $piStatus = (string)($pi['status'] ?? '');
            $piCurrency = strtoupper((string)($pi['currency'] ?? ADS_CURRENCY));

            if ($piStatus === 'succeeded') {
                if ($piId !== '' && fmads_auto_reload_complete($pdo, $attemptKey, $iUserId, $amount, $piCurrency, $piId))
                    $iCharged++;
                else {
                    $upd = $pdo->prepare(
                        "UPDATE `bx_fmadserver_auto_reload_log`
                         SET status = 'failed', payment_intent_id = :pi, error_message = :err
                         WHERE attempt_key = :attempt_key AND status = 'pending'"
                    );
                    $upd->execute(array(
                        'pi' => $piId,
                        'err' => 'Could not record the wallet credit.',
                        'attempt_key' => $attemptKey,
                    ));
                }
            } elseif ($piStatus === 'processing' || $piStatus === 'requires_capture') {
                $upd = $pdo->prepare(
                    "UPDATE `bx_fmadserver_auto_reload_log`
                     SET payment_intent_id = :pi
                     WHERE attempt_key = :attempt_key AND status = 'pending'"
                );
                $upd->execute(array('pi' => $piId, 'attempt_key' => $attemptKey));
            } elseif ($piStatus === 'requires_action') {
                $upd = $pdo->prepare(
                    "UPDATE `bx_fmadserver_auto_reload_log`
                     SET status = 'requires_action', payment_intent_id = :pi,
                         error_message = :err
                     WHERE attempt_key = :attempt_key AND status = 'pending'"
                );
                $upd->execute(array(
                    'pi' => $piId,
                    'err' => 'The card needs authentication.',
                    'attempt_key' => $attemptKey,
                ));
            } else {
                $upd = $pdo->prepare(
                    "UPDATE `bx_fmadserver_auto_reload_log`
                     SET status = 'failed', payment_intent_id = :pi, error_message = :err
                     WHERE attempt_key = :attempt_key AND status = 'pending'"
                );
                $upd->execute(array(
                    'pi' => $piId,
                    'err' => mb_substr('Stripe status: ' . ($piStatus !== '' ? $piStatus : 'unknown'), 0, 255),
                    'attempt_key' => $attemptKey,
                ));
            }
        } catch (Throwable $e) {
            try {
                $upd = $pdo->prepare(
                    "UPDATE `bx_fmadserver_auto_reload_log`
                     SET status = 'failed', error_message = :err
                     WHERE attempt_key = :attempt_key AND status = 'pending'"
                );
                $upd->execute(array(
                    'err' => mb_substr($e->getMessage(), 0, 255),
                    'attempt_key' => $attemptKey,
                ));
            } catch (Throwable $ignore) {
            }
            error_log('Auto-reload failed for user ' . $iUserId . ': ' . $e->getMessage());
        }
    }

    return $iCharged;
}

/**
 * Stripe configuration is stored in the module settings table and can fall back to env vars.
 */
function fmads_stripe_secret($pdo)
{
    $sEnv = getenv('FM_ADS_STRIPE_SECRET');
    return trim(fmads_setting_get($pdo, 'stripe_secret_key', $sEnv !== false ? $sEnv : ''));
}

function fmads_stripe_publishable($pdo)
{
    $sEnv = getenv('FM_ADS_STRIPE_PUBLISHABLE');
    return trim(fmads_setting_get($pdo, 'stripe_publishable_key', $sEnv !== false ? $sEnv : ''));
}

function fmads_stripe_webhook_secret($pdo)
{
    $sEnv = getenv('FM_ADS_STRIPE_WEBHOOK_SECRET');
    return trim(fmads_setting_get($pdo, 'stripe_webhook_secret', $sEnv !== false ? $sEnv : ''));
}

function fmads_stripe_configured($pdo)
{
    return fmads_stripe_secret($pdo) !== '';
}

/**
 * Call the Stripe API with form-encoded body. Returns decoded array or throws.
 */
function fmads_stripe_request($pdo, $method, $path, $params = array(), $extraHeaders = array())
{
    $secret = fmads_stripe_secret($pdo);
    if ($secret === '')
        throw new RuntimeException('Stripe is not configured.');

    $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
    $ch = curl_init($url);
    if ($ch === false)
        throw new RuntimeException('Could not initialize HTTP client.');

    $headers = array_merge(array(
        'Authorization: Bearer ' . $secret,
        'Content-Type: application/x-www-form-urlencoded',
    ), is_array($extraHeaders) ? $extraHeaders : array());

    $opts = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    );

    $method = strtoupper($method);
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($params);
    } elseif ($method !== 'GET') {
        $opts[CURLOPT_CUSTOMREQUEST] = $method;
        if ($params !== array())
            $opts[CURLOPT_POSTFIELDS] = http_build_query($params);
    } elseif ($params !== array()) {
        $url .= (strpos($url, '?') !== false ? '&' : '?') . http_build_query($params);
        curl_setopt($ch, CURLOPT_URL, $url);
    }

    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno !== 0 || $body === false)
        throw new RuntimeException('Stripe request failed (network error).');

    $data = json_decode($body, true);
    if (!is_array($data))
        throw new RuntimeException('Stripe returned an invalid response.');

    if ($status >= 400) {
        $message = $data['error']['message'] ?? ('Stripe HTTP ' . $status);
        throw new RuntimeException((string)$message);
    }

    return $data;
}

/**
 * Verify Stripe webhook signature and return the decoded event array.
 */
function fmads_stripe_verify_webhook($payload, $sigHeader, $secret, $toleranceSeconds = 300)
{
    if ($secret === '')
        throw new RuntimeException('Webhook secret is not configured.');

    $parts = array();
    foreach (explode(',', (string)$sigHeader) as $item) {
        $item = trim($item);
        if ($item === '' || strpos($item, '=') === false)
            continue;
        list($k, $v) = explode('=', $item, 2);
        $parts[$k][] = $v;
    }

    $timestamp = isset($parts['t'][0]) ? (int)$parts['t'][0] : 0;
    $signatures = $parts['v1'] ?? array();

    if ($timestamp <= 0 || $signatures === array())
        throw new RuntimeException('Invalid Stripe-Signature header.');

    if (abs(time() - $timestamp) > $toleranceSeconds)
        throw new RuntimeException('Webhook timestamp outside tolerance.');

    $signedPayload = $timestamp . '.' . $payload;
    $expected = hash_hmac('sha256', $signedPayload, $secret);

    $match = false;
    foreach ($signatures as $sig) {
        if (hash_equals($expected, $sig)) {
            $match = true;
            break;
        }
    }

    if (!$match)
        throw new RuntimeException('Webhook signature verification failed.');

    $event = json_decode($payload, true);
    if (!is_array($event))
        throw new RuntimeException('Invalid webhook JSON.');

    return $event;
}

// ---------------------------------------------------------------------------
// Session / auth helpers
// ---------------------------------------------------------------------------

function fmads_session_start()
{
    if (session_status() !== PHP_SESSION_ACTIVE)
        @session_start();
}

function fmads_csrf_token()
{
    fmads_session_start();
    if (empty($_SESSION['fmads_csrf']))
        $_SESSION['fmads_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['fmads_csrf'];
}

function fmads_verify_csrf($token)
{
    fmads_session_start();
    return is_string($token)
        && isset($_SESSION['fmads_csrf'])
        && hash_equals($_SESSION['fmads_csrf'], $token);
}

function fmads_current_user($pdo)
{
    fmads_session_start();
    $userId = $_SESSION['fmads_user_id'] ?? null;

    if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId)))
        return null;

    $stmt = $pdo->prepare(
        'SELECT id, display_name, email, profile_id, role, status
         FROM `bx_fmadserver_users` WHERE id = :id LIMIT 1'
    );
    $stmt->execute(array('id' => (int)$userId));
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['fmads_user_id']);
        return null;
    }

    return $user;
}

function fmads_require_login($pdo)
{
    $user = fmads_current_user($pdo);
    if ($user === null) {
        header('Location: ' . fmads_url('login'));
        exit;
    }
    fmads_brand_pro_grant_monthly_credit($pdo, $user);
    return $user;
}

function fmads_require_admin($pdo)
{
    $user = fmads_require_login($pdo);
    if ($user['role'] !== 'admin')
        fmads_abort(403, 'Access denied', 'Access denied.', $user);
    return $user;
}

function fmads_abort($status, $title, $message, $user = null)
{
    if (isset($GLOBALS['fmads_template']) && is_object($GLOBALS['fmads_template'])) {
        $GLOBALS['fmads_template']->errorPage($status, $title, $message, $user);
        exit;
    }

    http_response_code((int)$status);
    exit(fmads_h($message));
}

function fmads_pdo()
{
    return $GLOBALS['fmads_pdo'];
}

function fmads_page_start()
{
    if (isset($GLOBALS['fmads_template']) && is_object($GLOBALS['fmads_template']))
        $GLOBALS['fmads_template']->pageStart();
    else
        ob_start();
}

function fmads_page_finish($sTitle, $sActive, $aUser)
{
    if (isset($GLOBALS['fmads_template']) && is_object($GLOBALS['fmads_template'])) {
        $sContent = $GLOBALS['fmads_template']->pageEnd();
        $GLOBALS['fmads_template']->renderAppPage($sTitle, $sActive, $aUser, $sContent);
    }
}
