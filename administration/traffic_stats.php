<?php

/**
 * Dolphin 8 - Traffic Stats dashboard page.
 * Shows daily, weekly, monthly and yearly page view trends and visitor locations.
 */

require_once( '../inc/header.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'profiles.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'admin_design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'utils.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'traffic.inc.php' );

$logged['admin'] = member_auth( 1, true, true );

function bx_ts_esc($mixedValue)
{
    return htmlspecialchars((string)$mixedValue, ENT_QUOTES, 'UTF-8');
}

function bx_ts_month_names()
{
    return array(
        1 => 'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December',
    );
}

$sFormUrl = BX_DOL_URL_ADMIN . 'traffic_stats.php';
$bTablesExist = bx_traffic_tables_exist();
$db = $GLOBALS['MySQL'];

// Export must run before any HTML output.
if ($bTablesExist && isset($_GET['action']) && $_GET['action'] === 'export') {
    $aExportRows = $db->getAll(
        "SELECT `day`, `country_code`, `country_name`, `region_code`, `region_name`, `is_bot`, COUNT(DISTINCT `visitor_hash`) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews "
        . "FROM `sys_traffic_visits` GROUP BY `day`, `country_code`, `country_name`, `region_code`, `region_name`, `is_bot` ORDER BY `day` ASC"
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dolphin8-traffic-' . date('Ymd-His') . '.csv"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    $oOut = fopen('php://output', 'w');
    fputcsv($oOut, array('day', 'country_code', 'country_name', 'region_code', 'region_name', 'is_bot', 'visitors', 'pageviews'));
    foreach ($aExportRows as $aExportRow) {
        fputcsv($oOut, array(
            $aExportRow['day'],
            $aExportRow['country_code'],
            $aExportRow['country_name'],
            $aExportRow['region_code'],
            $aExportRow['region_name'],
            (int)$aExportRow['is_bot'],
            (int)$aExportRow['visitors'],
            (int)$aExportRow['pageviews'],
        ));
    }
    fclose($oOut);
    exit;
}

$sMessage = '';
$bError = false;

if ($bTablesExist && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['traffic_action']) && $_POST['traffic_action'] === 'purge') {
    $iDeleted = bx_traffic_purge_old(400);
    $sMessage = 'Deleted ' . (int)$iDeleted . ' old visitor-day record' . ($iDeleted === 1 ? '' : 's') . ' older than 400 days.';
}

if ($bTablesExist && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['traffic_action']) && $_POST['traffic_action'] === 'geo_settings') {
    $sGeoSource = (isset($_POST['geo_source']) && $_POST['geo_source'] === 'local') ? 'local' : 'online';
    $sGeoFile = trim((string)($_POST['geo_file'] ?? ''));
    $sGeoDesc = '';
    $bSaveGeo = true;
    if ($sGeoSource === 'local') {
        $sGeoPath = bx_traffic_geo_local_path($sGeoFile);
        if ($sGeoFile === '') {
            $sMessage = 'Enter the server path of the GeoIP database file.';
            $bError = true;
            $bSaveGeo = false;
        } elseif ($sGeoPath === '' || !is_file($sGeoPath) || !is_readable($sGeoPath)) {
            $sMessage = 'The GeoIP database file was not found or is not readable: ' . $sGeoPath;
            $bError = true;
            $bSaveGeo = false;
        } else {
            try {
                require_once BX_DIRECTORY_PATH_INC . 'traffic_geoip.inc.php';
                $oGeoTest = new BxTrafficGeoIpReader($sGeoPath);
                $sGeoDesc = $oGeoTest->getDescription();
            } catch (Throwable $e) {
                $sMessage = 'The GeoIP database file could not be used: ' . $e->getMessage();
                $bError = true;
                $bSaveGeo = false;
            }
        }
    }
    if ($bSaveGeo) {
        if (bx_traffic_geo_save_settings($sGeoSource, $sGeoFile)) {
            if ($sGeoSource === 'local') {
                $sMessage = 'Saved. Location uses the local GeoIP database file. No visitor IP is sent to another server.'
                    . ($sGeoDesc !== '' ? ' Database: ' . $sGeoDesc . '.' : '');
            } else {
                $sMessage = 'Saved. Location uses the online ipwho.is lookup.';
            }
        } else {
            $sMessage = 'The location settings could not be saved. Check that the cache/ folder is writable.';
            $bError = true;
        }
    }
}

