<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 *
 * Moderation helpers: reports, moderator notes, temporary suspensions and
 * additional staff profiles.
 */

if (!defined('BX_MOD_REPORT_TYPES')) {
    define('BX_MOD_REPORT_TYPES', 1);
}

// Labels for the moderation actions. They are added to the compiled language
// array too, so existing sites show the labels before the next language compile.
if (isset($GLOBALS['LANG']) && is_array($GLOBALS['LANG'])) {
    $aBxModLangFallback = array(
        '_mma_report_content' => 'report content',
        '_mma_moderator_access' => 'moderator access',
        '_mma_moderator_notes' => 'moderator notes',
        '_mma_edit_any_profile' => 'edit any profile',
        '_mma_create_additional_profile' => 'create additional profile',
        '_mma_suspend_members' => 'suspend members',
        '_mma_suspend_send_email' => 'suspend and email member',
        '_mma_comments_edit_any' => 'edit any comment',
        '_mma_comments_remove_any' => 'delete any comment',
    );
    foreach ($aBxModLangFallback as $sBxLangKey => $sBxLangValue) {
        if (!isset($GLOBALS['LANG'][$sBxLangKey]))
            $GLOBALS['LANG'][$sBxLangKey] = $sBxLangValue;
    }
}

function bx_mod_esc($sValue)
{
    return htmlspecialchars((string)$sValue, ENT_QUOTES, 'UTF-8');
}

function bx_mod_report_types()
{
    return array(
        'adult_content'      => 'Adult content',
        'bullying'           => 'Bullying',
        'scam'               => 'Scam',
        'spam'               => 'Spam',
        'stalking'           => 'Stalking',
        'troll'              => 'Troll',
        'terroristic_threat' => 'Terroristic threat',
    );
}

function bx_mod_report_type_label($sType)
{
    $aTypes = bx_mod_report_types();
    return isset($aTypes[$sType]) ? $aTypes[$sType] : $sType;
}

function bx_mod_is_safe_url($sUrl)
{
    $sUrl = trim((string)$sUrl);
    if ($sUrl === '')
        return '';

    if ($sUrl[0] === '/')
        return BX_DOL_URL_ROOT . ltrim($sUrl, '/');

    if (strpos($sUrl, BX_DOL_URL_ROOT) === 0)
        return $sUrl;

    $aRoot = @parse_url(BX_DOL_URL_ROOT);
    $aUrl = @parse_url($sUrl);
    if (!empty($aUrl['host']) && !empty($aRoot['host']) && strcasecmp($aUrl['host'], $aRoot['host']) === 0)
        return $sUrl;

    return '';
}

function bx_mod_is_moderator_level($iProfileId)
{
    $iProfileId = (int)$iProfileId;
    if ($iProfileId <= 0)
        return false;

    static $aCache = array();
    if (!isset($aCache[$iProfileId])) {
        $aCache[$iProfileId] = (bool)$GLOBALS['MySQL']->getOne(
            "SELECT 1 FROM `sys_acl_levels_members` AS m
             JOIN `sys_acl_levels` AS l ON l.`ID` = m.`IDLevel`
             WHERE m.`IDMember` = '" . $iProfileId . "'
               AND l.`Name` = 'Moderator'
               AND l.`Active` = 'yes'
               AND (m.`DateStarts` IS NULL OR m.`DateStarts` <= NOW())
               AND (m.`DateExpires` IS NULL OR m.`DateExpires` > NOW())
             LIMIT 1"
        );
    }

    return $aCache[$iProfileId];
}

function bx_mod_is_staff($iProfileId = 0)
{
    $iProfileId = $iProfileId ? (int)$iProfileId : (int)getLoggedId();
    if ($iProfileId <= 0)
        return false;

    return isAdmin($iProfileId) || isModerator($iProfileId) || bx_mod_is_moderator_level($iProfileId);
}

function bx_mod_profile_status($iProfileId)
{
    $iProfileId = (int)$iProfileId;
    if ($iProfileId <= 0)
        return '';

    if (isAdmin($iProfileId))
        return 'Admin';
    if (isModerator($iProfileId) || bx_mod_is_moderator_level($iProfileId))
        return 'Moderator';

    return '';
}

