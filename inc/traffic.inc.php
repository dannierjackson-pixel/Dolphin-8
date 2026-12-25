<?php

/**
 * Dolphin 8 - Traffic statistics helper.
 *
 * Records public HTML page views in sys_traffic_visits as one row per visitor
 * per day. The visitor IP address is never stored: rows use a salted SHA-256
 * hash of the IP address and user agent.
 *
 * Location uses Cloudflare/GeoIP headers when they are present. Otherwise it
 * asks the free ipwho.is lookup once per hashed IP and caches the answer in
 * sys_traffic_geo_cache. Private and local IPs are shown as Unknown.
 */

function bx_traffic_tables_exist(): bool
{
    static $bReady = null;
    if ($bReady !== null) {
        return $bReady;
    }
    $bReady = false;
    if (empty($GLOBALS['MySQL']) || !is_object($GLOBALS['MySQL'])) {
        return false;
    }
    try {
        $sVisits = $GLOBALS['MySQL']->getOne("SHOW TABLES LIKE 'sys_traffic_visits'");
        $sGeo = $GLOBALS['MySQL']->getOne("SHOW TABLES LIKE 'sys_traffic_geo_cache'");
        $bReady = !empty($sVisits) && !empty($sGeo);
    } catch (Throwable $e) {
        $bReady = false;
    }
    return $bReady;
}

function bx_traffic_salt(): string
{
    static $sSalt = null;
    if ($sSalt !== null) {
        return $sSalt;
    }
    $sFile = BX_DIRECTORY_PATH_CACHE . 'traffic-stats.key';
    $sData = @file_get_contents($sFile);
    if (is_string($sData)) {
        $sData = trim($sData);
        if (strlen($sData) >= 32) {
            $sSalt = $sData;
            return $sSalt;
        }
    }
    try {
        $sData = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        $sData = hash('sha256', uniqid('', true) . (defined('BX_DOL_URL_ROOT') ? BX_DOL_URL_ROOT : ''));
    }
    @file_put_contents($sFile, $sData, LOCK_EX);
    @chmod($sFile, 0600);
    $sSalt = $sData;
    return $sSalt;
}

function bx_traffic_client_ip(): string
{
    $aCandidates = array();
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $aCandidates[] = $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $aCandidates[] = $_SERVER['REMOTE_ADDR'];
    }
    foreach ($aCandidates as $sIp) {
        $sIp = trim((string)$sIp);
        if (filter_var($sIp, FILTER_VALIDATE_IP)) {
            return $sIp;
        }
    }
    return '';
}