if (!$bTablesExist) {
    $iNameIndex = 1;
    $_page = array(
        'name_index' => $iNameIndex,
        'css_name' => array(),
        'js_name' => array(),
        'header' => 'Traffic Stats',
    );
    $_page_cont[$iNameIndex]['page_main_code'] = DesignBoxAdmin(
        'Traffic Stats',
        '<p>The traffic statistics tables are not installed yet. Run <code>sql/update_v8_traffic.sql</code> in your database, then reload this page.</p>'
    );
    PageCodeAdmin();
    exit;
}

$aRanges = array(7 => '1 Week', 14 => '2 Weeks', 21 => '3 Weeks', 28 => '4 Weeks');
$sView = isset($_GET['view']) ? (string)$_GET['view'] : 'days';
if (!in_array($sView, array('days', 'month', 'year'), true)) {
    $sView = 'days';
}
$iRange = (int)($_GET['range'] ?? 7);
if (!isset($aRanges[$iRange])) {
    $iRange = 7;
}

$iNow = time();
$iThisYear = (int)date('Y', $iNow);
$iThisMonth = (int)date('n', $iNow);
$iYear = (int)($_GET['year'] ?? $iThisYear);
if ($iYear < 2000 || $iYear > $iThisYear) {
    $iYear = $iThisYear;
}
$iMonth = (int)($_GET['month'] ?? $iThisMonth);
if ($iMonth < 1 || $iMonth > 12) {
    $iMonth = $iThisMonth;
}
$bIncludeBots = !empty($_GET['bots']);
$iBotFilter = $bIncludeBots ? 1 : 0;

$sOldestDay = $db->getOne("SELECT MIN(`day`) FROM `sys_traffic_visits`");
$iStartYear = $sOldestDay ? (int)substr((string)$sOldestDay, 0, 4) : $iThisYear;
if ($iStartYear < 2000 || $iStartYear > $iThisYear) {
    $iStartYear = $iThisYear;
}
$aYears = range($iStartYear, $iThisYear);
$aMonths = bx_ts_month_names();

$iEndTs = strtotime(date('Y-m-d', $iNow));
if ($sView === 'month') {
    $iStartTs = mktime(0, 0, 0, $iMonth, 1, $iYear);
    $iEndTs = mktime(0, 0, 0, $iMonth + 1, 0, $iYear);
    $sPeriodLabel = $aMonths[$iMonth] . ' ' . $iYear;
} elseif ($sView === 'year') {
    $iStartTs = mktime(0, 0, 0, 1, 1, $iYear);
    $iEndTs = mktime(0, 0, 0, 12, 31, $iYear);
    $sPeriodLabel = (string)$iYear;
} else {
    $iStartTs = strtotime('-' . ($iRange - 1) . ' days', $iEndTs);
    $sPeriodLabel = $aRanges[$iRange];
}
$sStart = date('Y-m-d', $iStartTs);
$sEnd = date('Y-m-d', $iEndTs);

$aSummary = $db->getRow(
    "SELECT COUNT(DISTINCT `visitor_hash`) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews FROM `sys_traffic_visits` WHERE `day` BETWEEN ? AND ? AND `is_bot` = ?",
    array($sStart, $sEnd, $iBotFilter)
);
$iPageviews = (int)($aSummary['pageviews'] ?? 0);
$iVisitors = (int)($aSummary['visitors'] ?? 0);
$iAvgPages = $iVisitors > 0 ? round($iPageviews / $iVisitors, 1) : 0;

