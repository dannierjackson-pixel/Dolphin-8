<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * JSON endpoint of the HTML5 chat.
 * It is called as modules/?r=chat/ajax and needs a logged in member.
 */

if (!isset($aModule) || !is_array($aModule)) {
    header('HTTP/1.1 404 Not Found');
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function bx_chat_json($aResult)
{
    echo json_encode($aResult);
    exit;
}

if (!isLogged())
    bx_chat_json(array('error' => 'login'));

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolForm.php');
require_once(BX_DIRECTORY_PATH_MODULES . $aModule['path'] . 'classes/BxChatHtml5.php');

//--- CSRF token, the same token the forms of the site use ---//
if ('on' == $GLOBALS['MySQL']->getParam('sys_security_form_token_enable')) {
    $sToken = (string)BxDolForm::getCsrfToken();
    if ('' != $sToken && (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $sToken))
        bx_chat_json(array('error' => 'token'));
}

//--- Membership check, the same action the old chat used ---//
$iActionId = (int)db_value("SELECT `ID` FROM `sys_acl_actions` WHERE `Name`='use chat' LIMIT 1");
$aCheck = checkAction(getLoggedId(), $iActionId, true);
if (CHECK_ACTION_RESULT_ALLOWED != $aCheck[CHECK_ACTION_RESULT])
    bx_chat_json(array('error' => 'denied', 'message' => strip_tags($aCheck[CHECK_ACTION_MESSAGE])));

$oChat = new BxChatHtml5();
$sAction = isset($_POST['action']) ? $_POST['action'] : '';
$iRoom = isset($_POST['room']) ? (int)$_POST['room'] : 0;

switch ($sAction) {
    case 'rooms':
        bx_chat_json(array('rooms' => $oChat->getRooms()));
        break;

    case 'join':
        bx_chat_json($oChat->joinRoom($iRoom, isset($_POST['password']) ? $_POST['password'] : ''));
        break;

    case 'poll':
        bx_chat_json($oChat->getUpdates($iRoom, isset($_POST['last']) ? (int)$_POST['last'] : 0));
        break;

    case 'send':
        bx_chat_json($oChat->sendMessage($iRoom, isset($_POST['text']) ? $_POST['text'] : ''));
        break;

    case 'leave':
        bx_chat_json($oChat->leaveRoom($iRoom));
        break;

    default:
        bx_chat_json(array('error' => 'action'));
}
