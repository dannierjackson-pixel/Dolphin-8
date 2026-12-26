<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once( BX_DIRECTORY_PATH_CLASSES . 'BxDolRequest.php' );

if (empty($aRequest) || (1 == count($aRequest) && '' === $aRequest[0])) {
    $sQuery = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = rtrim(parse_url(BX_DOL_URL_ROOT, PHP_URL_PATH), '/') . '/forum/' . $sQuery;
}

BxDolRequest::processAsFile($aModule, $aRequest);