$aLabels = array();
$aPageviews = array();
$aVisitors = array();
$iBusiestValue = 0;
$sBusiestLabel = '';

if ($sView === 'year') {
    $aRows = $db->getAll(
        "SELECT DATE_FORMAT(`day`, '%Y-%m') AS ym, COUNT(DISTINCT `visitor_hash`) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews "
        . "FROM `sys_traffic_visits` WHERE `day` BETWEEN ? AND ? AND `is_bot` = ? GROUP BY ym ORDER BY ym ASC",
        array($sStart, $sEnd, $iBotFilter)
    );
    $aByMonth = array();
    foreach ($aRows as $aRow) {
        $aByMonth[(string)$aRow['ym']] = $aRow;
    }
    for ($iMonthCursor = 1; $iMonthCursor <= 12; $iMonthCursor++) {
        $sKey = sprintf('%04d-%02d', $iYear, $iMonthCursor);
        $iPv = isset($aByMonth[$sKey]) ? (int)$aByMonth[$sKey]['pageviews'] : 0;
        $iUv = isset($aByMonth[$sKey]) ? (int)$aByMonth[$sKey]['visitors'] : 0;
        $sLabel = date('M', mktime(0, 0, 0, $iMonthCursor, 1, $iYear));
        $aLabels[] = $sLabel;
        $aPageviews[] = $iPv;
        $aVisitors[] = $iUv;
        if ($iPv > $iBusiestValue) {
            $iBusiestValue = $iPv;
            $sBusiestLabel = $sLabel;
        }
    }
} else {
    $aRows = $db->getAll(
        "SELECT `day`, COUNT(*) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews FROM `sys_traffic_visits` "
        . "WHERE `day` BETWEEN ? AND ? AND `is_bot` = ? GROUP BY `day` ORDER BY `day` ASC",
        array($sStart, $sEnd, $iBotFilter)
    );
    $aByDay = array();
    foreach ($aRows as $aRow) {
        $aByDay[(string)$aRow['day']] = $aRow;
    }
    $oDay = new DateTime($sStart);
    $oEndDay = new DateTime($sEnd);
    while ($oDay <= $oEndDay) {
        $sDayKey = $oDay->format('Y-m-d');
        $iPv = isset($aByDay[$sDayKey]) ? (int)$aByDay[$sDayKey]['pageviews'] : 0;
        $iUv = isset($aByDay[$sDayKey]) ? (int)$aByDay[$sDayKey]['visitors'] : 0;
        $sLabel = $oDay->format('M j');
        $aLabels[] = $sLabel;
        $aPageviews[] = $iPv;
        $aVisitors[] = $iUv;
        if ($iPv > $iBusiestValue) {
            $iBusiestValue = $iPv;
            $sBusiestLabel = $sLabel;
        }
        $oDay->modify('+1 day');
    }
}

$aCountries = $db->getAll(
    "SELECT `country_code`, MAX(`country_name`) AS country_name, COUNT(DISTINCT `visitor_hash`) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews "
    . "FROM `sys_traffic_visits` WHERE `day` BETWEEN ? AND ? AND `is_bot` = ? AND `country_code` <> '' "
    . "GROUP BY `country_code` ORDER BY pageviews DESC, visitors DESC LIMIT 15",
    array($sStart, $sEnd, $iBotFilter)
);
$aUsStates = $db->getAll(
    "SELECT `region_code`, MAX(`region_name`) AS region_name, COUNT(DISTINCT `visitor_hash`) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews "
    . "FROM `sys_traffic_visits` WHERE `day` BETWEEN ? AND ? AND `is_bot` = ? AND `country_code` = 'US' AND (`region_code` <> '' OR `region_name` <> '') "
    . "GROUP BY `region_code` ORDER BY pageviews DESC, visitors DESC LIMIT 30",
    array($sStart, $sEnd, $iBotFilter)
);
$aCaProvinces = $db->getAll(
    "SELECT `region_code`, MAX(`region_name`) AS region_name, COUNT(DISTINCT `visitor_hash`) AS visitors, COALESCE(SUM(`pageviews`), 0) AS pageviews "
    . "FROM `sys_traffic_visits` WHERE `day` BETWEEN ? AND ? AND `is_bot` = ? AND `country_code` = 'CA' AND (`region_code` <> '' OR `region_name` <> '') "
    . "GROUP BY `region_code` ORDER BY pageviews DESC, visitors DESC LIMIT 20",
    array($sStart, $sEnd, $iBotFilter)
);

