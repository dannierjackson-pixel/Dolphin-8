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
require_once( BX_DIRECTORY_PATH_INC . 'admin.inc.php' );

bx_import('BxDolInstallerUi');
bx_import('BxDolFtp');

$logged['admin'] = member_auth(1, true, true);

//--- Check actions ---//
$aEnabledTemplateAction = array(
	'upload' => 1,
	'delete' => 1, 
	'change_default' => 1,
	'download' => 1,
	'restore' => 1,
);
$oZ = new BxDolAlerts('system', 'admin_templates_actions', 0, 0, array(
	'actions' => &$aEnabledTemplateAction
));
$oZ->alert();

/**
 * The Sky theme comes with Dolphin 8. It stays in the list and can not be deleted.
 */
function _isTemplateLocked($sKey)
{
    $aLockedTemplates = array('sky');
    return in_array($sKey, $aLockedTemplates, true);
}

/**
 * Put one theme folder into a zip file.
 */
function _zipTemplateDir($sDir, $sZipFile, $sInnerDir)
{
    if (!class_exists('ZipArchive'))
        return false;

    $oZip = new ZipArchive();
    if (true !== $oZip->open($sZipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE))
        return false;

    $sDir = rtrim(str_replace('\\', '/', $sDir), '/') . '/';
    $oFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sDir, FilesystemIterator::SKIP_DOTS));
    foreach ($oFiles as $oFile) {
        if ($oFile->isDir())
            continue;
        $sPath = str_replace('\\', '/', $oFile->getPathname());
        $oZip->addFile($sPath, rtrim($sInnerDir, '/') . '/' . substr($sPath, strlen($sDir)));
    }

    return $oZip->close();
}

/**
 * Clear cached pages and the combined CSS and JS files.
 */
function _clearTemplateCache()
{
    foreach (array(BX_DIRECTORY_PATH_ROOT . 'cache', BX_DIRECTORY_PATH_ROOT . 'cache_public') as $sDir) {
        if (!is_dir($sDir))
            continue;
        $oFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($oFiles as $oFile) {
            if ($oFile->isFile())
                @unlink($oFile->getPathname());
        }
    }
}

/**
 * Give the theme folder as a zip download, to work on it offline.
 */
function _downloadTemplate($sKey)
{
    $sKey = preg_replace('/[^a-z0-9_\-]/i', '', (string)$sKey);
    $sDir = BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_' . $sKey;

    if (!$sKey || !is_dir($sDir))
        return;

    $sTmp = BX_DIRECTORY_PATH_ROOT . 'cache/tmpl_' . $sKey . '.zip';
    if (!_zipTemplateDir($sDir, $sTmp, 'tmpl_' . $sKey) || !file_exists($sTmp))
        return;

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="tmpl_' . $sKey . '.zip"');
    header('Content-Length: ' . filesize($sTmp));
    readfile($sTmp);
    @unlink($sTmp);
    exit;
}

/**
 * Put the Sky theme back from templates/tmpl_sky_restore.zip.
 * The theme that is in use now is saved first.
 */
