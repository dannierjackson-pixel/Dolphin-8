<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolCron.php');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/html5av/classes/BxVideoCommentsMedia.php');

class BxDolCronVideoComments extends BxDolCron
{
    function processing()
    {
        $oDb = BxDolDb::getInstance();
        $iNow = time();

        // Remove old video comment stream tokens.
        $oDb->query("DELETE FROM `RayVideo_commentsTokens` WHERE `Date` < ?", array($iNow - 86400));

        // Mark stale video comment uploads as failed.
        $oDb->query(
            "UPDATE `RayVideo_commentsFiles` SET `Date` = ?, `Status` = ? WHERE `Status` = ? AND `Date` < ?",
            array($iNow, 'failed', 'processing', $iNow - 86400)
        );
    }
}