$aTotals = $db->getRow("SELECT COUNT(*) AS rows_count, MIN(`day`) AS oldest, MAX(`day`) AS newest FROM `sys_traffic_visits`");
$iStoredRows = (int)($aTotals['rows_count'] ?? 0);
$sOldestStored = (string)($aTotals['oldest'] ?? '');
$sNewestStored = (string)($aTotals['newest'] ?? '');

$fnViewUrl = function (array $aParams) use ($sFormUrl, $bIncludeBots) {
    if ($bIncludeBots && !isset($aParams['bots'])) {
        $aParams['bots'] = 1;
    }
    return $sFormUrl . '?' . http_build_query($aParams);
};
$sActiveStyle = 'background:#2c6fbb;border-color:#2c6fbb;color:#fff;';

$sHtml = '';
if ($sMessage !== '') {
    $sBoxStyle = $bError
        ? 'padding:10px 12px;margin-bottom:12px;border:1px solid #e0b4b4;background:#fde8e8;color:#9b1c1c;border-radius:4px;'
        : 'padding:10px 12px;margin-bottom:12px;border:1px solid #b8e0c2;background:#eaf7ee;color:#1e6b35;border-radius:4px;';
    $sHtml .= '<div style="' . $sBoxStyle . '">' . bx_ts_esc($sMessage) . '</div>';
}

$sHtml .= '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:10px;">'
    . 'Public page views are recorded on the server once per page load. Each visitor counts once per day, using a salted hash instead of the IP address. '
    . 'Known bots are excluded from the default view.'
    . '</p>';

$sHtml .= '<div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:0 0 12px 0;">';
foreach ($aRanges as $iRangeKey => $sRangeLabel) {
    $bActive = ($sView === 'days' && $iRange === $iRangeKey);
    $sHtml .= '<a class="bx-btn bx-btn-small" style="' . ($bActive ? $sActiveStyle : '') . '" href="' . bx_ts_esc($fnViewUrl(array('view' => 'days', 'range' => $iRangeKey))) . '">' . bx_ts_esc($sRangeLabel) . '</a>';
}
$bMonthActive = ($sView === 'month');
$bYearActive = ($sView === 'year');
$sHtml .= '<a class="bx-btn bx-btn-small" style="' . ($bMonthActive ? $sActiveStyle : '') . '" href="' . bx_ts_esc($fnViewUrl(array('view' => 'month', 'month' => $iMonth, 'year' => $iYear))) . '">Month</a>';
$sHtml .= '<a class="bx-btn bx-btn-small" style="' . ($bYearActive ? $sActiveStyle : '') . '" href="' . bx_ts_esc($fnViewUrl(array('view' => 'year', 'year' => $iYear))) . '">Year</a>';
$sBotsParams = array('view' => $sView);
if ($sView === 'days') {
    $sBotsParams['range'] = $iRange;
} elseif ($sView === 'month') {
    $sBotsParams['month'] = $iMonth;
    $sBotsParams['year'] = $iYear;
} else {
    $sBotsParams['year'] = $iYear;
}
if ($bIncludeBots) {
    $sHtml .= '<a class="bx-btn bx-btn-small" style="margin-left:auto;" href="' . bx_ts_esc($sFormUrl . '?' . http_build_query($sBotsParams)) . '">Hide bots</a>';
} else {
    $sBotsParams['bots'] = 1;
    $sHtml .= '<a class="bx-btn bx-btn-small" style="margin-left:auto;" href="' . bx_ts_esc($sFormUrl . '?' . http_build_query($sBotsParams)) . '">Include bots</a>';
}
$sHtml .= '</div>';

