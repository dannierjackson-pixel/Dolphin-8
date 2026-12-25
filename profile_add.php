<?php
/**
 * Create and switch additional profiles for Admin and Moderators.
 * The new profile keeps the Admin or Moderator status.
 */

define('BX_PROFILE_ADD_PAGE', 1);

require_once('inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'design.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'profiles.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'utils.inc.php');

if (!isLogged()) {
    header('Location: ' . BX_DOL_URL_ROOT . 'member.php');
    exit;
}

$iMemberId = getLoggedId();

if (isset($_GET['switch'])) {
    if (bx_mod_switch_profile((int)$_GET['switch'])) {
        header('Location: ' . BX_DOL_URL_ROOT . 'member.php');
        exit;
    }
    header('Location: ' . BX_DOL_URL_ROOT . 'profile_add.php?switch_failed=1');
    exit;
}

$_page['name_index'] = 81;
$_page['css_name'] = array('explanation.css');
$_page['header'] = 'Create another profile';

if (!bx_mod_can_create_extra($iMemberId)) {
    $_page_cont[81]['page_main_code'] = MsgBox('Only Admin and Moderator profiles can create another profile.');
    PageCode();
    exit;
}

$sMsg = '';
$sError = '';
if (isset($_GET['switch_failed']))
    $sError = 'That profile cannot be switched.';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aRes = bx_mod_create_extra_profile($iMemberId, $_POST);
    if (!empty($aRes['ok'])) {
        $sMsg = MsgBox('The new profile was created. It has the same Admin or Moderator status as this profile.')
            . '<div style="margin:8px 0;display:flex;flex-wrap:wrap;gap:8px;align-items:center;"><a class="bx-btn" href="' . bx_mod_esc(getProfileLink($aRes['id'])) . '">Open new profile</a>'
            . '<a class="bx-btn bx-btn-small" href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'member.php') . '">Back to My Account</a></div>';
    } else {
        $sError = isset($aRes['error']) ? $aRes['error'] : 'The profile could not be created.';
    }
}

$sHtml = '';
if ($sMsg !== '')
    $sHtml .= $sMsg;
if ($sError !== '')
    $sHtml .= MsgBox(bx_mod_esc($sError));

if ($sMsg === '') {
    $sStatus = bx_mod_profile_status($iMemberId);
    $sHtml .= '<div class="bx-def-bc-margin bx-def-padding bx-def-border bx-def-round-corners" style="max-width:640px;background:#fff;">'
        . '<div style="margin-bottom:8px;">Your <b>' . bx_mod_esc($sStatus) . '</b> status allows you to create another profile. '
        . 'The new profile is active, has the same status, and has no public link to this profile.</div>'
        . '<form method="post" action="' . bx_mod_esc(BX_DOL_URL_ROOT . 'profile_add.php') . '">'
        . '<div style="margin-bottom:8px;"><label><b>Nickname:</b><br /><input type="text" name="nickname" required="required" minlength="3" style="width:100%;" /></label></div>'
        . '<div style="margin-bottom:8px;"><label><b>Email:</b><br /><input type="email" name="email" required="required" style="width:100%;" /></label></div>'
        . '<div style="margin-bottom:8px;"><label><b>Password:</b><br /><input type="password" name="password" required="required" minlength="6" style="width:100%;" /></label></div>'
        . '<div style="margin-bottom:8px;"><label><b>Sex:</b><br /><select name="sex"><option value="male">Male</option><option value="female">Female</option></select></label></div>'
        . '<div style="margin-bottom:8px;"><label><b>Date of birth:</b><br /><input type="date" name="dob" value="1990-01-01" /></label></div>'
        . '<div style="margin-bottom:8px;"><label><b>City:</b><br /><input type="text" name="city" style="width:100%;" /></label></div>'
        . '<div style="margin-bottom:8px;"><label><b>Description:</b><br /><textarea name="description" rows="4" style="width:100%;"></textarea></label></div>'
        . '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">'
        . '<button type="submit" class="bx-btn">Create profile</button>'
        . '<a class="bx-btn bx-btn-small" href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'member.php') . '">Cancel</a>'
        . '</div></form></div>';
}

$_page_cont[81]['page_main_code'] = $sHtml;
PageCode();
