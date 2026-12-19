<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 *
 * Based on FM Client Ad Server (Family Market CMS).
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModuleDb.php');

class BxFmadserverDb extends BxDolModuleDb
{
    function __construct($oConfig = null)
    {
        parent::__construct($oConfig);
    }

    /**
     * Return the shared Dolphin PDO connection.
     *
     * @return PDO
     */
    function getPdo()
    {
        return $GLOBALS['MySQL']->getLink();
    }
}