if ($sView === 'month' || $sView === 'year') {
    $sHtml .= '<form method="get" action="' . bx_ts_esc($sFormUrl) . '" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 12px 0;">'
        . '<input type="hidden" name="view" value="' . bx_ts_esc($sView) . '" />';
    if ($bIncludeBots) {
        $sHtml .= '<input type="hidden" name="bots" value="1" />';
    }
    if ($sView === 'month') {
        $sHtml .= '<label for="traffic_month">Month</label><select id="traffic_month" name="month" class="form_input_select bx-def-font-inputs">';
        foreach ($aMonths as $iMonthValue => $sMonthName) {
            $sHtml .= '<option value="' . (int)$iMonthValue . '"' . ($iMonthValue === $iMonth ? ' selected="selected"' : '') . '>' . bx_ts_esc($sMonthName) . '</option>';
        }
        $sHtml .= '</select>';
    }
    $sHtml .= '<label for="traffic_year">Year</label><select id="traffic_year" name="year" class="form_input_select bx-def-font-inputs">';
    foreach (array_reverse($aYears) as $iYearValue) {
        $sHtml .= '<option value="' . (int)$iYearValue . '"' . ($iYearValue === $iYear ? ' selected="selected"' : '') . '>' . (int)$iYearValue . '</option>';
    }
    $sHtml .= '</select><button type="submit" class="bx-btn bx-btn-small">Go</button></form>';
}

$sHeading = $sView === 'days' ? 'Last ' . bx_ts_esc($sPeriodLabel) : bx_ts_esc($sPeriodLabel);
$sHtml .= '<h3 style="margin:12px 0 8px 0;">' . $sHeading . '</h3>';

$sHtml .= '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;">'
    . '<div style="flex:1 1 160px;border:1px solid #e5e5e5;border-radius:6px;padding:10px 12px;background:#fafafa;"><div class="bx-def-font-small bx-def-font-grayed">Page views</div><div style="font-size:24px;font-weight:600;">' . number_format($iPageviews) . '</div></div>'
    . '<div style="flex:1 1 160px;border:1px solid #e5e5e5;border-radius:6px;padding:10px 12px;background:#fafafa;"><div class="bx-def-font-small bx-def-font-grayed">Unique visitors</div><div style="font-size:24px;font-weight:600;">' . number_format($iVisitors) . '</div></div>'
    . '<div style="flex:1 1 160px;border:1px solid #e5e5e5;border-radius:6px;padding:10px 12px;background:#fafafa;"><div class="bx-def-font-small bx-def-font-grayed">Pages per visitor</div><div style="font-size:24px;font-weight:600;">' . bx_ts_esc($iAvgPages) . '</div></div>'
    . '<div style="flex:1 1 160px;border:1px solid #e5e5e5;border-radius:6px;padding:10px 12px;background:#fafafa;"><div class="bx-def-font-small bx-def-font-grayed">Busiest ' . ($sView === 'year' ? 'month' : 'day') . '</div><div style="font-size:24px;font-weight:600;">' . ($sBusiestLabel !== '' ? bx_ts_esc($sBusiestLabel) : '&mdash;') . '</div></div>'
    . '</div>';

if ($iPageviews === 0) {
    $sHtml .= '<p style="margin-bottom:10px;">No page views were recorded for this period yet. Visit the public site to start collecting data.</p>';
}

