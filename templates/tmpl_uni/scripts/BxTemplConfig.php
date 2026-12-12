<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once( BX_DIRECTORY_PATH_BASE . 'scripts/BxBaseConfig.php' );

/***
 template variables
***/

// path to the images used in the template
$site['images']	= $site['url'] . "templates/tmpl_{$GLOBALS['tmpl']}/images/";
$site['zodiac']	= $site['url'] . "templates/base/images/zodiac/";
$site['icons']	= $site['images'] . "icons/";
$site['css_dir']= "templates/tmpl_{$GLOBALS['tmpl']}/css/";

class BxTemplConfig extends BxBaseConfig
{
    function __construct($site)
    {
        parent::__construct($site);

		/**
		 * Phone layout: responsive header, phone menu and page block styles.
		 */
		$GLOBALS['oSysTemplate']->addCssSystem(array(
			'general_phone.css',
			'top_menu_phone.css',
			'alt_uni_phone.css'
		));
    }
}