function bx_mod_can($iProfileId, $sActionName)
{
    $iProfileId = $iProfileId ? (int)$iProfileId : (int)getLoggedId();
    if ($iProfileId <= 0)
        return false;

    if (isAdmin($iProfileId))
        return true;

    $iActionId = (int)$GLOBALS['MySQL']->getOne(
        "SELECT `ID` FROM `sys_acl_actions` WHERE `Name` = '" . $GLOBALS['MySQL']->escape($sActionName, false) . "' LIMIT 1"
    );
    if (!$iActionId)
        return false;

    $aCheck = checkAction($iProfileId, $iActionId);
    return isset($aCheck[CHECK_ACTION_RESULT]) && $aCheck[CHECK_ACTION_RESULT] == CHECK_ACTION_RESULT_ALLOWED;
}

function bx_mod_can_report($iProfileId = 0)
{
    $iProfileId = $iProfileId ? (int)$iProfileId : (int)getLoggedId();
    if ($iProfileId <= 0)
        return false;

    if (isAdmin($iProfileId))
        return true;

    return bx_mod_can($iProfileId, 'report content') || isMember($iProfileId);
}

function bx_mod_can_suspend($iProfileId = 0)
{
    $iProfileId = $iProfileId ? (int)$iProfileId : (int)getLoggedId();
    if ($iProfileId <= 0)
        return false;

    if (isAdmin($iProfileId))
        return true;

    return bx_mod_is_staff($iProfileId) && bx_mod_can($iProfileId, 'suspend members');
}

function bx_mod_can_create_extra($iProfileId = 0)
{
    $iProfileId = $iProfileId ? (int)$iProfileId : (int)getLoggedId();
    if ($iProfileId <= 0 || bx_mod_profile_status($iProfileId) === '')
        return false;

    if (isAdmin($iProfileId))
        return true;

    return bx_mod_can($iProfileId, 'create additional profile') || bx_mod_is_moderator_level($iProfileId);
}

function bx_mod_get_active_suspension($iProfileId)
{
    $iProfileId = (int)$iProfileId;
    if ($iProfileId <= 0)
        return false;

    return $GLOBALS['MySQL']->getRow(
        "SELECT * FROM `sys_mod_suspensions` WHERE `ProfileID` = '" . $iProfileId . "' AND `DateExpires` > NOW() LIMIT 1"
    );
}

function bx_mod_expire_suspensions($iOnlyProfileId = 0)
{
    if (!isset($GLOBALS['MySQL']))
        return;

    $sWhere = (int)$iOnlyProfileId > 0 ? " AND `ProfileID` = '" . (int)$iOnlyProfileId . "'" : '';
    $aRows = $GLOBALS['MySQL']->getAll(
        "SELECT `ProfileID` FROM `sys_mod_suspensions` WHERE `DateExpires` <= NOW()" . $sWhere
    );
    if (empty($aRows) || !is_array($aRows))
        return;

    foreach ($aRows as $aRow) {
        $iId = (int)$aRow['ProfileID'];
        if ($iId <= 0)
            continue;

        $GLOBALS['MySQL']->query(
            "UPDATE `Profiles` SET `Status` = 'Active' WHERE `ID` = '" . $iId . "' AND `Status` = 'Suspended'"
        );
        $GLOBALS['MySQL']->query("DELETE FROM `sys_admin_ban_list` WHERE `ProfID` = '" . $iId . "'");
        $GLOBALS['MySQL']->query("DELETE FROM `sys_mod_suspensions` WHERE `ProfileID` = '" . $iId . "'");
        if (function_exists('createUserDataFile'))
            createUserDataFile($iId);
    }
}

function bx_mod_send_suspension_email($iTargetId, $iDays, $sUntil, $sReason = '')
{
    $aProfile = getProfileInfo($iTargetId);
    if (empty($aProfile) || empty($aProfile['Email']))
        return false;

    $sSiteTitle = getParam('site_title');
    if (!$sSiteTitle)
        $sSiteTitle = 'Dolphin 8';

    $sNick = $aProfile['NickName'];
    $iDays = (int)$iDays;
    $sSubject = $sSiteTitle . ' - Your account is suspended';

    $sBody = '<p>Hello ' . bx_mod_esc($sNick) . ',</p>'
        . '<p>Your account on ' . bx_mod_esc($sSiteTitle) . ' has been suspended for ' . $iDays . ' day' . ($iDays == 1 ? '' : 's') . '.</p>'
        . '<p><b>Suspension ends:</b> ' . bx_mod_esc($sUntil) . '</p>';
    if (trim($sReason) !== '')
        $sBody .= '<p><b>Reason:</b> ' . nl2br(bx_mod_esc($sReason)) . '</p>';
    $sBody .= '<p>You can sign in again after the suspension ends.</p>'
        . '<p>' . bx_mod_esc($sSiteTitle) . '</p>';

    return (bool)sendMail($aProfile['Email'], $sSubject, $sBody, (int)$iTargetId, array(), 'html', false, true);
}

