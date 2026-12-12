<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once( BX_DIRECTORY_PATH_CLASSES . 'BxDolRequest.php' );
if(empty($aRequest[0]) || $aRequest[0] == 'index' || $aRequest[0] == 'admin')
    BxDolRequest::processAsFile($aModule, $aRequest);
else
    echo BxDolRequest::processAsAction($aModule, $aRequest);
