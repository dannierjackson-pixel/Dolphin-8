<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolFilesRate');

require_once('BxSoundsSearch.php');

class BxSoundsRate extends BxDolFilesRate
{
    function __construct()
    {
        $oMedia = new BxSoundsSearch();
        parent::__construct('bx_sounds', $oMedia);
    }

    function getRateFile(&$aData)
    {
        return $this->oMedia->oTemplate->getFileConcept($aData[0]['id']);
    }
}