function bx_mod_suspend($iTargetId, $iDays, $sReason = '', $iModeratorId = 0, $bSendEmail = true)
{
    $iTargetId = (int)$iTargetId;
    $iDays = (int)$iDays;
    $iModeratorId = $iModeratorId ? (int)$iModeratorId : (int)getLoggedId();

    if ($iTargetId <= 0 || $iDays < 1 || $iDays > 3650)
        return array('ok' => false);

    if (!bx_mod_can_suspend($iModeratorId))
        return array('ok' => false);

    $aProfile = getProfileInfo($iTargetId);
    if (empty($aProfile) || isAdmin($iTargetId) || isModerator($iTargetId))
        return array('ok' => false);

    $sReason = trim(strip_tags((string)$sReason));
    $sUntil = date('Y-m-d H:i:s', time() + $iDays * 86400);
    $iSeconds = $iDays * 86400;

    $GLOBALS['MySQL']->query(
        "UPDATE `Profiles` SET `Status` = 'Suspended' WHERE `ID` = '" . $iTargetId . "'"
    );
    $GLOBALS['MySQL']->query(
        "REPLACE INTO `sys_admin_ban_list` (`ProfID`, `Time`, `DateTime`) VALUES ('" . $iTargetId . "', '" . $iSeconds . "', NOW())"
    );
    $GLOBALS['MySQL']->query(
        "REPLACE INTO `sys_mod_suspensions`
         (`ProfileID`, `Days`, `Reason`, `ModeratorID`, `DateStarts`, `DateExpires`, `EmailSent`, `DateAdded`)
         VALUES ('" . $iTargetId . "', '" . $iDays . "', '" . $GLOBALS['MySQL']->escape($sReason, false) . "',
                 '" . $iModeratorId . "', NOW(), '" . $sUntil . "', 0, NOW())"
    );
    if (function_exists('createUserDataFile'))
        createUserDataFile($iTargetId);

    $bEmail = false;
    if ($bSendEmail) {
        $bEmail = bx_mod_send_suspension_email($iTargetId, $iDays, $sUntil, $sReason);
        if ($bEmail)
            $GLOBALS['MySQL']->query("UPDATE `sys_mod_suspensions` SET `EmailSent` = 1 WHERE `ProfileID` = '" . $iTargetId . "'");
    }

    return array('ok' => true, 'until' => $sUntil, 'email' => $bEmail);
}

function bx_mod_unsuspend($iTargetId)
{
    $iTargetId = (int)$iTargetId;
    if ($iTargetId <= 0 || !bx_mod_can_suspend(getLoggedId()))
        return false;

    $GLOBALS['MySQL']->query(
        "UPDATE `Profiles` SET `Status` = 'Active' WHERE `ID` = '" . $iTargetId . "' AND `Status` = 'Suspended'"
    );
    $GLOBALS['MySQL']->query("DELETE FROM `sys_admin_ban_list` WHERE `ProfID` = '" . $iTargetId . "'");
    $GLOBALS['MySQL']->query("DELETE FROM `sys_mod_suspensions` WHERE `ProfileID` = '" . $iTargetId . "'");
    if (function_exists('createUserDataFile'))
        createUserDataFile($iTargetId);

    return true;
}

function bx_mod_wall_post_url($iPostId, $iAuthorId = 0)
{
    $sBase = $iAuthorId ? getProfileLink($iAuthorId) : BX_DOL_URL_ROOT;
    return $sBase . '#wall-event-' . (int)$iPostId;
}

function bx_mod_blog_post_url($iPostId)
{
    return BX_DOL_URL_ROOT . 'modules/boonex/blogs/blogs.php?action=show_member_post&post_id=' . (int)$iPostId;
}

