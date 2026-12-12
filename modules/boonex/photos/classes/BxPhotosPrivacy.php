<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolPrivacy');

class BxPhotosPrivacy extends BxDolPrivacy
{
    /**
     * Constructor
     */
    function __construct($sTable = 'bx_photos_main', $sId = 'ID', $sOwner = 'Owner')
    {
        parent::__construct($sTable, $sId, $sOwner);
    }

    function getFieldAction($sAction)
    {
        return 'Allow' . str_replace(' ', '', ucwords(str_replace('_', ' ', $sAction)));
    }
}
