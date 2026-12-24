<?php
// One-time helper: add or fix the Template settings text. Safe to run again.
// Run from the site root, then delete this file.

require_once('inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'languages.inc.php');

try {
    $oDb = $GLOBALS['MySQL'];

    $aRow = $oDb->getRow("SELECT `Name` FROM `sys_options` WHERE `Name` = 'theme_css_template'");
    if (empty($aRow)) {
        $oDb->query("INSERT INTO `sys_options`
            (`Name`, `VALUE`, `kateg`, `desc`, `Type`, `check`, `err_text`, `order_in_kateg`)
            SELECT 'theme_css_template', 'sky',
            (SELECT `ID` FROM `sys_options_cats` WHERE `name` = 'Template' LIMIT 1),
            'Theme that the theme fields and the page background belong to (folder name without tmpl_)',
            'text', '', '', 85
            FROM DUAL");
        echo "option added\n";
    } else {
        echo "option exists\n";
    }

    $aKeys = array(
        '_adm_txt_background_theme' => 'Theme',
        '_adm_txt_background_theme_help' => 'The picture and the theme fields show only while this theme is in use.',
        '_adm_txt_background_help' => 'These fields work for the Sky theme only. Other themes keep their own CSS. A profile can still set its own picture on its profile page.',
    );

    foreach ($aKeys as $sKey => $sValue) {
        $aKey = $oDb->getRow("SELECT `ID` FROM `sys_localization_keys` WHERE `Key` = '" . $sKey . "'");
        if (empty($aKey))
            echo $sKey . ': ' . var_export(addStringToLanguage($sKey, $sValue, 1, 1), true) . "\n";
        else
            echo $sKey . ': ' . var_export(updateStringInLanguage($sKey, $sValue, 1), true) . "\n";
    }

    compileLanguage(1);

    echo "theme scope done\n";
} catch (Throwable $e) {
    echo 'THROWN: ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n";
}