function bx_mod_resolve_target($sType, $iId, $sSystem = '', $iParentId = 0, $sUrl = '')
{
    $iId = (int)$iId;
    if ($iId <= 0)
        return false;

    $sUrl = bx_mod_is_safe_url($sUrl);
    $aResult = array(
        'reported_profile' => 0,
        'url'              => '',
        'label'            => '',
        'text'             => '',
    );

    switch ($sType) {
        case 'profile':
            $aProfile = getProfileInfo($iId);
            if (empty($aProfile))
                return false;
            $aResult['reported_profile'] = $iId;
            $aResult['url'] = getProfileLink($iId);
            $aResult['label'] = 'Profile: ' . $aProfile['NickName'];
            $aResult['text'] = mb_substr(strip_tags($aProfile['DescriptionMe']), 0, 300);
            return $aResult;

        case 'blog_post':
            $aRow = $GLOBALS['MySQL']->getRow("SELECT `PostID`, `OwnerID`, `PostCaption`, `PostText` FROM `bx_blogs_posts` WHERE `PostID` = '" . $iId . "' LIMIT 1");
            if (empty($aRow))
                return false;
            $aResult['reported_profile'] = (int)$aRow['OwnerID'];
            $aResult['url'] = $sUrl ? $sUrl : bx_mod_blog_post_url($iId);
            $aResult['label'] = 'Blog post: ' . $aRow['PostCaption'];
            $aResult['text'] = mb_substr(strip_tags($aRow['PostText']), 0, 300);
            return $aResult;

        case 'wall_post':
            $aRow = $GLOBALS['MySQL']->getRow("SELECT `id`, `owner_id`, `object_id`, `content` FROM `bx_wall_events` WHERE `id` = '" . $iId . "' LIMIT 1");
            if (empty($aRow))
                return false;
            $iAuthor = (int)$aRow['object_id'];
            if ($iAuthor <= 0)
                $iAuthor = (int)$aRow['owner_id'];
            $aResult['reported_profile'] = $iAuthor;
            $aResult['url'] = $sUrl ? $sUrl : bx_mod_wall_post_url($iId, $iAuthor);
            $aResult['label'] = 'Wall post';
            $aResult['text'] = mb_substr(strip_tags($aRow['content']), 0, 300);
            return $aResult;

        case 'comment':
            $sSystem = preg_replace('/[^A-Za-z0-9_]/', '', (string)$sSystem);
            if ($sSystem === '')
                return false;
            $aSystem = $GLOBALS['MySQL']->getRow("SELECT `ObjectName`, `TableCmts` FROM `sys_objects_cmts` WHERE `ObjectName` = '" . $GLOBALS['MySQL']->escape($sSystem, false) . "' LIMIT 1");
            if (empty($aSystem) || empty($aSystem['TableCmts']))
                return false;
            $sTable = $aSystem['TableCmts'];
            if (!preg_match('/^[A-Za-z0-9_]+$/', $sTable))
                return false;
            $aCmt = $GLOBALS['MySQL']->getRow("SELECT * FROM `" . $sTable . "` WHERE `cmt_id` = '" . $iId . "' LIMIT 1");
            if (empty($aCmt))
                return false;

            $aResult['reported_profile'] = (int)$aCmt['cmt_author_id'];
            $aResult['label'] = 'Comment';
            $aResult['text'] = mb_substr(strip_tags($aCmt['cmt_text']), 0, 300);
            if ($sUrl) {
                $aResult['url'] = $sUrl;
            } elseif ($sSystem === 'profile') {
                $aResult['url'] = getProfileLink((int)$aCmt['cmt_object_id']);
            } elseif ($sSystem === 'bx_blogs') {
                $aResult['url'] = bx_mod_blog_post_url((int)$aCmt['cmt_object_id']);
            } elseif ($sSystem === 'bx_wall') {
                $aResult['url'] = bx_mod_wall_post_url((int)$aCmt['cmt_object_id']);
            } else {
                $aResult['url'] = BX_DOL_URL_ROOT;
            }
            return $aResult;
    }

    return false;
}

function bx_mod_report_url($sType, $iId, $aParams = array())
{
    $aQuery = array('type' => $sType, 'id' => (int)$iId);
    foreach (array('system', 'object', 'url') as $sKey) {
        if (!empty($aParams[$sKey]))
            $aQuery[$sKey] = $aParams[$sKey];
    }
    return 'report.php?' . http_build_query($aQuery);
}

