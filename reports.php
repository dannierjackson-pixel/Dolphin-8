<?php
/**
 * Moderator and Admin report pages.
 * Each report kind has its own page: reports.php?kind=<kind>.
 */

define('BX_REPORTS_PAGE', 1);

require_once('inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'profiles.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'utils.inc.php');

if (!isLogged() || !bx_mod_is_staff() || !bx_mod_can(getLoggedId(), 'moderator access')) {
    $_page['name_index'] = 81;
    $_page['header'] = 'Reports';
    $_page_cont[81]['page_main_code'] = MsgBox('Only moderators and the admin can view reports.');
    PageCode();
    exit;
}

$aTypes = bx_mod_report_types();
$sKind = isset($_GET['kind']) ? $_GET['kind'] : '';
if (!isset($aTypes[$sKind]))
    $sKind = '';

$sMsg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mod_action'])) {
    $iTarget = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    if ($_POST['mod_action'] == 'suspend' && $iTarget > 0) {
        $iDays = !empty($_POST['custom_days']) ? (int)$_POST['custom_days'] : (int)(isset($_POST['days']) ? $_POST['days'] : 0);
        $sReason = isset($_POST['reason']) ? $_POST['reason'] : '';
        $aRes = bx_mod_suspend($iTarget, $iDays, $sReason, getLoggedId(), !empty($_POST['send_email']));
        if (!empty($aRes['ok']))
            $sMsg = MsgBox('Profile suspended until ' . $aRes['until'] . ($aRes['email'] ? '. Email sent.' : '. Email was not sent.'));
        else
            $sMsg = MsgBox('The suspension could not be applied.');
    } elseif ($_POST['mod_action'] == 'unsuspend' && $iTarget > 0) {
        if (bx_mod_unsuspend($iTarget))
            $sMsg = MsgBox('Suspension lifted.');
    }
}

$_page['name_index'] = 81;
$_page['css_name'] = array('explanation.css');
$_page['header'] = 'Reports' . ($sKind !== '' ? ': ' . $aTypes[$sKind] : '');

$sHtml = '';
if ($sMsg !== '')
    $sHtml .= $sMsg;

$sHtml .= '<div class="bx-def-bc-margin bx-def-padding bx-def-border bx-def-round-corners" style="background:#fff;">'
    . '<div style="margin-bottom:10px;display:flex;flex-wrap:wrap;gap:6px;align-items:center;"><b>Report pages:</b> '
    . '<a class="bx-btn bx-btn-small' . ($sKind === '' ? ' bx-btn-primary' : '') . '" href="reports.php">All reports</a>';
foreach ($aTypes as $sKey => $sLabel) {
    $sHtml .= '<a class="bx-btn bx-btn-small' . ($sKind === $sKey ? ' bx-btn-primary' : '') . '" href="reports.php?kind='
        . rawurlencode($sKey) . '">' . bx_mod_esc($sLabel) . '</a>';
}
$sHtml .= '</div>';

