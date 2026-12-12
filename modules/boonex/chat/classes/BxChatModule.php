<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

class BxChatModule extends BxDolModule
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
    function getContent($iId)
    {
        if (!isLogged())
            return DesignBoxContent(_t('_chat_box_caption'), MsgBox('Please <a href="' . BX_DOL_URL_ROOT . 'member.php">login</a> to use the chat.'), 11);

        $aResult = checkAction(getLoggedId(), ACTION_ID_USE_CHAT, true);
        if($aResult[CHECK_ACTION_RESULT] != CHECK_ACTION_RESULT_ALLOWED)
            return DesignBoxContent(_t('_chat_box_caption'), MsgBox($aResult[CHECK_ACTION_MESSAGE]), 11);

        return DesignBoxContent(_t('_chat_box_caption'), $this->_oTemplate->displayChat(), 11);
    }
}