function bx_mod_report_link($sType, $iId, $aParams = array())
{
    if (!isLogged() || !bx_mod_can_report())
        return '';

    $iId = (int)$iId;
    if ($iId <= 0)
        return '';

    if ($sType === 'profile' && $iId === (int)getLoggedId())
        return '';

    $sHref = BX_DOL_URL_ROOT . bx_mod_report_url($sType, $iId, $aParams);
    return '<a class="bx-mod-report-link bx-btn bx-btn-small" style="margin:4px;display:inline-block;" href="'
        . bx_mod_esc($sHref) . '" title="Report this content">Report</a>';
}

function bx_mod_submit_report($iReporterId, $sType, $iId, $sKind, $sSystem = '', $iParentId = 0, $sUrl = '')
{
    $iReporterId = (int)$iReporterId;
    if ($iReporterId <= 0 || !bx_mod_can_report($iReporterId))
        return false;

    $aTypes = bx_mod_report_types();
    if (!isset($aTypes[$sKind]))
        return false;

    $aTarget = bx_mod_resolve_target($sType, $iId, $sSystem, $iParentId, $sUrl);
    if (empty($aTarget) || empty($aTarget['reported_profile']))
        return false;

    $aProfile = getProfileInfo($aTarget['reported_profile']);
    $sIp = '';
    if (!empty($aProfile)) {
        $sIp = !empty($aProfile['SignupIP']) ? $aProfile['SignupIP'] : '';
        if (!empty($aProfile['LastLoginIP']))
            $sIp .= ($sIp !== '' ? ', ' : '') . $aProfile['LastLoginIP'];
    }

    $GLOBALS['MySQL']->query(
        "INSERT INTO `sys_reports`
         (`ReportType`, `ObjectType`, `ObjectID`, `ParentID`, `SystemName`, `ReportedProfileID`, `ReporterID`, `ObjectURL`, `ObjectText`, `IPAddress`, `Status`, `DateAdded`)
         VALUES ('" . $GLOBALS['MySQL']->escape($sKind, false) . "',
                 '" . $GLOBALS['MySQL']->escape($sType, false) . "',
                 '" . (int)$iId . "',
                 '" . (int)$iParentId . "',
                 '" . $GLOBALS['MySQL']->escape($sSystem, false) . "',
                 '" . (int)$aTarget['reported_profile'] . "',
                 '" . $iReporterId . "',
                 '" . $GLOBALS['MySQL']->escape($aTarget['url'], false) . "',
                 '" . $GLOBALS['MySQL']->escape($aTarget['text'], false) . "',
                 '" . $GLOBALS['MySQL']->escape($sIp, false) . "',
                 'new', NOW())"
    );

    return true;
}

function bx_mod_get_reports($sKind = '')
{
    $sWhere = '';
    if ($sKind !== '' && isset(bx_mod_report_types()[$sKind]))
        $sWhere = " WHERE `ReportType` = '" . $GLOBALS['MySQL']->escape($sKind, false) . "'";
    return $GLOBALS['MySQL']->getAll("SELECT * FROM `sys_reports`" . $sWhere . " ORDER BY `ID` DESC");
}

function bx_mod_add_note($iProfileId, $iAuthorId, $sNote)
{
    $iProfileId = (int)$iProfileId;
    $iAuthorId = (int)$iAuthorId;
    $sNote = trim(strip_tags((string)$sNote));
    if ($iProfileId <= 0 || $iAuthorId <= 0 || $sNote === '' || !bx_mod_is_staff($iAuthorId))
        return false;

    $GLOBALS['MySQL']->query(
        "INSERT INTO `sys_mod_notes` (`ProfileID`, `AuthorID`, `Note`, `DateAdded`)
         VALUES ('" . $iProfileId . "', '" . $iAuthorId . "', '" . $GLOBALS['MySQL']->escape($sNote, false) . "', NOW())"
    );
    return true;
}

function bx_mod_get_notes($iProfileId)
{
    return $GLOBALS['MySQL']->getAll(
        "SELECT * FROM `sys_mod_notes` WHERE `ProfileID` = '" . (int)$iProfileId . "' ORDER BY `ID` DESC"
    );
}

