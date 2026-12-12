<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */
if( isset($_REQUEST['gConf']) ) die; // globals hack prevention

$gConf['dir']['xsl'] = $gConf['dir']['layouts'] . 'base/xsl/';	// xsl dir

$gConf['url']['icon'] = $gConf['url']['layouts'] . 'base/icons/';	// icons url
$gConf['url']['img'] = $gConf['url']['layouts'] . 'base/img/';	// img url
$gConf['url']['css'] = $gConf['url']['layouts']  . 'base/css/';	// css url
$gConf['url']['xsl'] = $gConf['url']['layouts'] . 'base/xsl/';	// xsl url
