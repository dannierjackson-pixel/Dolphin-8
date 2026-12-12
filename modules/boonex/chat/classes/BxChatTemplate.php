<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolModuleTemplate');

class BxChatTemplate extends BxDolModuleTemplate
{
    /**
     * Constructor
     */
    function __construct(&$oConfig, &$oDb)
    {
        parent::__construct($oConfig, $oDb);
    }

    /**
     * HTML5 chat page. The old Flash app is not used.
     */
    function displayChat()
    {
        require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolForm.php');
        $oForm = new BxDolForm(array());
        $sToken = 'on' == $GLOBALS['MySQL']->getParam('sys_security_form_token_enable') ? (string)$oForm->genCsrfToken(true) : '';

        // Load the files directly with a version tag. The compiled CSS/JS files keep
        // their URL when the content changes, so browsers would show an old copy.
        $sHomePath = $this->_oConfig->getHomePath();
        $sHomeUrl = $this->_oConfig->getHomeUrl();
        $sCss = $sHomeUrl . 'templates/base/css/chat.css?v=' . (int)@filemtime($sHomePath . 'templates/base/css/chat.css');
        $sJs = $sHomeUrl . 'js/chat.js?v=' . (int)@filemtime($sHomePath . 'js/chat.js');

        return $this->parseHtmlByName('chat.html', array(
            'url' => BX_DOL_URL_ROOT . 'modules/?r=chat/ajax',
            'token' => $sToken,
            'profile' => (int)getLoggedId(),
            'css' => $sCss,
            'js' => $sJs,
        ));
    }
}