function bx_mod_suspend_form_html($iProfileId, $bCompact = false)
{
    if (!bx_mod_can_suspend() || isAdmin($iProfileId) || isModerator($iProfileId))
        return '';

    $aActive = bx_mod_get_active_suspension($iProfileId);
    $s = '<div class="bx-mod-suspend-box" style="margin-top:8px;">';
    if (!empty($aActive)) {
        $s .= '<div style="margin-bottom:6px;"><b>Status:</b> Suspended until ' . bx_mod_esc($aActive['DateExpires']) . '</div>';
        $s .= '<form method="post" action="' . bx_mod_esc(BX_DOL_URL_ROOT . 'profile.php?ID=' . (int)$iProfileId) . '" style="display:inline;">'
            . '<input type="hidden" name="mod_action" value="unsuspend" />'
            . '<input type="hidden" name="profile_id" value="' . (int)$iProfileId . '" />'
            . '<button type="submit" class="bx-btn bx-btn-small">Lift suspension</button></form>';
    } else {
        $s .= '<form method="post" action="' . bx_mod_esc(BX_DOL_URL_ROOT . 'profile.php?ID=' . (int)$iProfileId) . '">'
            . '<input type="hidden" name="mod_action" value="suspend" />'
            . '<input type="hidden" name="profile_id" value="' . (int)$iProfileId . '" />'
            . '<label><b>Suspension days:</b> <select name="days">';
        foreach (array(1, 3, 7, 14, 30, 60, 90, 180, 365) as $iDay) {
            $s .= '<option value="' . $iDay . '">' . $iDay . ' day' . ($iDay == 1 ? '' : 's') . '</option>';
        }
        $s .= '</select></label> '
            . '<label>or <input type="number" name="custom_days" min="1" max="3650" placeholder="other days" style="width:95px;" /></label> '
            . '<input type="text" name="reason" placeholder="Reason (optional)" style="width:220px;max-width:100%;" /> '
            . '<label><input type="checkbox" name="send_email" value="1" checked="checked" /> Send email</label> '
            . '<button type="submit" class="bx-btn bx-btn-small">Suspend and email</button>'
            . '</form>';
    }
    $s .= '</div>';
    return $s;
}

function bx_mod_profile_staff_block($iProfileId)
{
    $iProfileId = (int)$iProfileId;
    if ($iProfileId <= 0 || !bx_mod_is_staff())
        return '';

    $s = '<div class="bx-mod-staff-box" style="margin:10px 0;padding:10px;border:1px solid #ddd;border-radius:6px;background:#fafafa;">';
    $sTargetStatus = bx_mod_profile_status($iProfileId);
    if ($sTargetStatus !== '') {
        $s .= '<div class="bx-mod-staff-status" style="margin-bottom:6px;"><b>Staff status:</b><br />'
            . '<span class="bx-staff-badge bx-btn bx-btn-small" style="display:inline-block;float:none;margin-top:6px;">' . bx_mod_esc($sTargetStatus) . '</span></div>';
    }

    $aNotes = bx_mod_get_notes($iProfileId);
    $s .= '<details class="bx-mod-notes" style="margin-bottom:8px;">'
        . '<summary style="cursor:pointer;font-weight:bold;">Notes: ' . count($aNotes) . '</summary>'
        . '<div style="margin-top:8px;">';
    if (empty($aNotes)) {
        $s .= '<div class="bx-def-font-grayed" style="margin-bottom:6px;">No notes yet.</div>';
    } else {
        foreach ($aNotes as $aNote) {
            $iAuthor = (int)$aNote['AuthorID'];
            $s .= '<div class="bx-mod-note" style="margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid #eee;">'
                . '<div style="display:flex;align-items:center;gap:6px;">'
                . get_member_thumbnail($iAuthor, 'none', true)
                . '<a href="' . bx_mod_esc(getProfileLink($iAuthor)) . '">' . bx_mod_esc(getNickName($iAuthor)) . '</a>'
                . ' <span class="bx-def-font-grayed bx-def-font-small">' . bx_mod_esc($aNote['DateAdded']) . '</span>'
                . '</div><div style="margin-top:4px;">' . nl2br(bx_mod_esc($aNote['Note'])) . '</div></div>';
        }
    }
    $s .= '<form method="post" action="' . bx_mod_esc(BX_DOL_URL_ROOT . 'profile.php?ID=' . $iProfileId) . '">'
        . '<input type="hidden" name="mod_action" value="add_note" />'
        . '<input type="hidden" name="profile_id" value="' . $iProfileId . '" />'
        . '<textarea name="mod_note" rows="3" style="width:100%;max-width:100%;" placeholder="Add a private note about this profile"></textarea>'
        . '<div style="margin-top:4px;"><button type="submit" class="bx-btn bx-btn-small">Add note</button></div>'
        . '</form></div></details>';

    $s .= bx_mod_suspend_form_html($iProfileId);
    $s .= '</div>';

    return $s;
}

