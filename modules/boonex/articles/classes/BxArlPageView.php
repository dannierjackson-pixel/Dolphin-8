<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolTextPageView');

class BxArlPageView extends BxDolTextPageView
{
    function __construct($sName, &$oObject)
    {
        parent::__construct('articles_single', $sName, $oObject);
    }
}
