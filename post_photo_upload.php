<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Upload one picture from the text editor (Post and Blog).
 * The editor sends the file, and gets the web address of the saved picture back as JSON.
 */

require_once( 'inc/header.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'profiles.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'utils.inc.php' );

check_logged();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

/**
 * Send the answer and stop.
 */
function bxPostPhotoAnswer ($aResult, $iCode = 200)
{
    http_response_code((int)$iCode);
    echo json_encode($aResult);
    exit;
}

if (empty($_FILES['file']) || !is_array($_FILES['file']) || !isset($_FILES['file']['tmp_name']))
    bxPostPhotoAnswer(array('error' => strip_tags(_t('_sys_txt_upload_failed'))), 400);

if ((int)$_FILES['file']['error'] !== UPLOAD_ERR_OK)
    bxPostPhotoAnswer(array('error' => strip_tags(_t('_sys_txt_upload_failed'))), 400);

bx_import('BxDolPostPhotos');

//--- The admin edits a page of another member. The picture belongs to that member.
$iOwner = getLoggedId();
$iOwnerGiven = (int)bx_get('owner');
if ($iOwnerGiven && isAdmin() && getUsername($iOwnerGiven))
    $iOwner = $iOwnerGiven;

try {
    $aResult = BxDolPostPhotos::add($_FILES['file']['tmp_name'], $iOwner);
} catch (Throwable $e) {
    bxPostPhotoAnswer(array('error' => strip_tags(_t('_sys_txt_upload_failed'))), 400);
}

if (!empty($aResult['error']))
    bxPostPhotoAnswer(array('error' => strip_tags($aResult['error'])), 400);

if (empty($aResult['url']))
    bxPostPhotoAnswer(array('error' => strip_tags(_t('_sys_txt_upload_failed'))), 400);

bxPostPhotoAnswer(array(
    'location' => $aResult['url'],
    'title'    => $aResult['name'],
));