function bx_traffic_is_public_ip(string $sIp): bool
{
    if ($sIp === '') {
        return false;
    }
    return filter_var($sIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function bx_traffic_is_bot(string $sUserAgent): bool
{
    return (bool)preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|yandex|baidu|duckduckbot|semrush|ahrefs|mj12bot|petalbot|applebot/i', $sUserAgent);
}

function bx_traffic_us_states(): array
{
    return array(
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

function bx_traffic_ca_provinces(): array
{
    return array(
        'AB' => 'Alberta', 'BC' => 'British Columbia', 'MB' => 'Manitoba',
        'NB' => 'New Brunswick', 'NL' => 'Newfoundland and Labrador', 'NS' => 'Nova Scotia',
        'NT' => 'Northwest Territories', 'NU' => 'Nunavut', 'ON' => 'Ontario',
        'PE' => 'Prince Edward Island', 'QC' => 'Quebec', 'SK' => 'Saskatchewan',
        'YT' => 'Yukon',
    );
}

function bx_traffic_region_name(string $sCountry, string $sRegionCode, string $sFallback = ''): string
{
    $sCountry = strtoupper($sCountry);
    $sRegionCode = strtoupper($sRegionCode);
    $aMap = array();
    if ($sCountry === 'US') {
        $aMap = bx_traffic_us_states();
    } elseif ($sCountry === 'CA') {
        $aMap = bx_traffic_ca_provinces();
    }
    if ($sRegionCode !== '' && isset($aMap[$sRegionCode])) {
        return $aMap[$sRegionCode];
    }
    return $sFallback !== '' ? $sFallback : $sRegionCode;
}

function bx_traffic_geo_empty(): array
{
    return array(
        'country_code' => '',
        'country_name' => '',
        'region_code' => '',
        'region_name' => '',
    );
}

function bx_traffic_geo_lookup_ip(string $sIp): array
{
    $aGeo = bx_traffic_geo_empty();
    if (!bx_traffic_is_public_ip($sIp)) {
        return $aGeo;
    }

    $sUrl = 'https://ipwho.is/' . rawurlencode($sIp) . '?fields=success,country,country_code,region,region_code';
    $sBody = false;
    if (function_exists('curl_init')) {
        $oCurl = curl_init($sUrl);
        curl_setopt_array($oCurl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 4,
            CURLOPT_USERAGENT => 'Dolphin8-TrafficStats/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
        ));
        $sBody = curl_exec($oCurl);
        curl_close($oCurl);
    } else {
        $aContext = stream_context_create(array(
            'http' => array(
                'timeout' => 4,
                'ignore_errors' => true,
                'header' => "User-Agent: Dolphin8-TrafficStats/1.0\r\n",
            ),
        ));
        $sBody = @file_get_contents($sUrl, false, $aContext);
    }
    if (!is_string($sBody) || $sBody === '') {
        return $aGeo;
    }
    $aData = json_decode($sBody, true);
    if (!is_array($aData) || empty($aData['success']) || empty($aData['country_code'])) {
        return $aGeo;
    }

    $sCountryCode = strtoupper(substr((string)$aData['country_code'], 0, 2));
    $sRegionCode = strtoupper(substr((string)($aData['region_code'] ?? ''), 0, 16));
    $sCountryName = substr((string)($aData['country'] ?? ''), 0, 100);
    $sRegionName = substr((string)($aData['region'] ?? ''), 0, 100);
    $sRegionName = bx_traffic_region_name($sCountryCode, $sRegionCode, $sRegionName);

    return array(
        'country_code' => $sCountryCode,
        'country_name' => $sCountryName,
        'region_code' => $sRegionCode,
        'region_name' => $sRegionName,
    );
}

function bx_traffic_geo_resolve(string $sIp): array
{
    if (!bx_traffic_is_public_ip($sIp)) {
        return bx_traffic_geo_empty();
    }

    $sCountry = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? '')));
    $sRegion = strtoupper(trim((string)($_SERVER['HTTP_CF_REGION'] ?? $_SERVER['GEOIP_REGION'] ?? '')));
    if ($sCountry !== '' && $sCountry !== 'XX' && $sCountry !== 'T1') {
        if (!in_array($sCountry, array('US', 'CA'), true) || $sRegion !== '') {
            return array(
                'country_code' => $sCountry,
                'country_name' => '',
                'region_code' => substr($sRegion, 0, 16),
                'region_name' => bx_traffic_region_name($sCountry, $sRegion, ''),
            );
        }
    }

    return bx_traffic_geo_lookup_ip($sIp);
}

