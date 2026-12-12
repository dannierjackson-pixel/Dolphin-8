<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/payment/classes/BxPmtDetails.php');

class BxPfwDetails extends BxPmtDetails
{
    /*
     * Constructor.
     */
    function __construct(&$oDb, &$oConfig)
    {
    	parent::__construct($oDb, $oConfig);
    }
}
