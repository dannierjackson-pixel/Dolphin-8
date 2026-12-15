<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

class BxBoardModule extends BxDolModule
{
    /**
     * Constructor
     */
    function __construct($aModule)
    {
        parent::__construct($aModule);

        //--- Define Membership Actions ---//
        $aActions = $this->_oDb->getMembershipActions();
        foreach($aActions as $aAction) {
            $sName = 'ACTION_ID_' . strtoupper(str_replace(' ', '_', $aAction['name']));
            if(!defined($sName))
                define($sName, $aAction['id']);
        }
    }
    function getContent($iId, $iSavedId = 0)
    {
        // The old whiteboard used the Flash server. Dolphin 8 removed that server.
        return DesignBoxContent(_t('_board_box_caption'), MsgBox('Whiteboard is not available in Dolphin 8. The old Flash server is removed.'), 11);
    }
}