function bx_traffic_geo_for_visitor(string $sIp): array
{
    $aGeo = bx_traffic_geo_empty();
    if (!bx_traffic_is_public_ip($sIp)) {
        return $aGeo;
    }

    $sIpHashed = hash('sha256', $sIp . '|geo|' . bx_traffic_salt());
    $aRow = null;
    try {
        $aRow = $GLOBALS['MySQL']->getRow("SELECT * FROM `sys_traffic_geo_cache` WHERE `ip_hash` = ?", array($sIpHashed));
    } catch (Throwable $e) {
        $aRow = null;
    }

    if (is_array($aRow)) {
        $bHasGeo = !empty($aRow['country_code']);
        $iAge = time() - (int)$aRow['updated_at'];
        $iTtl = $bHasGeo ? 30 * 86400 : 3600;
        if ($iAge >= 0 && $iAge < $iTtl) {
            return array(
                'country_code' => (string)$aRow['country_code'],
                'country_name' => (string)$aRow['country_name'],
                'region_code' => (string)$aRow['region_code'],
                'region_name' => (string)$aRow['region_name'],
            );
        }
    }

    $aGeo = bx_traffic_geo_resolve($sIp);
    try {
        $GLOBALS['MySQL']->query(
            "REPLACE INTO `sys_traffic_geo_cache` (`ip_hash`,`country_code`,`country_name`,`region_code`,`region_name`,`updated_at`) VALUES (?,?,?,?,?,?)",
            array($sIpHashed, $aGeo['country_code'], $aGeo['country_name'], $aGeo['region_code'], $aGeo['region_name'], time())
        );
    } catch (Throwable $e) {
        // A cache write must never break page output.
    }
    return $aGeo;
}

function bx_traffic_should_track(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return false;
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        return false;
    }
    if (!empty($_SERVER['HTTP_SEC_FETCH_DEST']) && $_SERVER['HTTP_SEC_FETCH_DEST'] !== 'document') {
        return false;
    }
    $sUserAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (stripos($sUserAgent, 'Dolphin8-Test') !== false) {
        return false;
    }
    $sUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $sScript = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $sPath = $sUri . ' ' . $sScript;
    foreach (array('/administration/', '/firewall/', '/install/', '/periodic/', '/logs/') as $sExclude) {
        if (strpos($sPath, $sExclude) !== false) {
            return false;
        }
    }
    if (!empty($_SERVER['HTTP_ACCEPT']) && stripos((string)$_SERVER['HTTP_ACCEPT'], 'text/html') === false) {
        return false;
    }
    return true;
}

function bx_traffic_track_request(): void
{
    if (!bx_traffic_should_track() || !bx_traffic_tables_exist()) {
        return;
    }

    try {
        $sIp = bx_traffic_client_ip();
        if ($sIp === '') {
            return;
        }
        $sUserAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
        $sVisitorHash = hash('sha256', $sIp . '|' . $sUserAgent . '|' . bx_traffic_salt());
        $aGeo = bx_traffic_geo_for_visitor($sIp);
        $iNow = time();
        $sDay = date('Y-m-d', $iNow);
        $iBot = bx_traffic_is_bot($sUserAgent) ? 1 : 0;

        $GLOBALS['MySQL']->query(
            "INSERT INTO `sys_traffic_visits` (`day`,`visitor_hash`,`country_code`,`country_name`,`region_code`,`region_name`,`is_bot`,`pageviews`,`first_seen`,`last_seen`) VALUES (?,?,?,?,?,?,?,1,?,?) ON DUPLICATE KEY UPDATE `pageviews` = `pageviews` + 1, `last_seen` = VALUES(`last_seen`)",
            array(
                $sDay, $sVisitorHash,
                $aGeo['country_code'], $aGeo['country_name'], $aGeo['region_code'], $aGeo['region_name'],
                $iBot, $iNow, $iNow,
            )
        );
    } catch (Throwable $e) {
        // Never break a page because traffic logging failed.
    }
}

function bx_traffic_purge_old(int $iDays = 400): int
{
    if (!bx_traffic_tables_exist()) {
        return 0;
    }
    $sCutoff = date('Y-m-d', time() - $iDays * 86400);
    $iDeleted = 0;
    try {
        $iDeleted = $GLOBALS['MySQL']->query("DELETE FROM `sys_traffic_visits` WHERE `day` < ?", array($sCutoff));
        $GLOBALS['MySQL']->query("DELETE FROM `sys_traffic_geo_cache` WHERE `updated_at` < ?", array(time() - 60 * 86400));
    } catch (Throwable $e) {
        // Keep the page usable if cleanup fails.
    }
    return $iDeleted;
}
