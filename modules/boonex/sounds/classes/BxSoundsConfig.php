<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolFilesConfig.php');
if(!defined("TEMP_FILE_NAME")) define("TEMP_FILE_NAME", "_temp");
if(!defined("MP3_EXTENSION")) define("MP3_EXTENSION", ".mp3");
if(!defined("SCREENSHOT_EXT")) define("SCREENSHOT_EXT", ".jpg");
if(!defined("STATUS_APPROVED")) define("STATUS_APPROVED", "approved");
if(!defined("STATUS_DISAPPROVED")) define("STATUS_DISAPPROVED", "disapproved");
if(!defined("STATUS_PENDING")) define("STATUS_PENDING", "pending");
if(!defined("STATUS_PROCESSING")) define("STATUS_PROCESSING", "processing");
if(!defined("STATUS_FAILED")) define("STATUS_FAILED", "failed");

class BxSoundsConfig extends BxDolFilesConfig
{
    /**
     * Constructor
     */
    function __construct (&$aModule)
    {
        parent::__construct($aModule);

        // only image files can added/removed here, changing list of sound files requires source code modification
        // image files support square resizing, just specify 'square' => true
        $this->aFilesConfig = array (
        	'browse' => array('postfix' => SCREENSHOT_EXT, 'fallback' => 'default.png', 'image' => true, 'w' => 240, 'h' => 240, 'square' => true),
        	'browse2x' => array('postfix' => '-2x' . SCREENSHOT_EXT, 'fallback' => 'default.png', 'image' => true, 'w' => 480, 'h' => 480, 'square' => true),
            'file' => array('postfix' => MP3_EXTENSION),
        );

        $this->aGlParams = array(
            'mode_top_index' => 'bx_sounds_mode_index',
            'category_auto_approve' => 'category_auto_activation_bx_sounds',
        );

        $this->initConfig();
    }

    function getFilesPath ()
    {
        return BX_DIRECTORY_PATH_ROOT . 'modules/boonex/sounds/data/files/';
    }

    function getFilesUrl ()
    {
        return BX_DOL_URL_ROOT . 'modules/boonex/sounds/data/files/';
    }
}
