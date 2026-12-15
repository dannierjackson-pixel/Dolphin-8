<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once( '../inc/header.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'admin_design.inc.php' );

$logged['admin'] = member_auth( 1, true, true );

$iNameIndex = 0;
$_page = array(
    'name_index' => $iNameIndex,
    'css_name' => array(),
    'js_name' => array(),
    'header' => _t('_adm_page_cpt_fapps'),
    'header_text' => _t('_adm_box_cpt_fapps')
);
//--- The old Flash server is not part of Dolphin 8.
$_page_cont[$iNameIndex]['page_main_code'] = MsgBox('Flash Apps are not available in Dolphin 8. The old Flash server is removed.');

PageCodeAdmin();
