<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolTwigTemplate.php');

class BxCreatorTemplate extends BxDolTwigTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        parent::__construct($oConfig, $oDb);
    }

    /**
     * Show a normal site page with the given title and content.
     */
    function defaultPage($sTitle, $sContent, $iPageIndex = 7)
    {
        global $_page, $_page_cont;

        $_page['name_index'] = (int)$iPageIndex;
        $_page['header'] = $sTitle ? $sTitle : $GLOBALS['site']['title'];
        $_page['header_text'] = $sTitle;

        $_page_cont[$_page['name_index']]['page_main_code'] = $sContent;

        PageCode();
    }
}
