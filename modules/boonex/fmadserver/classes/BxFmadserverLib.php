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
    return '<iframe src="' . fmads_url('serveAd', array('zone' => 'articles'))
        . '" title="Advertisement" loading="lazy" style="border:0;width:100%;height:150px;"></iframe>';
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
        '~<iframe\b[^>]*src=["\'][^"\']*r=fmadserver/serveAd[^"\']*zone=articles[^"\']*["\'][^>]*>\s*</iframe>~is',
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
    );

    try {
        $stmt = $pdo->query(
            "SELECT setting_key, setting_value
             FROM `bx_fmadserver_settings`
             WHERE setting_key IN ('cpc_cents', 'cpm_cents', 'video_cpc_cents', 'video_cpm_cents', 'free_impressions')"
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
function fmads_save_pricing($pdo, $cpcCents, $cpmCents, $freeImpressions, $videoCpcCents = 0, $videoCpmCents = 0)
{
    fmads_setting_set($pdo, 'cpc_cents', (int)$cpcCents);
    fmads_setting_set($pdo, 'cpm_cents', (int)$cpmCents);
    fmads_setting_set($pdo, 'video_cpc_cents', (int)$videoCpcCents);
    fmads_setting_set($pdo, 'video_cpm_cents', (int)$videoCpmCents);
    fmads_setting_set($pdo, 'free_impressions', (int)$freeImpressions);
}

/**
 * Click and impression prices for one ad type.
 */
function fmads_ad_rates($pricing, $adType)
{
    if ((string)$adType === 'video') {
        return array(
            'cpc_cents' => max(0, (int)($pricing['video_cpc_cents'] ?? 0)),
            'cpm_cents' => max(0, (int)($pricing['video_cpm_cents'] ?? 0)),
        );
    }

    return array(
        'cpc_cents' => max(0, (int)($pricing['cpc_cents'] ?? 0)),
        'cpm_cents' => max(0, (int)($pricing['cpm_cents'] ?? 0)),
    );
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
function fmads_pricing_summary($pricing)
{
    $free = max(0, (int)($pricing['free_impressions'] ?? 0));
    $parts = array();

    foreach (array('image' => 'Image ads', 'video' => 'Video ads') as $type => $label) {
        $rates = fmads_ad_rates($pricing, $type);
        $costs = array();
        if ($rates['cpm_cents'] > 0)
            $costs[] = '$' . fmads_dollars($rates['cpm_cents']) . ' per 1,000 impressions';
        if ($rates['cpc_cents'] > 0)
            $costs[] = '$' . fmads_dollars($rates['cpc_cents']) . ' per click';
        if ($costs !== array())
            $parts[] = $label . ': ' . implode(' and ', $costs);
    }

    if ($parts === array()) {
        return $free > 0
            ? 'Each ad gets ' . number_format($free) . ' free impressions. Ads run free after that.'
            : 'Ads run free. There is no charge for impressions or clicks.';
    }

    $freeText = $free > 0
        ? 'Each ad gets ' . number_format($free) . ' free impressions. After that, '
        : '';

    return $freeText . implode('; ', $parts) . '. These charges are paid from your wallet.';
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
function fmads_stripe_request($pdo, $method, $path, $params = array())
{
    $secret = fmads_stripe_secret($pdo);
    if ($secret === '')
        throw new RuntimeException('Stripe is not configured.');

    $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
    $ch = curl_init($url);
    if ($ch === false)
        throw new RuntimeException('Could not initialize HTTP client.');

    $headers = array(
        'Authorization: Bearer ' . $secret,
        'Content-Type: application/x-www-form-urlencoded',
    );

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
        'SELECT id, display_name, email, role, status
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