$aReports = bx_mod_get_reports($sKind);
if (empty($aReports)) {
    $sHtml .= MsgBox('There are no reports of this kind.');
} else {
    foreach ($aReports as $aReport) {
        $iReported = (int)$aReport['ReportedProfileID'];
        $iReporter = (int)$aReport['ReporterID'];
        $aReported = getProfileInfo($iReported);
        $aReporter = getProfileInfo($iReporter);

        $sHtml .= '<div class="bx-mod-report-card" style="margin-bottom:14px;padding:10px;border:1px solid #ddd;border-radius:6px;background:#fafafa;">';
        $sHtml .= '<div style="font-weight:bold;margin-bottom:6px;">' . bx_mod_esc(bx_mod_report_type_label($aReport['ReportType']))
            . ' <span class="bx-def-font-grayed bx-def-font-small">(' . bx_mod_esc($aReport['DateAdded']) . ')</span></div>';

        $sHtml .= '<div style="margin-bottom:6px;"><b>Reported profile:</b> ';
        if (!empty($aReported)) {
            $sHtml .= get_member_thumbnail($iReported, 'none', true)
                . ' <a href="' . bx_mod_esc(getProfileLink($iReported)) . '">' . bx_mod_esc($aReported['NickName']) . '</a>';
        } else {
            $sHtml .= 'Profile #' . $iReported;
        }
        $sHtml .= '</div>';

        $sHtml .= '<div style="margin-bottom:6px;"><b>Reported content:</b> ';
        $sContentUrl = bx_mod_is_safe_url($aReport['ObjectURL']);
        if ($sContentUrl !== '')
            $sHtml .= '<a href="' . bx_mod_esc($sContentUrl) . '" target="_blank" rel="nofollow">View ' . bx_mod_esc($aReport['ObjectType']) . '</a>';
        else
            $sHtml .= bx_mod_esc($aReport['ObjectType']) . ' #' . (int)$aReport['ObjectID'];
        if (!empty($aReport['ObjectText']))
            $sHtml .= '<div style="margin-top:4px;padding:6px;background:#fff;border:1px solid #eee;border-radius:4px;">'
                . bx_mod_esc($aReport['ObjectText']) . '</div>';
        $sHtml .= '</div>';

        $sIp = '';
        if (!empty($aReported)) {
            if (!empty($aReported['SignupIP']))
                $sIp .= 'Signup IP: ' . $aReported['SignupIP'];
            if (!empty($aReported['LastLoginIP']))
                $sIp .= ($sIp !== '' ? ' | ' : '') . 'Last login IP: ' . $aReported['LastLoginIP'];
        }
        if ($sIp === '' && !empty($aReport['IPAddress']))
            $sIp = 'IP at report time: ' . $aReport['IPAddress'];
        $sHtml .= '<div style="margin-bottom:6px;"><b>IP address:</b> ' . bx_mod_esc($sIp !== '' ? $sIp : 'Not recorded') . '</div>';

        $sHtml .= '<div style="margin-bottom:8px;"><b>Reported by:</b> ';
        if (!empty($aReporter)) {
            $sHtml .= get_member_thumbnail($iReporter, 'none', true)
                . ' <a href="' . bx_mod_esc(getProfileLink($iReporter)) . '">' . bx_mod_esc($aReporter['NickName']) . '</a>';
        } else {
            $sHtml .= 'Profile #' . $iReporter;
        }
        $sHtml .= '</div>';

        if (!bx_mod_is_staff($iReported)) {
            $aActive = bx_mod_get_active_suspension($iReported);
            if (!empty($aActive)) {
                $sHtml .= '<div style="margin-bottom:6px;"><b>Suspended</b> until ' . bx_mod_esc($aActive['DateExpires']);
                if (!empty($aActive['Reason']))
                    $sHtml .= ' — ' . bx_mod_esc($aActive['Reason']);
                $sHtml .= '</div>';
                if (bx_mod_can_suspend()) {
                    $sHtml .= '<form method="post" action="reports.php?kind=' . rawurlencode($sKind) . '" style="display:inline;">'
                        . '<input type="hidden" name="mod_action" value="unsuspend" />'
                        . '<input type="hidden" name="target_id" value="' . $iReported . '" />'
                        . '<button type="submit" class="bx-btn bx-btn-small">Lift suspension</button></form>';
                }
            } elseif (bx_mod_can_suspend()) {
                $sHtml .= '<form method="post" action="reports.php?kind=' . rawurlencode($sKind) . '">'
                    . '<input type="hidden" name="mod_action" value="suspend" />'
                    . '<input type="hidden" name="target_id" value="' . $iReported . '" />'
                    . '<label><b>Suspension days:</b> <select name="days">';
                foreach (array(1, 3, 7, 14, 30, 60, 90, 180, 365) as $iDay) {
                    $sHtml .= '<option value="' . $iDay . '">' . $iDay . ' day' . ($iDay == 1 ? '' : 's') . '</option>';
                }
                $sHtml .= '</select></label> '
                    . '<label>or <input type="number" name="custom_days" min="1" max="3650" placeholder="other days" style="width:95px;" /></label> '
                    . '<input type="text" name="reason" placeholder="Reason (optional)" style="width:240px;max-width:100%;" /> '
                    . '<label><input type="checkbox" name="send_email" value="1" checked="checked" /> Send email</label>'
                    . '<div style="margin-top:8px;"><button type="submit" class="bx-btn bx-btn-small">Suspend and email</button></div>'
                    . '</form>';
            }
        }

        $aProfileNotes = bx_mod_get_notes($iReported);
        $sHtml .= '<div style="margin-top:6px;padding-top:6px;border-top:1px dashed #ddd;"><b>Profile notes (' . count($aProfileNotes) . '):</b>';
        if (empty($aProfileNotes)) {
            $sHtml .= ' <span class="bx-def-font-grayed">No notes yet.</span>';
        } else {
            $sHtml .= '<div style="margin-top:4px;">';
            foreach (array_slice($aProfileNotes, 0, 3) as $aNote) {
                $iNoteAuthor = (int)$aNote['AuthorID'];
                $sHtml .= '<div style="margin-bottom:4px;">'
                    . get_member_thumbnail($iNoteAuthor, 'none', true)
                    . ' <a href="' . bx_mod_esc(getProfileLink($iNoteAuthor)) . '">' . bx_mod_esc(getNickName($iNoteAuthor)) . '</a>'
                    . ' <span class="bx-def-font-grayed bx-def-font-small">' . bx_mod_esc($aNote['DateAdded']) . '</span>'
                    . '<div>' . nl2br(bx_mod_esc($aNote['Note'])) . '</div></div>';
            }
            if (count($aProfileNotes) > 3)
                $sHtml .= '<div class="bx-def-font-grayed">' . (count($aProfileNotes) - 3) . ' more note(s) on the profile.</div>';
            $sHtml .= '</div>';
        }
        $sHtml .= '</div>';
        $sHtml .= '<div style="margin-top:6px;"><a href="' . bx_mod_esc(getProfileLink($iReported)) . '">Open profile and notes</a></div>';
        $sHtml .= '</div>';
    }
}
$sHtml .= '</div>';

$_page_cont[81]['page_main_code'] = $sHtml;
PageCode();
