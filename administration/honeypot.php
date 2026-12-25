<?php

/**
 * Dolphin 8 - Honeypot trap log viewer
 * Shows probe requests that were sent to decoy paths by the root .htaccess.
 */

require_once( '../inc/header.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'admin_design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'utils.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'path_honeypot.php' );

$logged['admin'] = member_auth( 1, true, true );

function bx_hp_esc($sValue)
{
    return htmlspecialchars((string)$sValue, ENT_QUOTES, 'UTF-8');
}

$aEvents = PathHoneypot::readEvents(250);
$aCanaries = PathHoneypot::readCanaries(100);
$aStats = PathHoneypot::stats();
$bLogWritable = PathHoneypot::logWritable();

$sHtml = '';
if (!$bLogWritable) {
    $sHtml .= '<div style="padding:10px;margin-bottom:12px;border:1px solid #e0b4b4;background:#fde8e8;color:#9b1c1c;border-radius:4px;">'
        . 'The <code>logs/</code> folder is not writable by PHP. New honeypot hits may not be saved.</div>';
}

$sHtml .= '<p style="margin-bottom:12px;">Probe requests to decoy paths such as <code>/.env</code>, <code>/.git/config</code>, <code>/wp-login.php</code> and <code>/phpmyadmin</code> are logged in <code>logs/path-honeypot.log</code> and <code>logs/path-honeypot-canaries.jsonl</code>. Web access to the <code>logs/</code> folder is blocked.</p>';

$sHtml .= '<table class="bx-def-font" style="width:100%;border-collapse:collapse;margin-bottom:16px;">'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;width:38%;">Recorded probe events</th><td style="padding:6px;border-bottom:1px solid #eee;">' . (int)$aStats['events'] . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Canary records</th><td style="padding:6px;border-bottom:1px solid #eee;">' . (int)$aStats['canaries'] . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Last hit</th><td style="padding:6px;border-bottom:1px solid #eee;">';
if (is_array($aStats['last'])) {
    $sHtml .= bx_hp_esc($aStats['last']['time'] ?? '') . ' &mdash; '
        . bx_hp_esc($aStats['last']['ip'] ?? '') . ' &mdash; '
        . bx_hp_esc($aStats['last']['method'] ?? '') . ' <code>' . bx_hp_esc($aStats['last']['path'] ?? '') . '</code>';
} else {
    $sHtml .= 'No hits yet.';
}
$sHtml .= '</td></tr></table>';

$sHtml .= '<h3 style="margin:14px 0 8px 0;">Recent trap events</h3>';
if (empty($aEvents)) {
    $sHtml .= '<p>No honeypot events have been logged yet.</p>';
} else {
    $sHtml .= '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:8px;">Showing the last 250 events.</p>'
        . '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:12px;">'
        . '<thead><tr>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Time</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">IP</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Type</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Request</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Login attempt</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Client</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Headers</th>'
        . '</tr></thead><tbody>';
    foreach ($aEvents as $aEvent) {
        $sKind = (string)($aEvent['kind'] ?? 'hit');
        $aHeaders = is_array($aEvent['headers'] ?? null) ? $aEvent['headers'] : array();
        $sHtml .= '<tr>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;white-space:nowrap;">' . bx_hp_esc($aEvent['time'] ?? '') . '</td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;">' . bx_hp_esc($aEvent['ip'] ?? '') . '</td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;">' . ($sKind === 'login_attempt' ? 'Login attempt' : 'Probe') . '</td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;">' . bx_hp_esc($aEvent['method'] ?? '') . ' <code>' . bx_hp_esc($aEvent['path'] ?? '') . '</code>';
        if (!empty($aEvent['uri']) && $aEvent['uri'] !== ($aEvent['path'] ?? ''))
            $sHtml .= '<br><small>' . bx_hp_esc($aEvent['uri']) . '</small>';
        if (!empty($aEvent['trap']))
            $sHtml .= '<br><small>Trap: ' . bx_hp_esc($aEvent['trap']) . '</small>';
        $sHtml .= '</td><td style="padding:6px;border-bottom:1px solid #eee;">';
        if ($sKind === 'login_attempt') {
            $sHtml .= 'User: <code>' . bx_hp_esc($aEvent['username'] ?? '') . '</code><br>'
                . 'Pass: <code>' . bx_hp_esc($aEvent['password'] ?? '') . '</code>';
        } else {
            $sHtml .= '<span class="bx-def-font-grayed">&mdash;</span>';
        }
        $sHtml .= '</td><td style="padding:6px;border-bottom:1px solid #eee;">' . bx_hp_esc($aEvent['ua'] ?? '');
        if (!empty($aEvent['ref']))
            $sHtml .= '<br><small>Ref: ' . bx_hp_esc($aEvent['ref']) . '</small>';
        $sHtml .= '</td><td style="padding:6px;border-bottom:1px solid #eee;">';
        if (!empty($aHeaders)) {
            $sHtml .= '<details><summary>' . count($aHeaders) . ' header' . (count($aHeaders) === 1 ? '' : 's') . '</summary><pre style="white-space:pre-wrap;word-break:break-word;margin-top:6px;font-size:11px;">';
            foreach ($aHeaders as $sHeaderName => $sHeaderValue)
                $sHtml .= bx_hp_esc($sHeaderName . ': ' . $sHeaderValue) . "\n";
            $sHtml .= '</pre></details>';
        } else {
            $sHtml .= '<span class="bx-def-font-grayed">&mdash;</span>';
        }
        $sHtml .= '</td></tr>';
    }
    $sHtml .= '</tbody></table></div>';
}

$sHtml .= '<h3 style="margin:18px 0 8px 0;">Canary values</h3>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:8px;">Fake values given to attackers in decoy <code>.env</code> files. Watch for these values if an attacker reuses them.</p>';
if (empty($aCanaries)) {
    $sHtml .= '<p>No canary records yet.</p>';
} else {
    $sHtml .= '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:12px;">'
        . '<thead><tr>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Time</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">IP</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Fake user</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Fake password</th>'
        . '<th style="text-align:left;padding:6px;border-bottom:1px solid #ddd;">Fake key</th>'
        . '</tr></thead><tbody>';
    foreach ($aCanaries as $aCanary) {
        $sHtml .= '<tr>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;white-space:nowrap;">' . bx_hp_esc($aCanary['time'] ?? '') . '</td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;">' . bx_hp_esc($aCanary['ip'] ?? '') . '</td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;"><code>' . bx_hp_esc($aCanary['user'] ?? '') . '</code></td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;"><code>' . bx_hp_esc($aCanary['pass'] ?? '') . '</code></td>'
            . '<td style="padding:6px;border-bottom:1px solid #eee;"><code>' . bx_hp_esc($aCanary['key'] ?? '') . '</code></td>'
            . '</tr>';
    }
    $sHtml .= '</tbody></table></div>';
}

$iNameIndex = 1;
$_page = array(
    'name_index' => $iNameIndex,
    'css_name' => array(),
    'js_name' => array(),
    'header' => 'Honeypot Traps',
);
$_page_cont[$iNameIndex]['page_main_code'] = DesignBoxAdmin('Honeypot Traps', $sHtml);

PageCodeAdmin();
