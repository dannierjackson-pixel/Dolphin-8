<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolAlerts.php');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/html5av/classes/BxVideoCommentsMedia.php');

class BxDolVideoDeleteResponse extends BxDolAlertsResponse
{
    function response ($oAlert)
    {
        if ('commentRemoved' != $oAlert->sAction)
            return;

        $iCommentId = isset($oAlert->aExtras['comment_id']) ? (int)$oAlert->aExtras['comment_id'] : 0;
        if (!$iCommentId)
            return;

        $oDb = BxDolDb::getInstance();
        $aFiles = $oDb->getAll("SELECT `ID` FROM `RayVideo_commentsFiles` WHERE `Description` = ?", array((string)$iCommentId));
        foreach ($aFiles as $aFile) {
            BxVideoCommentsMedia::deleteCmtsFiles($aFile['ID']);
            $oDb->query("DELETE FROM `RayVideo_commentsFiles` WHERE `ID` = ?", array((int)$aFile['ID']));
        }
    }
}
