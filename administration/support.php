<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once( '../inc/header.inc.php' );

$GLOBALS['iAdminPage'] = 1;

require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'admin_design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'admin.inc.php' );

$logged['admin'] = member_auth(1, true, true);

$iNameIndex = 9;

$sPageTitle = _t('_adm_page_cpt_support');

$sContent = $GLOBALS['oAdmTemplate']->parseHtmlByName('support.html', array(
    'pdf_url' => htmlspecialchars_adv(BX_DOL_URL_ROOT . 'support.pdf'),
));

$_page_cont[$iNameIndex]['page_main_code'] = DesignBoxAdmin($sPageTitle, $sContent, '', '', 11);

$_page = array(
    'name_index' => $iNameIndex,
    'header' => $sPageTitle,
    'header_text' => $sPageTitle,
    'css_name' => array('support.css'),
);

PageCodeAdmin();
