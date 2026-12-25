<?php
/**
 * Report content: profile, blog post, wall post or comment.
 * A member selects one report kind from the drop-down list.
 */

define('BX_REPORT_PAGE', 1);

require_once('inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'profiles.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'utils.inc.php');

if (!isLogged()) {
    header('Location: ' . BX_DOL_URL_ROOT . 'member.php');
    exit;
}

$_page['name_index'] = 81;
$_page['css_name'] = array('explanation.css');
$_page['header'] = 'Report content';

$sType = isset($_GET['type']) ? preg_replace('/[^a-z_]/', '', $_GET['type']) : '';
$iId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sSystem = isset($_GET['system']) ? preg_replace('/[^A-Za-z0-9_]/', '', $_GET['system']) : '';
$iObject = isset($_GET['object']) ? (int)$_GET['object'] : 0;
$sUrl = isset($_GET['url']) ? $_GET['url'] : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sPostType = isset($_POST['type']) ? preg_replace('/[^a-z_]/', '', $_POST['type']) : '';
    $iPostId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $sPostKind = isset($_POST['kind']) ? $_POST['kind'] : '';
    $sPostSystem = isset($_POST['system']) ? preg_replace('/[^A-Za-z0-9_]/', '', $_POST['system']) : '';
    $iPostObject = isset($_POST['object']) ? (int)$_POST['object'] : 0;
    $sPostUrl = isset($_POST['url']) ? $_POST['url'] : '';

    if (bx_mod_submit_report(getLoggedId(), $sPostType, $iPostId, $sPostKind, $sPostSystem, $iPostObject, $sPostUrl)) {
        $sContent = MsgBox('Your report was sent to the moderators.')
            . '<div style="margin-top:10px;"><a class="bx-btn" href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'member.php') . '">Back to My Account</a></div>';
        $_page_cont[81]['page_main_code'] = $sContent;
        PageCode();
        exit;
    } else {
        $sError = MsgBox('The report could not be sent. Select a report kind and try again.');
    }
}

$aTarget = bx_mod_resolve_target($sType, $iId, $sSystem, $iObject, $sUrl);
if (empty($aTarget)) {
    $_page_cont[81]['page_main_code'] = MsgBox('The content was not found.');
    PageCode();
    exit;
}

$aTypes = bx_mod_report_types();
$sReportedProfile = '';
if (!empty($aTarget['reported_profile'])) {
    $sReportedProfile = get_member_thumbnail((int)$aTarget['reported_profile'], 'none', true)
        . ' <a href="' . bx_mod_esc(getProfileLink((int)$aTarget['reported_profile'])) . '">'
        . bx_mod_esc(getNickName((int)$aTarget['reported_profile'])) . '</a>';
}

$sHtml = '<div class="bx-def-bc-margin bx-def-padding bx-def-border bx-def-round-corners" style="max-width:720px;background:#fff;">';
if (!empty($sError))
    $sHtml .= $sError . '<div style="height:8px;"></div>';
$sHtml .= '<div style="font-weight:bold;font-size:1.2em;margin-bottom:8px;">Report this content</div>'
    . '<div style="margin-bottom:8px;"><b>Reported profile:</b> ' . $sReportedProfile . '</div>'
    . '<div style="margin-bottom:8px;"><b>Content:</b> ' . bx_mod_esc($aTarget['label']);
if (!empty($aTarget['url']))
    $sHtml .= ' — <a href="' . bx_mod_esc($aTarget['url']) . '" target="_blank" rel="nofollow">Open content</a>';
$sHtml .= '</div>';
if (!empty($aTarget['text']))
    $sHtml .= '<div style="margin-bottom:10px;padding:8px;background:#f5f5f5;border-radius:4px;">'
        . bx_mod_esc($aTarget['text']) . '</div>';

$sHtml .= '<form method="post" action="' . bx_mod_esc(BX_DOL_URL_ROOT . 'report.php') . '">'
    . '<input type="hidden" name="type" value="' . bx_mod_esc($sType) . '" />'
    . '<input type="hidden" name="id" value="' . (int)$iId . '" />'
    . '<input type="hidden" name="system" value="' . bx_mod_esc($sSystem) . '" />'
    . '<input type="hidden" name="object" value="' . (int)$iObject . '" />'
    . '<input type="hidden" name="url" value="' . bx_mod_esc($sUrl) . '" />'
    . '<div style="margin-bottom:10px;"><label for="report_kind"><b>Kind of report:</b></label><br />'
    . '<select id="report_kind" name="kind" required="required" style="min-width:240px;">'
    . '<option value="">-- Select a report kind --</option>';
foreach ($aTypes as $sKey => $sLabel) {
    $sHtml .= '<option value="' . bx_mod_esc($sKey) . '">' . bx_mod_esc($sLabel) . '</option>';
}
$sHtml .= '</select></div>'
    . '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">'
    . '<button type="submit" class="bx-btn">Submit report</button>'
    . '<a class="bx-btn bx-btn-small" href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'member.php') . '">Cancel</a>'
    . '</div></form></div>';

$_page_cont[81]['page_main_code'] = $sHtml;
PageCode();
