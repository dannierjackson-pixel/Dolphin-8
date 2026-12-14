<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolPageView.php');

/**
 * The page view of one business page or one band page.
 * The admin can add blocks to it in the Page Builder.
 * The main part of the page is a block too, so the admin can move it.
 */
class BxPagesPageView extends BxDolPageView
{
    var $_sContent = '';

    /**
     * Constructor.
     * @param string $sPageName page name in the Page Builder
     * @param string $sContent  the header and the text of the page
     */
    function __construct($sPageName, $sContent)
    {
        $this->_sContent = $sContent;

        parent::__construct($sPageName);
    }

    /**
     * The main block of the page.
     */
    function getBlockCode_Content($iBlockID = 0, $sContent = '')
    {
        return $this->_sContent;
    }
}
