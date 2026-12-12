<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolConfig');

require_once( BX_DIRECTORY_PATH_INC . 'membership_levels.inc.php' );

class BxPageACConfig extends BxDolConfig
{
    /**
     * Constructor
     */
    var $_aMemberships;
    function __construct($aModule)
    {
        parent::__construct($aModule);
        $this->_aMemberships = getMemberships();
    }
}
