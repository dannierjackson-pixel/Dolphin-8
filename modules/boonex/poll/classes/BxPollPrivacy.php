<?php

    /**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

    bx_import('BxDolPrivacy');

    class BxPollPrivacy extends BxDolPrivacy
    {
        /**
         * Class constructor;
         */
        function __construct(&$oModule)
        {
            parent::__construct($oModule -> _oDb -> sTablePrefix . 'data', 'id_poll', 'id_profile');
        }
    }
