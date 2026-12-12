<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxBaseMenu');

/**
* @see BxBaseMenu;
*/
class BxTemplMenu extends BxBaseMenu
{
    /**
    * Class constructor;
    */
    function __construct()
    {
        parent::__construct();
    }

    /**
     * The profile cover shows the same links.
     * Do not show the second menu under the header on profile pages.
     */
    function genSubMenus()
    {
        $iTop = (int)$this->aMenuInfo['currentTop'];
        if (isset($this->aTopMenu[$iTop]) && in_array($this->aTopMenu[$iTop]['Caption'], array('{profileNick}', '{memberNick}')))
            return '';

        return parent::genSubMenus();
    }
}

// Creating template navigation menu class instance
$oTopMenu = new BxTemplMenu();
