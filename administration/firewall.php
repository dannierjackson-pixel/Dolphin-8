<?php

/**
 * Dolphin 8 - Firewall dashboard page
 * Controls the Dolphin 8 Firewall (GPL derivative of NinjaFirewall).
 * Actions: initialize, administrator IP whitelist, .htaccess / .user.ini
 * loader, test, credential sync, file permissions, settings export/import.
 */

require_once( '../inc/header.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'admin_design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'utils.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'firewall.inc.php' );

$logged['admin'] = member_auth( 1, true, true );

function bx_fw_esc($sValue)
{
    return htmlspecialchars((string)$sValue, ENT_QUOTES, 'UTF-8');
}

$aAdminProfile = getProfileInfo(getLoggedId());
$aFwAdmin = array(
    'username' => isset($aAdminProfile['NickName']) ? (string)$aAdminProfile['NickName'] : '',
    'email' => isset($aAdminProfile['Email']) ? (string)$aAdminProfile['Email'] : '',
    'password_hash' => isset($aAdminProfile['Password']) ? (string)$aAdminProfile['Password'] : '',
    'salt' => isset($aAdminProfile['Salt']) ? (string)$aAdminProfile['Salt'] : '',
);

$sMessage = '';
$bError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fw_action'])) {
    $sAction = (string)$_POST['fw_action'];

    if ($sAction === 'export_settings') {
        if (!firewall_installed()) {
            $sMessage = 'Initialize the firewall before exporting settings.';
            $bError = true;
        } else {
            $sJson = json_encode(firewall_export_settings_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if ($sJson === false) {
                $sMessage = 'Could not create the settings export.';
                $bError = true;
            } else {
                header('Content-Type: application/json; charset=utf-8');
                header('Content-Disposition: attachment; filename="dolphin8-firewall-settings-' . date('Ymd-His') . '.json"');
                header('Cache-Control: no-store');
                header('X-Content-Type-Options: nosniff');
                echo $sJson;
                exit;
            }
        }
    } elseif ($sAction === 'import_settings') {
        if (!firewall_installed()) {
            $sMessage = 'Initialize the firewall before importing settings.';
            $bError = true;
        } else {
            $aFile = $_FILES['settings_file'] ?? null;
            if (!is_array($aFile) || ($aFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($aFile['tmp_name']) || !is_uploaded_file((string)$aFile['tmp_name'])) {
                $sMessage = 'Choose a firewall settings JSON file to import.';
                $bError = true;
            } elseif ((int)($aFile['size'] ?? 0) > 2097152) {
                $sMessage = 'Settings file is too large (maximum 2 MB).';
                $bError = true;
            } else {
                $sJson = (string)@file_get_contents((string)$aFile['tmp_name']);
                $mData = firewall_validate_import_data($sJson);
                if (is_string($mData)) {
                    $sMessage = $mData;
                    $bError = true;
                } else {
                    $sRes = firewall_import_settings($mData, $aFwAdmin);
                    if ($sRes !== '') {
                        $sMessage = 'Import failed: ' . $sRes;
                        $bError = true;
                    } else {
                        $aLoader = firewall_loader_status();
                        if ($aLoader['htaccess'] || $aLoader['userini']) {
                            $sGuard = firewall_write_loader_guard();
                            if ($sGuard !== '') {
                                $sMessage = 'Settings imported, but the loader guard could not be regenerated: ' . $sGuard;
                                $bError = true;
                            }
                        }
                        if ($sMessage === '') {
                            $aPing = firewall_ping();
                            if ($aPing['active']) {
                                $sMessage = 'Firewall settings imported. The loader guard was regenerated and the firewall is active.';
                            } else {
                                $sMessage = 'Settings imported, but the test did not see the firewall active (HTTP ' . (int)$aPing['http_code'] . '). Run Test Firewall.';
                                $bError = true;
                            }
                        }
                    }
                }
            }
        }
    } elseif ($sAction === 'initialize') {
        if (firewall_installed() && empty($_POST['force_reinit'])) {
            $sMessage = 'The firewall is already initialized.';
            $bError = true;
        } else {
            $sRes = firewall_initialize_from_cms($aFwAdmin);
            if ($sRes !== '') {
                $sMessage = 'Firewall setup failed: ' . $sRes;
                $bError = true;
            } else {
                $sMessage = 'Firewall initialized. The firewall console uses your Admin nickname and password. Your current IP was added to the administrator whitelist.';
            }
        }
    } elseif ($sAction === 'whitelist_save') {
        $sList = isset($_POST['admin_whitelist']) ? (string)$_POST['admin_whitelist'] : '';
        $aRaw = preg_split('/\r\n|\r|\n/', $sList);
        $sCurrentIp = firewall_current_ip();
        if (!empty($_POST['add_current_ip']) && $sCurrentIp !== '')
            $aRaw[] = $sCurrentIp;
        $aValid = array();
        $aInvalid = array();
        foreach ((array)$aRaw as $sEntry) {
            $sEntry = trim((string)$sEntry);
            if ($sEntry === '')
                continue;
            if (!firewall_ip_valid($sEntry)) {
                $aInvalid[] = $sEntry;
                continue;
            }
            if (!in_array($sEntry, $aValid, true))
                $aValid[] = $sEntry;
        }
        if (!empty($aInvalid)) {
            $sMessage = 'Invalid IP address or CIDR range: ' . implode(', ', $aInvalid);
            $bError = true;
        } elseif (empty($aValid)) {
            $sMessage = 'Keep at least one administrator IP address in the whitelist.';
            $bError = true;
        } elseif ($sCurrentIp !== '' && !firewall_ip_in_list($sCurrentIp, $aValid) && empty($_POST['confirm_remove_current'])) {
            $sMessage = 'Your current IP (' . $sCurrentIp . ') is not in the new whitelist. Tick the confirmation box to save without it.';
            $bError = true;
        } else {
            $sRes = firewall_save_admin_whitelist($aValid);
            if ($sRes === '') {
                $sMessage = 'Administrator IP whitelist saved.';
            } else {
                $sMessage = $sRes;
                $bError = true;
            }
        }
    } elseif ($sAction === 'whitelist_current') {
        $sRes = firewall_add_admin_ip(firewall_current_ip());
        if ($sRes === '')
            $sMessage = 'Current IP ' . firewall_current_ip() . ' is now whitelisted.';
        else {
            $sMessage = $sRes;
            $bError = true;
        }
    } elseif ($sAction === 'sync_credentials') {
        if (!firewall_installed()) {
            $sMessage = 'Initialize the firewall first.';
            $bError = true;
        } else {
            firewall_sync_admin_credentials($aFwAdmin);
            $sMessage = 'Firewall console login synchronized with the Admin profile.';
        }
    } elseif (in_array($sAction, array('install_htaccess', 'install_userini'), true)) {
        if (!firewall_installed()) {
            $sMessage = 'Initialize the firewall before installing a loader.';
            $bError = true;
        } else {
            $sCurrentIp = firewall_current_ip();
            if ($sCurrentIp !== '' && !firewall_ip_in_list($sCurrentIp, firewall_admin_whitelist())) {
                $sWRes = firewall_add_admin_ip($sCurrentIp);
                if ($sWRes !== '') {
                    $sMessage = 'Could not whitelist your IP before enabling the loader: ' . $sWRes;
                    $bError = true;
                }
            }
            if ($sMessage === '') {
                $sRes = $sAction === 'install_htaccess' ? firewall_install_htaccess() : firewall_install_userini();
                if ($sRes !== '') {
                    $sMessage = $sRes;
                    $bError = true;
                } else {
                    $aPing = firewall_ping();
                    if ($aPing['active'])
                        $sMessage = 'Loader installed and the firewall is active.';
                    else {
                        $sMessage = 'Loader installed, but the test did not see the firewall active (HTTP ' . (int)$aPing['http_code'] . '). ' . (!empty($aPing['error']) ? $aPing['error'] : 'Use the other loader option or check the server configuration.');
                        $bError = true;
                    }
                }
            }
        }
    } elseif (in_array($sAction, array('remove_htaccess', 'remove_userini'), true)) {
        $sRes = $sAction === 'remove_htaccess' ? firewall_remove_htaccess() : firewall_remove_userini();
        if ($sRes === '')
            $sMessage = 'Loader removed.';
        else {
            $sMessage = $sRes;
            $bError = true;
        }
    } elseif ($sAction === 'harden_permissions') {
        $sRes = firewall_harden_permissions();
        if ($sRes === '')
            $sMessage = 'Firewall config, bypass key and log files are restricted to the site account (0600).';
        else {
            $sMessage = $sRes;
            $bError = true;
        }
    } elseif ($sAction === 'test') {
        $aPing = firewall_ping();
        if ($aPing['active'])
            $sMessage = 'Firewall test passed: the firewall is active on this site.';
        else {
            $sMessage = 'Firewall test failed: not active. HTTP ' . (int)$aPing['http_code'] . (!empty($aPing['error']) ? ' - ' . $aPing['error'] : '') . '.';
            $bError = true;
        }
    }
}

$sMsgHtml = '';
if ($sMessage !== '')
    $sMsgHtml = MsgBox(bx_fw_esc($sMessage), $bError ? 1 : 3);

$bInstalled = firewall_installed();
$aOptions = $bInstalled ? firewall_load_options() : null;
$aWhitelist = firewall_admin_whitelist();
$sCurrentIp = firewall_current_ip();
$bWhitelisted = $sCurrentIp !== '' && firewall_ip_in_list($sCurrentIp, $aWhitelist);
$aLoader = firewall_loader_status();
$sSapiWarning = firewall_loader_sapi_warning();
$aHealth = firewall_health_checks();
$bBypassValid = firewall_admin_bypass_cookie_valid();
$sFormUrl = BX_DOL_URL_ADMIN . 'firewall.php';
$sRootUrl = rtrim(BX_DOL_URL_ROOT, '/') . '/';

$sHtml = '';
if ($sSapiWarning !== '')
    $sHtml .= '<div style="padding:10px;margin-bottom:12px;border:1px solid #e6c07a;background:#fff4e5;color:#8a4b00;border-radius:4px;">' . bx_fw_esc($sSapiWarning) . '</div>';

$sHtml .= '<table style="width:100%;border-collapse:collapse;margin-bottom:14px;">'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;width:38%;">Firewall configuration</th><td style="padding:6px;border-bottom:1px solid #eee;">' . ($bInstalled ? 'Installed and initialized' : 'Not initialized') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Firewall edition</th><td style="padding:6px;border-bottom:1px solid #eee;">Dolphin 8 Firewall (Full GPL Edition), based on NinjaFirewall</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">License</th><td style="padding:6px;border-bottom:1px solid #eee;">GNU GPL v3 or later. <code>firewall/license.txt</code> and <code>firewall/NOTICE.txt</code> are kept in the firewall folder.</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Firewall protection enabled</th><td style="padding:6px;border-bottom:1px solid #eee;">' . ($bInstalled && !empty($aOptions['enabled']) ? 'Yes' : 'No') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Current visitor IP</th><td style="padding:6px;border-bottom:1px solid #eee;"><code>' . bx_fw_esc($sCurrentIp) . '</code> &mdash; ' . ($bWhitelisted ? 'whitelisted' : 'not whitelisted') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Admin session bypass</th><td style="padding:6px;border-bottom:1px solid #eee;">' . ($bBypassValid ? 'Valid for this browser session' : 'Not set (it is created when you open any Dashboard page)') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Loader files</th><td style="padding:6px;border-bottom:1px solid #eee;">.htaccess: ' . ($aLoader['htaccess'] ? 'installed' : 'not installed') . ' &middot; .user.ini: ' . ($aLoader['userini'] ? 'installed' : 'not installed') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">Runtime loader guard</th><td style="padding:6px;border-bottom:1px solid #eee;"><code>.dolphin8-firewall-loader.php</code> in the host document root: ' . ($aLoader['guard'] ? 'present' : 'missing (generated when a loader is installed)') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">.user.ini loader target</th><td style="padding:6px;border-bottom:1px solid #eee;"><code>dolphin8-loader.php</code> (shipped in the Dolphin 8 root and in <code>firewall/</code> as an include-path fallback): ' . ($aLoader['userini_target'] ? 'present' : 'missing') . '</td></tr>'
    . '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;">PHP server type</th><td style="padding:6px;border-bottom:1px solid #eee;"><code>' . bx_fw_esc($aLoader['sapi']) . '</code> &mdash; recommended loader: <strong>' . ($aLoader['recommended'] === 'htaccess' ? '.htaccess' : '.user.ini') . '</strong></td></tr>'
    . '</table>';

if ($bInstalled) {
    $sHtml .= '<div style="margin-bottom:8px;overflow:hidden;">'
        . '<a class="bx-btn" href="' . bx_fw_esc($sRootUrl . 'firewall/') . '" target="_blank" rel="noopener">Open Firewall Console</a>'
        . '</div>'
        . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="margin-bottom:12px;overflow:hidden;">'
        . '<input type="hidden" name="fw_action" value="test" />'
        . '<button type="submit" class="bx-btn bx-btn-small">Test Firewall</button></form>'
        . '<p class="bx-def-font-small bx-def-font-grayed" style="margin:8px 0 14px 0;">The firewall console uses the same nickname and password as this Admin profile. Use Sync Firewall Login after a password change.</p>';
}

if (!$bInstalled) {
    $sHtml .= '<h3 style="margin:14px 0 8px 0;">1. Initialize firewall</h3>'
        . '<p style="margin-bottom:10px;">This creates the local firewall configuration, unlocks all features, connects the firewall console to the Admin profile, and whitelists your current IP address.</p>'
        . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="overflow:hidden;">'
        . '<input type="hidden" name="fw_action" value="initialize" />'
        . '<button type="submit" class="bx-btn">Initialize Firewall</button></form>';
} else {
    $sHtml .= '<h3 style="margin:14px 0 8px 0;">Firewall login sync</h3>'
        . '<p style="margin-bottom:10px;">Copy the current Admin nickname and password hash to the firewall console login.</p>'
        . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="overflow:hidden;">'
        . '<input type="hidden" name="fw_action" value="sync_credentials" />'
        . '<button type="submit" class="bx-btn bx-btn-small">Sync Firewall Login</button></form>';
}

$sHtml .= '<h3 style="margin:18px 0 8px 0;">Host health</h3>'
    . '<table style="width:100%;border-collapse:collapse;margin-bottom:12px;">';
foreach ($aHealth as $aItem) {
    $bOk = !empty($aItem['ok']);
    $sHtml .= '<tr><th style="text-align:left;padding:6px;border-bottom:1px solid #eee;width:38%;">' . bx_fw_esc($aItem['label']) . '</th>'
        . '<td style="padding:6px;border-bottom:1px solid #eee;"><strong style="color:' . ($bOk ? '#137333' : '#9b1c1c') . ';">' . ($bOk ? 'OK' : 'Check') . '</strong> &mdash; ' . bx_fw_esc($aItem['detail']) . '</td></tr>';
}
$sHtml .= '</table>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="margin-bottom:14px;overflow:hidden;">'
    . '<input type="hidden" name="fw_action" value="harden_permissions" />'
    . '<button type="submit" class="bx-btn bx-btn-small">Restrict File Permissions</button></form>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin:8px 0 14px 0;">File permission check applies to Unix hosts. On Windows, permissions are controlled by the server account ACLs.</p>';

$sHtml .= '<h3 style="margin:18px 0 8px 0;">Administrator IP whitelist</h3>'
    . '<p style="margin-bottom:10px;">Whitelisted IP addresses bypass every firewall check. This keeps the Dashboard reachable. The Admin login page itself is allowed through the firewall so you can sign in again if your IP changes.</p>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="overflow:hidden;">'
    . '<input type="hidden" name="fw_action" value="whitelist_save" />'
    . '<label for="admin_whitelist">Whitelisted IPs or CIDR ranges (one per line, IPv4 or IPv6)</label><br>'
    . '<textarea id="admin_whitelist" name="admin_whitelist" rows="5" style="width:100%;max-width:520px;margin:6px 0;" spellcheck="false" placeholder="127.0.0.1&#10;::1">' . bx_fw_esc(implode("\n", $aWhitelist)) . '</textarea><br>'
    . '<label style="display:block;margin-bottom:10px;"><input type="checkbox" name="confirm_remove_current" value="1" /> Confirm saving a whitelist that does not include my current IP (<code>' . bx_fw_esc($sCurrentIp) . '</code>). This can lock me out of the firewall-protected admin pages.</label>'
    . '<button type="submit" class="bx-btn" style="display:block;float:none;margin-bottom:8px;">Save Whitelist</button>'
    . '<button type="submit" name="add_current_ip" value="1" class="bx-btn bx-btn-small" style="float:none;display:inline-block;">Save and Add My Current IP (' . bx_fw_esc($sCurrentIp) . ')</button>'
    . '</form>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="margin:10px 0 14px 0;overflow:hidden;">'
    . '<input type="hidden" name="fw_action" value="whitelist_current" />'
    . '<button type="submit" class="bx-btn bx-btn-small">Whitelist My Current IP Now</button></form>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin-top:8px;">An empty whitelist is rejected. If you remove your current IP, tick the confirmation box first.</p>';

$sHtml .= '<h3 style="margin:18px 0 8px 0;">Host loader configuration</h3>'
    . '<p style="margin-bottom:8px;">The firewall starts before PHP scripts through <code>auto_prepend_file</code>. Choose the loader that matches your host:</p>'
    . '<ul style="margin:0 0 10px 18px;line-height:1.8;">'
    . '<li><strong>.htaccess</strong> &mdash; use on Apache with PHP as a module (XAMPP and many shared hosts).</li>'
    . '<li><strong>.user.ini</strong> &mdash; use on PHP-FPM, CGI or FastCGI hosts (cPanel, LiteSpeed and most live hosts). Do not use .htaccess php_value on PHP-FPM; it can cause HTTP 500.</li>'
    . '</ul>'
    . '<p style="margin-bottom:10px;">Recommended for this server (<code>' . bx_fw_esc($aLoader['sapi']) . '</code>): <strong>' . ($aLoader['recommended'] === 'htaccess' ? '.htaccess' : '.user.ini') . '</strong>. Installing a loader automatically whitelists your current IP first. Always run <strong>Test Firewall</strong> after installing or removing a loader.</p>'
    . '<p style="margin-bottom:10px;">The host-specific engine path is written only to the runtime guard file <code>.dolphin8-firewall-loader.php</code> in the host document root. The loader block contains only relative names, so no machine path is shipped. If the guard or engine file is missing, the site keeps loading without the firewall.</p>'
    . '<table style="width:100%;border-collapse:collapse;margin-bottom:12px;"><tr>'
    . '<td style="vertical-align:top;padding:8px;border:1px solid #eee;width:50%;">'
    . '<strong>.htaccess loader</strong><br>Status: <strong>' . ($aLoader['htaccess'] ? 'Installed' : 'Not installed') . '</strong><br><br>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="display:block;margin-bottom:8px;overflow:hidden;"><input type="hidden" name="fw_action" value="install_htaccess" /><button type="submit" class="bx-btn bx-btn-small"' . ($bInstalled ? '' : ' disabled') . '>Install .htaccess Loader</button></form>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="display:block;margin-bottom:0;overflow:hidden;"><input type="hidden" name="fw_action" value="remove_htaccess" /><button type="submit" class="bx-btn bx-btn-small">Remove .htaccess Loader</button></form>'
    . '</td><td style="vertical-align:top;padding:8px;border:1px solid #eee;">'
    . '<strong>.user.ini loader</strong><br>Status: <strong>' . ($aLoader['userini'] ? 'Installed' : 'Not installed') . '</strong><br><br>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="display:block;margin-bottom:8px;overflow:hidden;"><input type="hidden" name="fw_action" value="install_userini" /><button type="submit" class="bx-btn bx-btn-small"' . ($bInstalled ? '' : ' disabled') . '>Install .user.ini Loader</button></form>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="display:block;margin-bottom:0;overflow:hidden;"><input type="hidden" name="fw_action" value="remove_userini" /><button type="submit" class="bx-btn bx-btn-small">Remove .user.ini Loader</button></form>'
    . '</td></tr></table>'
    . '<h4 style="margin:12px 0 6px 0;">Loader code that will be added</h4>'
    . '<pre style="background:#f6f6f6;padding:10px;border-radius:4px;overflow:auto;font-size:11px;">' . bx_fw_esc(firewall_htaccess_block()) . "\n\n" . bx_fw_esc(firewall_userini_block()) . '</pre>';

$sHtml .= '<h3 style="margin:18px 0 8px 0;">Settings backup and restore</h3>'
    . '<p style="margin-bottom:8px;">Export firewall options, rules and the administrator whitelist as JSON. Keep the export file private: it can contain secret keys such as the Centralized Logging secret. On import, the Admin login replaces the exported console password hash, and your current IP is added to the whitelist.</p>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" style="margin-bottom:10px;overflow:hidden;">'
    . '<input type="hidden" name="fw_action" value="export_settings" />'
    . '<button type="submit" class="bx-btn bx-btn-small">Download Settings JSON</button></form>'
    . '<form method="post" action="' . bx_fw_esc($sFormUrl) . '" enctype="multipart/form-data" style="margin-bottom:10px;overflow:hidden;">'
    . '<input type="hidden" name="fw_action" value="import_settings" />'
    . '<label for="settings_file">Import settings JSON (replaces options, rules and whitelist)</label><br>'
    . '<input type="file" id="settings_file" name="settings_file" accept=".json,application/json" required style="margin:6px 0;" /><br>'
    . '<button type="submit" class="bx-btn bx-btn-small">Import Settings</button></form>'
    . '<p class="bx-def-font-small bx-def-font-grayed" style="margin-bottom:14px;">Import validates the file first. If a write fails, the previous files are restored. The runtime loader guard is regenerated and the loader is tested after import.</p>';

$sHtml .= '<h3 style="margin:18px 0 8px 0;">If the firewall blocks the Dashboard</h3>'
    . '<ol style="margin:0 0 0 18px;line-height:1.8;">'
    . '<li>The Admin login page <code>/administration/index.php</code> is always allowed through the firewall. Sign in there to get a new signed admin bypass cookie.</li>'
    . '<li>Use the <strong>Whitelist My Current IP Now</strong> button above from the Dashboard.</li>'
    . '<li>If you cannot open the Dashboard at all, edit <code>firewall/conf/admin-whitelist.php</code> in a file manager or on the server and add your IP address. The engine checks this file before every other firewall rule.</li>'
    . '<li>Last resort: remove the <code># BEGIN Dolphin 8 Firewall ... # END Dolphin 8 Firewall</code> block from <code>.htaccess</code> or <code>.user.ini</code> to stop the auto_prepend loader, then fix the whitelist.</li>'
    . '</ol>';

$iNameIndex = 1;
$_page = array(
    'name_index' => $iNameIndex,
    'css_name' => array(),
    'js_name' => array(),
    'header' => 'Firewall',
);
$_page_cont[$iNameIndex]['page_main_code'] = $sMsgHtml . DesignBoxAdmin('Firewall', $sHtml);

PageCodeAdmin();
