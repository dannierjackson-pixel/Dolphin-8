<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

class BxPollResponse extends BxDolAlertsResponse
{
    function response($o)
    {
        if($o->sUnit == 'profile') {
            switch($o->sAction) {
                case 'delete':
                    $oPoll = BxDolModule::getInstance('BxPollModule');

                    $aPolls = $oPoll->_oDb->getAllPolls(null, $o->iObject);
                    foreach($aPolls as $aPoll)
                        $oPoll->deletePoll($aPoll['id_poll']);
                    break;
            }
        }
    }
}