function bx_mod_linked_profile_ids($iProfileId)
{
    $iProfileId = (int)$iProfileId;
    if ($iProfileId <= 0)
        return array();

    $aMainRow = $GLOBALS['MySQL']->getRow(
        "SELECT `MainProfileID` FROM `sys_profile_links` WHERE `ExtraProfileID` = '" . $iProfileId . "' LIMIT 1"
    );
    $iMain = !empty($aMainRow['MainProfileID']) ? (int)$aMainRow['MainProfileID'] : $iProfileId;

    $aRows = $GLOBALS['MySQL']->getAll(
        "SELECT `ExtraProfileID` FROM `sys_profile_links` WHERE `MainProfileID` = '" . $iMain . "' ORDER BY `ID` ASC"
    );
    $aIds = array();
    foreach ($aRows as $aRow) {
        $iId = (int)$aRow['ExtraProfileID'];
        if ($iId > 0)
            $aIds[] = $iId;
    }
    return array('main' => $iMain, 'extras' => $aIds);
}

function bx_mod_switch_profile($iTargetId)
{
    $iTargetId = (int)$iTargetId;
    $iCurrent = (int)getLoggedId();
    if ($iTargetId <= 0 || $iCurrent <= 0 || $iTargetId === $iCurrent)
        return false;

    if (!bx_mod_can_create_extra($iCurrent) && !bx_mod_is_staff($iCurrent))
        return false;

    $aGroup = bx_mod_linked_profile_ids($iCurrent);
    $aAllowed = array_merge(array((int)$aGroup['main']), array_map('intval', $aGroup['extras']));
    if (!in_array($iTargetId, $aAllowed))
        return false;

    if (!getProfileInfo($iTargetId))
        return false;

    bx_login($iTargetId);
    return true;
}

function bx_mod_create_extra_profile($iMainId, $aInput)
{
    $iMainId = (int)$iMainId;
    if ($iMainId <= 0 || !bx_mod_can_create_extra($iMainId))
        return array('ok' => false, 'error' => 'You cannot create another profile.');

    $sNick = trim(isset($aInput['nickname']) ? $aInput['nickname'] : '');
    $sEmail = trim(isset($aInput['email']) ? $aInput['email'] : '');
    $sPass = isset($aInput['password']) ? (string)$aInput['password'] : '';
    $sSex = isset($aInput['sex']) && in_array($aInput['sex'], array('male', 'female')) ? $aInput['sex'] : 'male';
    $sDob = trim(isset($aInput['dob']) ? $aInput['dob'] : '');
    $sCity = trim(isset($aInput['city']) ? $aInput['city'] : '');
    $sDesc = trim(isset($aInput['description']) ? $aInput['description'] : '');

    if ($sNick === '' || mb_strlen($sNick) < 3)
        return array('ok' => false, 'error' => 'Enter a nickname of at least 3 characters.');
    if (!preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $sEmail))
        return array('ok' => false, 'error' => 'Enter a valid email address.');
    if (strlen($sPass) < 6)
        return array('ok' => false, 'error' => 'Enter a password of at least 6 characters.');
    if ($sDob === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sDob))
        $sDob = '1990-01-01';

    $iExists = (int)$GLOBALS['MySQL']->getOne(
        "SELECT `ID` FROM `Profiles` WHERE `NickName` = '" . $GLOBALS['MySQL']->escape($sNick, false) . "' LIMIT 1"
    );
    if ($iExists > 0)
        return array('ok' => false, 'error' => 'That nickname is already used.');

    $iEmailExists = (int)$GLOBALS['MySQL']->getOne(
        "SELECT `ID` FROM `Profiles` WHERE LOWER(`Email`) = LOWER('" . $GLOBALS['MySQL']->escape($sEmail, false) . "') LIMIT 1"
    );
    if ($iEmailExists > 0)
        return array('ok' => false, 'error' => 'That email is already used by another profile.');

    bx_import('BxDolProfilesController');
    $oPC = new BxDolProfilesController();
    $aData = array(
        'NickName'    => $sNick,
        'Email'       => $sEmail,
        'Password'    => $sPass,
        'Sex'         => $sSex,
        'DateOfBirth' => $sDob,
        'City'        => $sCity,
        'DescriptionMe' => $sDesc,
    );
    list($iNewId, $sStatus) = $oPC->createProfile($aData, false, 0);
    if (!$iNewId)
        return array('ok' => false, 'error' => 'The profile could not be created.');

    $aMain = getProfileInfo($iMainId);
    $iRole = (int)$aMain['Role'] | BX_DOL_ROLE_MEMBER;
    if (isAdmin($iMainId))
        $iRole |= BX_DOL_ROLE_ADMIN;
    if (isModerator($iMainId) || bx_mod_is_moderator_level($iMainId))
        $iRole |= BX_DOL_ROLE_MODERATOR;

    $GLOBALS['MySQL']->query(
        "UPDATE `Profiles` SET `Role` = '" . $iRole . "', `Status` = 'Active', `EmailNotify` = 0 WHERE `ID` = '" . (int)$iNewId . "'"
    );
    $GLOBALS['MySQL']->query(
        "INSERT INTO `sys_acl_levels_members` (`IDMember`, `IDLevel`, `DateStarts`, `DateExpires`, `TransactionID`)
         SELECT '" . (int)$iNewId . "', `IDLevel`, `DateStarts`, `DateExpires`, `TransactionID`
         FROM `sys_acl_levels_members`
         WHERE `IDMember` = '" . $iMainId . "' AND (`DateExpires` IS NULL OR `DateExpires` > NOW())"
    );
    $aGroup = bx_mod_linked_profile_ids($iMainId);
    $iGroupMain = (!empty($aGroup['main']) && (int)$aGroup['main'] > 0) ? (int)$aGroup['main'] : $iMainId;
    $GLOBALS['MySQL']->query(
        "INSERT IGNORE INTO `sys_profile_links` (`MainProfileID`, `ExtraProfileID`, `DateAdded`)
         VALUES ('" . $iGroupMain . "', '" . (int)$iNewId . "', NOW())"
    );
    createUserDataFile((int)$iNewId);

    return array('ok' => true, 'id' => (int)$iNewId);
}