$sChartData = json_encode(array(
    'labels' => $aLabels,
    'pageviews' => $aPageviews,
    'visitors' => $aVisitors,
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if ($sChartData === false) {
    $sChartData = '{"labels":[],"pageviews":[],"visitors":[]}';
}

$sHtml .= '<div style="position:relative;height:340px;background:#fff;border:1px solid #e5e5e5;border-radius:6px;padding:10px;margin-bottom:16px;">'
    . '<canvas id="trafficChart"></canvas></div>'
    . '<script src="' . bx_ts_esc(BX_DOL_URL_PLUGINS . 'chart4.min.js') . '"></script>'
    . '<script>(function () {'
    . 'var trafficData = ' . $sChartData . ';'
    . 'var el = document.getElementById("trafficChart");'
    . 'if (!el || typeof Chart === "undefined") return;'
    . 'new Chart(el, {'
    . 'type: "bar",'
    . 'data: {labels: trafficData.labels, datasets: ['
    . '{label: "Page views", data: trafficData.pageviews, backgroundColor: "rgba(44,111,187,0.65)", borderColor: "rgb(44,111,187)", borderWidth: 1, borderRadius: 3, order: 2},'
    . '{label: "Visitors", data: trafficData.visitors, type: "line", borderColor: "rgb(40,167,69)", backgroundColor: "rgba(40,167,69,0.15)", borderWidth: 2, pointRadius: 3, tension: 0.25, fill: false, order: 1}'
    . ']},'
    . 'options: {responsive: true, maintainAspectRatio: false, interaction: {mode: "index", intersect: false}, plugins: {legend: {position: "top"}}, scales: {y: {beginAtZero: true, ticks: {precision: 0}}, x: {ticks: {autoSkip: true, maxRotation: 0}}}}'
    . '});'
    . '})();</script>';

$aGeoSettings = bx_traffic_geo_settings();
$bGeoLocal = ($aGeoSettings['source'] === 'local');
$sGeoStatus = '';
$bGeoLocalUsable = false;
if ($bGeoLocal) {
    $sGeoPath = bx_traffic_geo_local_path($aGeoSettings['file']);
    if ($sGeoPath !== '' && is_file($sGeoPath) && is_readable($sGeoPath)) {
        try {
            require_once BX_DIRECTORY_PATH_INC . 'traffic_geoip.inc.php';
            $oGeoStatus = new BxTrafficGeoIpReader($sGeoPath);
            $bGeoLocalUsable = true;
            $aGeoMeta = $oGeoStatus->getMetadata();
            $iGeoBuild = (int)($aGeoMeta['build_epoch'] ?? 0);
            $sGeoStatus = 'Current file: ' . $sGeoPath . ' (' . $oGeoStatus->getDescription()
                . ($iGeoBuild > 0 ? ', built ' . date('Y-m-d', $iGeoBuild) : '') . ')';
        } catch (Throwable $e) {
            $sGeoStatus = 'File problem: ' . $e->getMessage() . ' Locations stay Unknown until this is fixed. No online lookup is used.';
        }
    } else {
        $sGeoStatus = 'File problem: the file was not found or is not readable. Locations stay Unknown until this is fixed. No online lookup is used.';
    }
}

$sHtml .= '<p class="bx-def-font-small bx-def-font-grayed" style="margin:-8px 0 16px 0;">'
    . ($bGeoLocal
        ? 'Location uses server GeoIP or Cloudflare headers when present. Otherwise it uses the local GeoIP database file. No visitor IP leaves this server. Answers are cached by hashed IP. Private and local IPs show as Unknown. US state and Canadian province names come from the location region code.'
        : 'Location uses server GeoIP or Cloudflare headers when present, otherwise the free ipwho.is lookup. The answer is cached by hashed IP for 30 days. Private and local IPs show as Unknown. US state and Canadian province names come from the location region code.')
    . '</p>';

$sHtml .= '<div style="border:1px solid #e5e5e5;border-radius:6px;padding:10px 12px;margin:0 0 16px 0;background:#fafafa;">'
    . '<h3 style="margin:0 0 6px 0;">Location source</h3>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:8px;">Choose where visitor locations come from. The local option reads a MaxMind DB (.mmdb) file on this server, such as GeoLite2 Country/City or DB-IP Lite. No visitor IP is sent to another server. Cloudflare and server GeoIP headers are still used first when present.</p>'
    . '<form method="post" action="' . bx_ts_esc($sFormUrl) . '">'
    . '<input type="hidden" name="traffic_action" value="geo_settings" />'
    . '<p style="margin-bottom:6px;"><label><input type="radio" name="geo_source" value="online"' . (!$bGeoLocal ? ' checked="checked"' : '') . ' /> Online lookup (ipwho.is)</label></p>'
    . '<p style="margin-bottom:6px;"><label><input type="radio" name="geo_source" value="local"' . ($bGeoLocal ? ' checked="checked"' : '') . ' /> Local GeoIP database file (.mmdb)</label></p>'
    . '<p style="margin-bottom:6px;"><label for="traffic_geo_file">Database file path</label><br />'
    . '<input type="text" id="traffic_geo_file" name="geo_file" value="' . bx_ts_esc($aGeoSettings['file']) . '" class="form_input_text bx-def-font-inputs" style="width:100%;max-width:640px;" placeholder="/path/to/GeoLite2-City.mmdb" /></p>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:8px;">Use a full server path, or a path relative to the site folder, for example <code>cache/geodb/GeoLite2-City.mmdb</code>. Keep the database file outside the public site folder when possible, or in a protected folder. In local mode, if the file is missing or invalid, locations show as Unknown and no online lookup is used.</p>'
    . '<button type="submit" class="bx-btn bx-btn-small" style="float:none;display:inline-block;">Save location source</button>'
    . '</form>';
if ($sGeoStatus !== '') {
    $sHtml .= '<p class="bx-def-font-small" style="margin-top:8px;' . ($bGeoLocalUsable ? '' : 'color:#9b1c1c;') . '">' . bx_ts_esc($sGeoStatus) . '</p>';
}
$sHtml .= '</div>';

$sHtml .= '<h3 style="margin:18px 0 8px 0;">Visitor locations</h3>';

$sHtml .= '<h4 style="margin:10px 0 6px 0;">Top countries</h4>';
if (empty($aCountries)) {
    $sHtml .= '<p class="bx-def-font-small bx-def-font-grayed">No country data for this period yet.</p>';
} else {
    $sHtml .= '<div style="overflow-x:auto;margin-bottom:14px;"><table class="bx-def-font" style="width:100%;border-collapse:collapse;font-size:12px;">'
        . '<thead><tr><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Country</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Visitors</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Page views</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Share</th></tr></thead><tbody>';
    foreach ($aCountries as $aCountry) {
        $sCountry = (string)$aCountry['country_name'] !== '' ? (string)$aCountry['country_name'] : (string)$aCountry['country_code'];
        $iCountryPv = (int)$aCountry['pageviews'];
        $sShare = $iPageviews > 0 ? round($iCountryPv / $iPageviews * 100, 1) . '%' : '0%';
        $sHtml .= '<tr><td style="padding:6px;border-bottom:1px solid #eee;">' . bx_ts_esc($sCountry) . ' <span class="bx-def-font-grayed">(' . bx_ts_esc($aCountry['country_code']) . ')</span></td>'
            . '<td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . number_format((int)$aCountry['visitors']) . '</td>'
            . '<td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . number_format($iCountryPv) . '</td>'
            . '<td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . bx_ts_esc($sShare) . '</td></tr>';
    }
    $sHtml .= '</tbody></table></div>';
}

$sHtml .= '<div style="display:flex;flex-wrap:wrap;gap:16px;">';
$sHtml .= '<div style="flex:1 1 320px;"><h4 style="margin:6px 0;">United States (states)</h4>';
if (empty($aUsStates)) {
    $sHtml .= '<p class="bx-def-font-small bx-def-font-grayed">No US state data for this period yet.</p>';
} else {
    $sHtml .= '<div style="overflow-x:auto;"><table class="bx-def-font" style="width:100%;border-collapse:collapse;font-size:12px;"><thead><tr><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">State</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Visitors</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Page views</th></tr></thead><tbody>';
    foreach ($aUsStates as $aState) {
        $sStateName = (string)$aState['region_name'] !== '' ? (string)$aState['region_name'] : (string)$aState['region_code'];
        $sHtml .= '<tr><td style="padding:6px;border-bottom:1px solid #eee;">' . bx_ts_esc($sStateName) . '</td><td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . number_format((int)$aState['visitors']) . '</td><td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . number_format((int)$aState['pageviews']) . '</td></tr>';
    }
    $sHtml .= '</tbody></table></div>';
}
$sHtml .= '</div>';

$sHtml .= '<div style="flex:1 1 320px;"><h4 style="margin:6px 0;">Canada (provinces and territories)</h4>';
if (empty($aCaProvinces)) {
    $sHtml .= '<p class="bx-def-font-small bx-def-font-grayed">No Canadian province data for this period yet.</p>';
} else {
    $sHtml .= '<div style="overflow-x:auto;"><table class="bx-def-font" style="width:100%;border-collapse:collapse;font-size:12px;"><thead><tr><th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Province</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Visitors</th><th style="text-align:right;padding:6px;border-bottom:1px solid #ddd;">Page views</th></tr></thead><tbody>';
    foreach ($aCaProvinces as $aProvince) {
        $sProvinceName = (string)$aProvince['region_name'] !== '' ? (string)$aProvince['region_name'] : (string)$aProvince['region_code'];
        $sHtml .= '<tr><td style="padding:6px;border-bottom:1px solid #eee;">' . bx_ts_esc($sProvinceName) . '</td><td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . number_format((int)$aProvince['visitors']) . '</td><td style="text-align:right;padding:6px;border-bottom:1px solid #eee;">' . number_format((int)$aProvince['pageviews']) . '</td></tr>';
    }
    $sHtml .= '</tbody></table></div>';
}
$sHtml .= '</div></div>';

$sHtml .= '<h3 style="margin:20px 0 8px 0;">Data retention and export</h3>'
    . '<p style="margin-bottom:8px;">Stored visitor-day records: <strong>' . number_format($iStoredRows) . '</strong>. '
    . 'Oldest record: <strong>' . ($sOldestStored !== '' ? bx_ts_esc($sOldestStored) : 'none') . '</strong>. '
    . 'Newest record: <strong>' . ($sNewestStored !== '' ? bx_ts_esc($sNewestStored) : 'none') . '</strong>. '
    . 'The site keeps at least a year of data. Export a copy first if you want to keep older records.</p>'
    . '<p style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">'
    . '<a class="bx-btn bx-btn-small" href="' . bx_ts_esc($sFormUrl . '?action=export') . '">Export CSV</a>'
    . '<form method="post" action="' . bx_ts_esc($sFormUrl) . '" style="display:inline;" onsubmit="return confirm(\'Delete traffic records older than 400 days? Export first if you need them.\');">'
    . '<input type="hidden" name="traffic_action" value="purge" />'
    . '<button type="submit" class="bx-btn bx-btn-small" style="float:none;display:inline-block;">Delete Data Older Than 400 Days</button></form>'
    . '</p>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:10px;">The CSV export has one row per day, location and bot flag. Visitor IP addresses and visitor hashes are not included in the export. The delete button removes visitor-day rows older than 400 days from the database and clears old location cache entries.</p>';

$iNameIndex = 1;
$_page = array(
    'name_index' => $iNameIndex,
    'css_name' => array(),
    'js_name' => array(),
    'header' => 'Traffic Stats',
);
$sHtml = '<div style="margin:5px;padding:5px 8px;height:auto;overflow:visible;box-sizing:border-box;">' . $sHtml . '</div>';
$_page_cont[$iNameIndex]['page_main_code'] = DesignBoxAdmin('Traffic Stats', $sHtml);

PageCodeAdmin();