function _restoreSkyTheme()
{
    $sZip = BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_sky_restore.zip';

    if (!class_exists('ZipArchive'))
        return _t('_adm_err_theme_no_zip_lib');
    if (!file_exists($sZip))
        return _t('_adm_err_theme_no_zip');

    $oZip = new ZipArchive();
    if (true !== $oZip->open($sZip))
        return _t('_adm_err_theme_no_zip');

    for ($i = 0; $i < $oZip->numFiles; $i++) {
        $sName = str_replace('\\', '/', $oZip->getNameIndex($i));
        if (strpos($sName, 'tmpl_sky/') !== 0) {
            $oZip->close();
            return _t('_adm_err_theme_zip_content');
        }
    }

    $sBackup = BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_sky_backup_' . date('Ymd-His') . '.zip';
    _zipTemplateDir(BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_sky', $sBackup, 'tmpl_sky');

    $bExtract = $oZip->extractTo(BX_DIRECTORY_PATH_ROOT . 'templates/');
    $oZip->close();

    if (!$bExtract)
        return _t('_adm_err_theme_restore_failed');

    _clearTemplateCache();

    return _t('_adm_txt_theme_restored');
}

if (isset($_GET['download']) && isset($aEnabledTemplateAction['download']))
    _downloadTemplate($_GET['download']);

$sResult = '';
if (isset($_POST['restore_sky']) && isset($aEnabledTemplateAction['restore'])) {
    $sResult = _restoreSkyTheme();
} elseif ($_POST['set_default'] && file_exists(BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_' . $_POST['set_default']) && isset($aEnabledTemplateAction['change_default'])) {
    setParam('template', $_POST['set_default']);
} elseif ($_POST['del_template'] && $_POST['del_template'] != 'uni' && file_exists(BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_' . $_POST['del_template']) && isset($aEnabledTemplateAction['delete']) && _isTemplateLocked($_POST['del_template'])) {
    $sResult = _t('_adm_err_template_locked');
} elseif ($_POST['del_template'] && $_POST['del_template'] != 'uni' && file_exists(BX_DIRECTORY_PATH_ROOT . 'templates/tmpl_' . $_POST['del_template']) && isset($aEnabledTemplateAction['delete'])) {
    $oInstallerUi = new BxDolInstallerUi();
    $sResult = $oInstallerUi->actionDelete(array('tmpl_' . $_POST['del_template']), 'template');
    $sResult = _t($sResult);
}

$aPages = array (
    'templates' => array (
        'title' => _t('_adm_txt_list'),
        'url' => BX_DOL_URL_ADMIN . 'templates.php?mode=templates',
        'func' => 'PageCodeTemplates',
        'func_params' => array($sResult),
    ),
    'add' => array (
        'title' => _t('_add'),
        'url' => BX_DOL_URL_ADMIN . 'templates.php?mode=add',
        'func' => 'PageCodeAdd',
        'func_params' => array(),
    ),
    'settings' => array (
        'title' => _t('_Settings'),
        'url' => BX_DOL_URL_ADMIN . 'templates.php?mode=settings',
        'func' => 'PageCodeSettings',
        'func_params' => array(),
    ),
    'guide' => array (
        'title' => _t('_adm_txt_theme_guide'),
        'url' => BX_DOL_URL_ADMIN . 'templates.php?mode=guide',
        'func' => 'PageCodeThemeGuide',
        'func_params' => array(),
    ),
);

if (!isset($_GET['mode']) || !isset($aPages[$_GET['mode']]))
    $sMode = 'templates';
else
    $sMode = $_GET['mode'];

$aTopItems = array();
foreach ($aPages as $k => $r)
    $aTopItems['dbmenu_' . $k] = array(
        'href' => $r['url'],
        'title' => $r['title'],
        'active' => $k == $sMode ? 1 : 0
    );

$oZ = new BxDolAlerts('system', 'admin_templates_tabs', 0, 0, array(
	'items' => &$aTopItems,
));
$oZ->alert();

$iNameIndex = 9;
$sPageTitle = _t('_adm_txt_templates');
$_page_cont[$iNameIndex]['page_main_code'] = call_user_func($aPages[$sMode]['func'], $aPages[$sMode]['func_params'][0], $aPages[$sMode]['func_params'][1]);

$_page = array(
    'name_index' => $iNameIndex,
    'header' => $sPageTitle,
    'header_text' => $sPageTitle,
    'css_name' => array('templates.css'),
);

PageCodeAdmin();

function PageCodeTemplates($sResult)
{
    $a = get_templates_array(true);

    $aTemplates = array ();
    foreach ($a as $k => $r) {
        $aTemplates[] = array(
            'key' => $k,
            'name' => htmlspecialchars_adv($r['name']),
            'ver' => '8.0',
            'vendor' => 'Dolphin',
            'desc' => $r['desc'],
            'download_url' => BX_DOL_URL_ADMIN . 'templates.php?mode=templates&download=' . $k,
            'bx_if:preview' => array (
                'condition' => (bool)$r['preview'],
                'content' => array ('img' => $r['preview']),
            ),
            'bx_if:no_preview' => array (
                'condition' => !$r['preview'],
                'content' => array (),
            ),
            'bx_if:default' => array (
                'condition' => $k == getParam('template'),
                'content' => array (),
            ),
            'bx_if:make_default' => array (
                'condition' => $k != getParam('template'),
                'content' => array ('key' => $k),
            ),
            'bx_if:delete' => array (
                'condition' => $k != getParam('template') && $k != 'uni' && $k != 'alt' && !_isTemplateLocked($k),
                'content' => array ('key' => $k),
            ),
            'bx_if:locked' => array (
                'condition' => _isTemplateLocked($k),
                'content' => array (),
            ),
        );
    }

    $s  = $sResult ? MsgBox($sResult, 10) : '';
    $s .= $GLOBALS['oAdmTemplate']->parseHtmlByName('templates.html', array(
        'bx_repeat:templates' => $aTemplates,
        'restore_title' => _t('_adm_txt_template_restore'),
        'restore_help' => _t('_adm_txt_template_restore_help'),
    ));

    $sCode =  DesignBoxAdmin ($GLOBALS['sPageTitle'], $s, $GLOBALS['aTopItems'], '', 11);

    $GLOBALS['oAdmTemplate']->addJsTranslation(array('_Are_you_sure'));

    return $sCode;
}

function PageCodeAdd()
{
    $oInstallerUi = new BxDolInstallerUi();

    $sResult = '';
    if (isset($_POST['submit_upload']) && isset($_FILES['module']) && !empty($_FILES['module']['tmp_name']) && isset($GLOBALS['aEnabledTemplateAction']['upload']))
		$sResult = $oInstallerUi->actionUpload('template', $_FILES['module'], $_POST);

    $sContent = $oInstallerUi->getUploader($sResult, '_Template', true, $GLOBALS['aPages']['add']['url']);

    $sContent = '<div class="bx-def-margin-sec">' . _t('_adm_txt_theme_guide_rules') . '</div>'
        . '<div class="bx-def-margin-sec"><a href="' . $GLOBALS['aPages']['guide']['url'] . '">' . _t('_adm_txt_theme_guide_open') . '</a></div>'
        . $sContent;

    $sContent = DesignBoxAdmin($GLOBALS['sPageTitle'], $sContent, $GLOBALS['aTopItems'], '', 11);

	$oZ = new BxDolAlerts('system', 'admin_templates_blocks_add', 0, 0, array(
		'title' => &$GLOBALS['sPageTitle'],
		'code' => &$sContent,
	));
    $oZ->alert();

    return $sContent;
}

function PageCodeSettings()
{
    bx_import('BxDolAdminSettings');
    $oSettings = new BxDolAdminSettings(13);

    $sResults = false;
    if (isset($_POST['save']) && isset($_POST['cat']))
        $sResult = $oSettings->saveChanges($_POST);

    $s = $sResult . _getBackgroundForm() . $oSettings->getForm();

    return DesignBoxAdmin($GLOBALS['sPageTitle'], $s, $GLOBALS['aTopItems'], '', 11);
}

/**
 * Show the theme guide text on an admin page, open from the Add page.
 */
function PageCodeThemeGuide()
{
    $sFile = BX_DIRECTORY_PATH_ROOT . 'templates/How to make a theme.txt';
    $sText = file_exists($sFile) ? file_get_contents($sFile) : _t('_adm_err_theme_guide_missing');

    $s = '<div class="bx-def-padding-sec" style="background:#ffffff;border:1px solid #dddddd;">'
        . '<pre style="white-space:pre-wrap;word-wrap:break-word;font-size:12px;line-height:1.45;margin:0;">'
        . htmlspecialchars_adv($sText)
        . '</pre></div>';

    return DesignBoxAdmin(_t('_adm_txt_theme_guide'), $s, $GLOBALS['aTopItems'], '', 11);
}

/**
 * Upload a page background picture and pick how it fits the page.
 * A profile can still set its own background picture.
 */
function _getBackgroundForm()
{
    $sResult = '';
    $sImage = trim((string)getParam('theme_body_background_image'));
    $sMode = trim((string)getParam('theme_body_background_mode'));
    $sTheme = trim((string)getParam('theme_css_template'));
    $aTemplates = get_templates_array();

    // A wrong or empty name stops the theme fields. Put the Sky theme back and
    // store it, so the page reads the same next time.
    if (!$sTheme || !isset($aTemplates[$sTheme])) {
        $sTheme = isset($aTemplates['sky']) ? 'sky' : key($aTemplates);
        if ($sTheme)
            setParam('theme_css_template', $sTheme);
    }

    if (isset($_POST['save_background'])) {
        $aModes = array('tile', 'full', 'center');
        $sNewMode = isset($_POST['background_mode']) && in_array($_POST['background_mode'], $aModes) ? $_POST['background_mode'] : 'tile';
        $sNewTheme = isset($_POST['background_theme']) && isset($aTemplates[$_POST['background_theme']]) ? $_POST['background_theme'] : $sTheme;

        if (isset($_FILES['background_image']) && is_uploaded_file($_FILES['background_image']['tmp_name'])) {
            $sExt = strtolower(pathinfo($_FILES['background_image']['name'], PATHINFO_EXTENSION));
            if (in_array($sExt, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                $sDir = BX_DIRECTORY_PATH_ROOT . 'templates/base/images/';
                $sName = 'theme-bg-' . date('Ymd-His') . '.' . $sExt;
                if (move_uploaded_file($_FILES['background_image']['tmp_name'], $sDir . $sName)) {
                    if (0 === strpos($sImage, 'templates/base/images/theme-bg-') && file_exists(BX_DIRECTORY_PATH_ROOT . $sImage))
                        @unlink(BX_DIRECTORY_PATH_ROOT . $sImage);
                    $sImage = 'templates/base/images/' . $sName;
                }
            } else {
                @unlink($_FILES['background_image']['tmp_name']);
                $sResult = _t('_adm_err_background_type');
            }
        }

        if (isset($_POST['remove_background']) && $sImage) {
            if (0 === strpos($sImage, 'templates/base/images/theme-bg-') && file_exists(BX_DIRECTORY_PATH_ROOT . $sImage))
                @unlink(BX_DIRECTORY_PATH_ROOT . $sImage);
            $sImage = '';
        }

        setParam('theme_body_background_image', $sImage);
        setParam('theme_body_background_mode', $sNewMode);
        setParam('theme_css_template', $sNewTheme);
        $sMode = $sNewMode;
        $sTheme = $sNewTheme;

        if (!$sResult)
            $sResult = _t('_adm_txt_background_saved');
    }

    $sPreview = '';
    if ($sImage) {
        $sUrl = (0 === strpos($sImage, 'http://') || 0 === strpos($sImage, 'https://')) ? $sImage : BX_DOL_URL_ROOT . $sImage;
        $sPreview = '<div class="bx-def-margin-sec"><img src="' . htmlspecialchars_adv($sUrl) . '" style="max-width:320px;max-height:180px;" alt="" /></div>';
    }

    $aModeNames = array(
        'tile' => _t('_adm_txt_background_tile'),
        'full' => _t('_adm_txt_background_full'),
        'center' => _t('_adm_txt_background_center'),
    );
    $sOptions = '';
    foreach ($aModeNames as $sKey => $sName) {
        if (!$sMode)
            $sMode = 'tile';
        $sOptions .= '<option value="' . $sKey . '"' . ($sMode == $sKey ? ' selected="selected"' : '') . '>' . $sName . '</option>';
    }

    $sThemeOptions = '';
    foreach ($aTemplates as $sKey => $sName)
        $sThemeOptions .= '<option value="' . htmlspecialchars_adv($sKey) . '"' . ($sTheme == $sKey ? ' selected="selected"' : '') . '>'
            . htmlspecialchars_adv($sName) . ' (' . htmlspecialchars_adv($sKey) . ')</option>';

    $s = '<form method="post" enctype="multipart/form-data" action="' . BX_DOL_URL_ADMIN . 'templates.php?mode=settings">'
        . '<input type="hidden" name="save_background" value="1" />'
        . '<div class="bx-def-font-h2 bx-def-margin-top">' . _t('_adm_txt_background') . '</div>'
        . '<div class="bx-def-font-grayed bx-def-margin-sec-top">' . _t('_adm_txt_background_help') . '</div>'
        . $sPreview
        . '<div class="bx-def-margin-sec"><label>' . _t('_adm_txt_background_theme')
        . '<br /><select name="background_theme">' . $sThemeOptions . '</select></label>'
        . '<div class="bx-def-font-grayed">' . _t('_adm_txt_background_theme_help') . '</div></div>'
        . '<div class="bx-def-margin-sec"><label>' . _t('_adm_txt_background_image')
        . '<br /><input type="file" name="background_image" accept="image/*" /></label></div>'
        . '<div class="bx-def-margin-sec"><label>' . _t('_adm_txt_background_mode')
        . '<br /><select name="background_mode">' . $sOptions . '</select></label></div>';

    if ($sImage) {
        $s .= '<div class="bx-def-margin-sec"><label><input type="checkbox" name="remove_background" value="1" /> '
            . _t('_adm_txt_background_remove') . '</label></div>';
    }

    $s .= '<div class="bx-def-margin-sec"><input type="submit" value="' . _t('_Save') . '" class="bx-btn" /></div></form>';

    return ($sResult ? MsgBox($sResult) : '') . $s;
}