function bx_mod_member_panel($iMemberId)
{
    $iMemberId = (int)$iMemberId;
    if ($iMemberId <= 0 || !bx_mod_is_staff($iMemberId))
        return '';

    $sStatus = bx_mod_profile_status($iMemberId);
    $s = '<div class="bx-mod-member-panel bx-def-bc-margin bx-def-padding bx-def-border bx-def-round-corners" style="background:#fafafa;">'
        . '<div style="font-weight:bold;margin-bottom:6px;">' . bx_mod_esc($sStatus) . ' membership</div>';

    if (bx_mod_can_create_extra($iMemberId)) {
        $s .= '<div style="margin-bottom:8px;">Your membership status allows you to create another profile. The new profile keeps your '
            . bx_mod_esc($sStatus) . ' status, so you can moderate under an assumed name.</div>'
            . '<div style="margin-bottom:8px;overflow:hidden;"><a class="bx-btn bx-btn-small" style="float:none;display:inline-block;" href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'profile_add.php') . '">Create another profile</a></div>';
    }

    $aGroup = bx_mod_linked_profile_ids($iMemberId);
    $aTargets = array();
    if ((int)$aGroup['main'] !== $iMemberId && (int)$aGroup['main'] > 0)
        $aTargets[] = (int)$aGroup['main'];
    foreach ($aGroup['extras'] as $iExtra) {
        if ((int)$iExtra !== $iMemberId)
            $aTargets[] = (int)$iExtra;
    }
    if (!empty($aTargets)) {
        $s .= '<div style="margin-bottom:8px;"><b>Switch profile:</b><ul style="margin:4px 0 0 18px;">';
        foreach ($aTargets as $iTarget) {
            if (!getProfileInfo($iTarget))
                continue;
            $s .= '<li style="margin-bottom:4px;">' . get_member_thumbnail($iTarget, 'none', true)
                . ' <a href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'profile_add.php?switch=' . $iTarget) . '">Switch to '
                . bx_mod_esc(getNickName($iTarget)) . '</a></li>';
        }
        $s .= '</ul></div>';
    }

    $s .= '<div><b>Reports:</b> <a href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'reports.php') . '">All reports</a>';
    foreach (bx_mod_report_types() as $sKey => $sLabel) {
        $s .= ' | <a href="' . bx_mod_esc(BX_DOL_URL_ROOT . 'reports.php?kind=' . rawurlencode($sKey)) . '">' . bx_mod_esc($sLabel) . '</a>';
    }
    $s .= '</div></div>';

    return $s;
}
