<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

class BxPwaModule extends BxDolModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    function isAdmin()
    {
        return $GLOBALS['logged']['admin'] ? true : false;
    }

    function actionAdministration()
    {
        if (!$this->isAdmin()) {
            $this->_oTemplate->displayAccessDenied();
            return;
        }

        $aSettings = $this->_getSettings();
        $sMessage = '';
        $bError = false;

        if (isset($_POST['save'])) {
            $aInput = $this->_readPosted($aSettings);
            $aResult = $this->_saveSettings($aInput, $aSettings);
            $sMessage = $aResult['message'];
            $bError = empty($aResult['ok']);
            $aSettings = $aResult['settings'];
        }

        $this->_oTemplate->pageStart();
        $this->_oTemplate->addCssAdmin('forms_adv.css');

        $sHtml = '';
        if ($sMessage !== '')
            $sHtml .= '<div style="margin-bottom:14px;">' . MsgBox($sMessage) . '</div>';

        $sHtml .= '<form method="post" action="' . $this->_h($_SERVER['REQUEST_URI']) . '" enctype="multipart/form-data">';
        $sHtml .= '<p>' . $this->_h(_t('_bx_pwa_help')) . '</p>';

        $sHtml .= '<h3 style="margin-top:18px;">' . $this->_h(_t('_bx_pwa_section_app')) . '</h3>';
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_app_name'),
            '<input type="text" name="app_name" maxlength="100" value="' . $this->_h($aSettings['app_name']) . '" style="width:100%;max-width:620px;" />',
            _t('_bx_pwa_app_name_help')
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_short_name'),
            '<input type="text" name="short_name" maxlength="30" value="' . $this->_h($aSettings['short_name']) . '" style="width:100%;max-width:320px;" />',
            _t('_bx_pwa_short_name_help')
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_description'),
            '<textarea name="description" rows="3" style="width:100%;max-width:620px;">' . $this->_h($aSettings['description']) . '</textarea>',
            _t('_bx_pwa_description_help')
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_theme_color'),
            '<input type="color" name="theme_color" value="' . $this->_h($aSettings['theme_color']) . '" />',
            _t('_bx_pwa_theme_color_help')
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_background_color'),
            '<input type="color" name="background_color" value="' . $this->_h($aSettings['background_color']) . '" />',
            _t('_bx_pwa_background_color_help')
        );

        $aDisplayOptions = array(
            'standalone' => '_bx_pwa_display_standalone',
            'fullscreen' => '_bx_pwa_display_fullscreen',
            'minimal-ui' => '_bx_pwa_display_minimal_ui',
            'browser' => '_bx_pwa_display_browser',
        );
        $aOrientationOptions = array(
            'any' => '_bx_pwa_orientation_any',
            'portrait' => '_bx_pwa_orientation_portrait',
            'landscape' => '_bx_pwa_orientation_landscape',
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_display'),
            '<select name="display">' . $this->_selectOptions($aDisplayOptions, $aSettings['display']) . '</select>'
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_orientation'),
            '<select name="orientation">' . $this->_selectOptions($aOrientationOptions, $aSettings['orientation']) . '</select>'
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_start_url'),
            '<input type="text" name="start_url" value="' . $this->_h($aSettings['start_url']) . '" style="width:100%;max-width:720px;" />',
            _t('_bx_pwa_start_url_help')
        );

        $sHtml .= '<h3 style="margin-top:24px;">' . $this->_h(_t('_bx_pwa_section_graphic')) . '</h3>';
        $sHtml .= $this->_renderIconPreview($aSettings);
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_icon'),
            '<input type="file" name="bx_pwa_icon" accept="image/png,image/jpeg,image/webp,image/gif" />',
            _t('_bx_pwa_icon_help') . ' ' . _t('_bx_pwa_icons_note')
        );

        $sHtml .= '<h3 style="margin-top:24px;">' . $this->_h(_t('_bx_pwa_section_offline')) . '</h3>';
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_offline_title'),
            '<input type="text" name="offline_title" maxlength="150" value="' . $this->_h($aSettings['offline_title']) . '" style="width:100%;max-width:520px;" />'
        );
        $sHtml .= $this->_formRow(
            _t('_bx_pwa_offline_content'),
            '<textarea name="offline_content" rows="8" style="width:100%;max-width:720px;">' . $this->_h($aSettings['offline_content']) . '</textarea>',
            _t('_bx_pwa_offline_content_help')
        );

        $sHtml .= '<div class="clearfix" style="margin-top:18px;margin-bottom:50px;"><input type="submit" name="save" value="' . $this->_h(_t('_bx_pwa_btn_save')) . '" class="bx-btn bx-btn-primary" /></div>';
        $sHtml .= '</form>';

        $sPadStart = '<div style="padding-left:20px;padding-right:20px;">';
        echo $this->_oTemplate->adminBlock($sPadStart . $sHtml . '</div>', _t('_bx_pwa_admin_title'));

        $sStatus = $this->_renderStatus($aSettings);
        echo $this->_oTemplate->adminBlock($sPadStart . $sStatus . '</div>', _t('_bx_pwa_status_title'));

        $this->_oTemplate->pageCodeAdmin(_t('_bx_pwa_admin_title'));
    }

    function serviceGetHead()
    {
        if (!$this->_isBuilt())
            return '';

        $aSettings = $this->_getSettings();
        $sRoot = $this->_siteUrl();
        $sVer = rawurlencode((string)$aSettings['version']);
        $s = '<link rel="manifest" href="' . $this->_h($sRoot . 'manifest.json?v=' . $sVer) . '" />' . "\n";
        $s .= '<meta name="theme-color" content="' . $this->_h($aSettings['theme_color']) . '" />' . "\n";
        $s .= '<meta name="mobile-web-app-capable" content="yes" />' . "\n";
        $s .= '<meta name="apple-mobile-web-app-capable" content="yes" />' . "\n";
        $s .= '<meta name="apple-mobile-web-app-status-bar-style" content="default" />' . "\n";
        $s .= '<meta name="apple-mobile-web-app-title" content="' . $this->_h($aSettings['short_name']) . '" />' . "\n";
        $s .= '<link rel="apple-touch-icon" sizes="180x180" href="' . $this->_h($sRoot . 'pwa/icons/icon-180.png?v=' . $sVer) . '" />' . "\n";
        return $s;
    }

    function serviceGetFooter()
    {
        if (!$this->_isBuilt())
            return '';

        $aSettings = $this->_getSettings();
        $sRoot = $this->_siteUrl();
        $sSw = $sRoot . 'sw.js?v=' . rawurlencode((string)$aSettings['version']);
        $s = '<script>' . "\n"
            . '(function () {' . "\n"
            . '  if (!("serviceWorker" in navigator)) return;' . "\n"
            . '  window.addEventListener("load", function () {' . "\n"
            . '    navigator.serviceWorker.register(' . json_encode($sSw, JSON_UNESCAPED_SLASHES) . ', { scope: ' . json_encode($sRoot, JSON_UNESCAPED_SLASHES) . ' }).catch(function () {});' . "\n"
            . '  });' . "\n"
            . '})();' . "\n"
            . '</script>' . "\n";
        return $s;
    }

    function _getDefaults()
    {
        $sSiteTitle = trim((string)getParam('site_title'));
        if ($sSiteTitle === '')
            $sSiteTitle = 'Dolphin 8';
        $sShort = $this->_strLen($sSiteTitle) > 30 ? $this->_subStr($sSiteTitle, 0, 30) : $sSiteTitle;
        return array(
            'app_name' => $sSiteTitle,
            'short_name' => $sShort,
            'description' => trim((string)getParam('site_desc')),
            'theme_color' => '#1f6feb',
            'background_color' => '#ffffff',
            'display' => 'standalone',
            'orientation' => 'any',
            'start_url' => $this->_siteUrl(),
            'offline_title' => _t('_bx_pwa_offline_default_title'),
            'offline_content' => _t('_bx_pwa_offline_default_content'),
            'enabled' => '0',
            'version' => '0',
        );
    }

    function _getSettings()
    {
        $aStored = $this->_oDb->getSettings();
        $aDefaults = $this->_getDefaults();
        $aSettings = array();
        foreach ($aDefaults as $sKey => $sValue)
            $aSettings[$sKey] = isset($aStored[$sKey]) ? $aStored[$sKey] : $sValue;

        if (trim($aSettings['app_name']) === '')
            $aSettings['app_name'] = $aDefaults['app_name'];
        if (trim($aSettings['short_name']) === '')
            $aSettings['short_name'] = $aSettings['app_name'];
        if (trim($aSettings['start_url']) === '')
            $aSettings['start_url'] = $aDefaults['start_url'];

        $sColor = $this->_normalizeHexColor($aSettings['theme_color']);
        $aSettings['theme_color'] = $sColor === false ? $aDefaults['theme_color'] : $sColor;
        $sColor = $this->_normalizeHexColor($aSettings['background_color']);
        $aSettings['background_color'] = $sColor === false ? $aDefaults['background_color'] : $sColor;

        if (!in_array($aSettings['display'], array('standalone', 'fullscreen', 'minimal-ui', 'browser'), true))
            $aSettings['display'] = $aDefaults['display'];
        if (!in_array($aSettings['orientation'], array('any', 'portrait', 'landscape'), true))
            $aSettings['orientation'] = $aDefaults['orientation'];
        if (trim($aSettings['offline_title']) === '')
            $aSettings['offline_title'] = $aDefaults['offline_title'];
        if (trim($aSettings['offline_content']) === '')
            $aSettings['offline_content'] = $aDefaults['offline_content'];

        return $aSettings;
    }

    function _readPosted($aCurrent)
    {
        $aFields = array(
            'app_name' => 'app_name',
            'short_name' => 'short_name',
            'description' => 'description',
            'theme_color' => 'theme_color',
            'background_color' => 'background_color',
            'display' => 'display',
            'orientation' => 'orientation',
            'start_url' => 'start_url',
            'offline_title' => 'offline_title',
            'offline_content' => 'offline_content',
        );
        $aResult = array();
        foreach ($aFields as $sField => $sKey) {
            if (isset($_POST[$sField]))
                $aResult[$sKey] = trim((string)$_POST[$sField]);
            else
                $aResult[$sKey] = $aCurrent[$sKey];
        }
        return $aResult;
    }

    function _saveSettings($aInput, $aOld)
    {
        $aErrors = array();
        $aClean = array();
        $aDisplay = array_merge($aOld, $aInput);

        $sAppName = trim((string)$aInput['app_name']);
        if ($sAppName === '')
            $aErrors[] = _t('_bx_pwa_err_app_name');
        else if ($this->_strLen($sAppName) > 100)
            $aErrors[] = _t('_bx_pwa_err_app_name_long');
        $aClean['app_name'] = $sAppName;

        $sShortName = trim((string)$aInput['short_name']);
        if ($sShortName === '')
            $sShortName = $sAppName;
        if ($this->_strLen($sShortName) > 30)
            $aErrors[] = _t('_bx_pwa_err_short_name');
        $aClean['short_name'] = $sShortName;
        $aClean['description'] = trim((string)$aInput['description']);

        $sTheme = $this->_normalizeHexColor($aInput['theme_color']);
        if ($sTheme === false) {
            $aErrors[] = _t('_bx_pwa_err_color');
            $aClean['theme_color'] = $aOld['theme_color'];
            $aDisplay['theme_color'] = $aOld['theme_color'];
        } else {
            $aClean['theme_color'] = $sTheme;
            $aDisplay['theme_color'] = $sTheme;
        }

        $sBg = $this->_normalizeHexColor($aInput['background_color']);
        if ($sBg === false) {
            $aErrors[] = _t('_bx_pwa_err_color');
            $aClean['background_color'] = $aOld['background_color'];
            $aDisplay['background_color'] = $aOld['background_color'];
        } else {
            $aClean['background_color'] = $sBg;
            $aDisplay['background_color'] = $sBg;
        }

        if (!in_array($aInput['display'], array('standalone', 'fullscreen', 'minimal-ui', 'browser'), true)) {
            $aErrors[] = _t('_bx_pwa_err_display');
            $aClean['display'] = $aOld['display'];
            $aDisplay['display'] = $aOld['display'];
        } else {
            $aClean['display'] = $aInput['display'];
        }

        if (!in_array($aInput['orientation'], array('any', 'portrait', 'landscape'), true)) {
            $aErrors[] = _t('_bx_pwa_err_orientation');
            $aClean['orientation'] = $aOld['orientation'];
            $aDisplay['orientation'] = $aOld['orientation'];
        } else {
            $aClean['orientation'] = $aInput['orientation'];
        }

        $sStartUrl = $this->_normalizeStartUrl($aInput['start_url']);
        if ($sStartUrl === false) {
            $aErrors[] = _t('_bx_pwa_err_start_url');
            $aClean['start_url'] = $aOld['start_url'];
            $aDisplay['start_url'] = $aOld['start_url'];
        } else {
            $aClean['start_url'] = $sStartUrl;
            $aDisplay['start_url'] = $sStartUrl;
        }

        $sOfflineTitle = trim((string)$aInput['offline_title']);
        if ($sOfflineTitle === '')
            $sOfflineTitle = _t('_bx_pwa_offline_default_title');
        $aClean['offline_title'] = $sOfflineTitle;

        $sOfflineContent = trim((string)$aInput['offline_content']);
        if ($sOfflineContent === '')
            $sOfflineContent = _t('_bx_pwa_offline_default_content');
        $aClean['offline_content'] = $this->_sanitizeOfflineHtml($sOfflineContent);

        $sIconSource = '';
        if (isset($_FILES['bx_pwa_icon']) && is_array($_FILES['bx_pwa_icon']) && (int)$_FILES['bx_pwa_icon']['error'] !== UPLOAD_ERR_NO_FILE) {
            $aFile = $_FILES['bx_pwa_icon'];
            if ((int)$aFile['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($aFile['tmp_name']))
                $aErrors[] = _t('_bx_pwa_err_upload');
            else if ((int)$aFile['size'] > 5 * 1024 * 1024)
                $aErrors[] = _t('_bx_pwa_err_icon_size');
            else {
                $mixedIcon = $this->_validateIcon($aFile['tmp_name']);
                if ($mixedIcon !== true)
                    $aErrors[] = $mixedIcon;
                else
                    $sIconSource = $aFile['tmp_name'];
            }
        }

        if (!empty($aErrors)) {
            $aDisplay['offline_content'] = $aClean['offline_content'];
            $aDisplay['offline_title'] = $aClean['offline_title'];
            $aDisplay['short_name'] = $aClean['short_name'];
            $aDisplay['description'] = $aClean['description'];
            $aDisplay['app_name'] = $aClean['app_name'];
            return array('ok' => false, 'message' => implode(' ', $aErrors), 'settings' => $aDisplay);
        }

        $bHasIcon = $this->_iconsExist();
        $bBuild = $bHasIcon || $sIconSource !== '';
        $aSave = array_merge($aClean, array(
            'enabled' => $bBuild ? '1' : '0',
            'version' => $bBuild ? (string)time() : (string)$aOld['version'],
        ));

        if ($bBuild) {
            if ($sIconSource !== '') {
                $mixedBuild = $this->_buildIcons($sIconSource, $aSave['background_color']);
                if ($mixedBuild !== true)
                    return array('ok' => false, 'message' => $mixedBuild, 'settings' => $aDisplay);
            }
            $mixedWrite = $this->_writeManifest($aSave);
            if ($mixedWrite !== true)
                return array('ok' => false, 'message' => $mixedWrite, 'settings' => $aDisplay);
            $mixedWrite = $this->_writeServiceWorker($aSave);
            if ($mixedWrite !== true)
                return array('ok' => false, 'message' => $mixedWrite, 'settings' => $aDisplay);
            $mixedWrite = $this->_writeOfflinePage($aSave);
            if ($mixedWrite !== true)
                return array('ok' => false, 'message' => $mixedWrite, 'settings' => $aDisplay);
        }

        $this->_oDb->saveSettings($aSave);
        $aOut = array_merge($aOld, $aSave);
        return array(
            'ok' => true,
            'message' => $bBuild ? _t('_bx_pwa_msg_saved') : _t('_bx_pwa_msg_saved_no_icon'),
            'settings' => $aOut,
        );
    }

    function _renderIconPreview($aSettings)
    {
        $sRoot = $this->_siteUrl();
        $sVer = rawurlencode((string)$aSettings['version']);
        if (!$this->_iconsExist())
            return '<p>' . $this->_h(_t('_bx_pwa_icon_none')) . '</p>';

        $sHtml = '<div style="display:flex;align-items:center;gap:16px;margin:10px 0 14px;">';
        $sHtml .= '<img src="' . $this->_h($sRoot . 'pwa/icons/icon-192.png?v=' . $sVer) . '" alt="App icon" style="width:96px;height:96px;border:1px solid #cccccc;border-radius:14px;" />';
        $sHtml .= '<div><strong>' . $this->_h(_t('_bx_pwa_icon_current')) . '</strong><br />';
        $sHtml .= $this->_h(_t('_bx_pwa_icon_sizes')) . ': 16, 32, 48, 72, 96, 128, 144, 152, 168, 180, 192, 256, 384, 512 + 192, 512 maskable';
        $sHtml .= '</div></div>';
        return $sHtml;
    }

    function _renderStatus($aSettings)
    {
        if (!$this->_isBuilt())
            return '<p>' . $this->_h(_t('_bx_pwa_status_not_built')) . '</p>';

        $sRoot = $this->_siteUrl();
        $sVer = rawurlencode((string)$aSettings['version']);
        $sHtml = '<p>' . $this->_h(_t('_bx_pwa_status_built')) . '</p><ul>';
        $sHtml .= '<li><a href="' . $this->_h($sRoot . 'manifest.json?v=' . $sVer) . '" target="_blank">manifest.json</a></li>';
        $sHtml .= '<li><a href="' . $this->_h($sRoot . 'sw.js?v=' . $sVer) . '" target="_blank">sw.js</a></li>';
        $sHtml .= '<li><a href="' . $this->_h($sRoot . 'pwa/offline.html') . '" target="_blank">pwa/offline.html</a></li>';
        $sHtml .= '<li>' . $this->_h($aSettings['start_url']) . '</li>';
        $sHtml .= '</ul>';
        return $sHtml;
    }

    function _formRow($sLabel, $sInput, $sHelp = '')
    {
        $sHtml = '<div style="margin-bottom:14px;">';
        $sHtml .= '<label style="display:block;font-weight:bold;margin-bottom:4px;">' . $this->_h($sLabel) . '</label>';
        $sHtml .= $sInput;
        if ($sHelp !== '')
            $sHtml .= '<div style="margin-top:4px;font-size:12px;opacity:0.8;">' . $this->_h($sHelp) . '</div>';
        $sHtml .= '</div>';
        return $sHtml;
    }

    function _selectOptions($aOptions, $sSelected)
    {
        $sHtml = '';
        foreach ($aOptions as $sValue => $sLabelKey) {
            $sSelectedAttr = $sValue === $sSelected ? ' selected="selected"' : '';
            $sHtml .= '<option value="' . $this->_h($sValue) . '"' . $sSelectedAttr . '>' . $this->_h(_t($sLabelKey)) . '</option>';
        }
        return $sHtml;
    }

    function _strLen($s)
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    }

    function _subStr($s, $iStart, $iLength)
    {
        return function_exists('mb_substr') ? mb_substr($s, $iStart, $iLength, 'UTF-8') : substr($s, $iStart, $iLength);
    }

    function _h($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    function _normalizeHexColor($sColor)
    {
        $sColor = trim((string)$sColor);
        if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $sColor, $aMatch))
            $sColor = '#' . $aMatch[1] . $aMatch[1] . $aMatch[2] . $aMatch[2] . $aMatch[3] . $aMatch[3];
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $sColor))
            return false;
        return strtolower($sColor);
    }

    function _hexToRgb($sHex)
    {
        $sHex = ltrim((string)$sHex, '#');
        return array(
            hexdec(substr($sHex, 0, 2)),
            hexdec(substr($sHex, 2, 2)),
            hexdec(substr($sHex, 4, 2)),
        );
    }

    function _normalizeStartUrl($sInput)
    {
        $sInput = trim((string)$sInput);
        $sSite = $this->_siteUrl();
        if ($sInput === '')
            return $sSite;
        if (preg_match('/[\r\n\t]/', $sInput))
            return false;

        $aSite = @parse_url($sSite);
        if (!is_array($aSite) || empty($aSite['host']))
            return $sSite;
        $sBasePath = isset($aSite['path']) ? $aSite['path'] : '/';
        if (substr($sBasePath, -1) !== '/')
            $sBasePath .= '/';
        $sSitePort = isset($aSite['port']) ? (int)$aSite['port'] : (strtolower($aSite['scheme']) === 'https' ? 443 : 80);
        $sOrigin = $aSite['scheme'] . '://' . $aSite['host'] . (isset($aSite['port']) ? ':' . $aSite['port'] : '');

        $aIn = @parse_url($sInput);
        if ($aIn === false)
            return false;

        if (isset($aIn['scheme']) || isset($aIn['host'])) {
            if (empty($aIn['scheme']) || empty($aIn['host']))
                return false;
            if (!in_array(strtolower($aIn['scheme']), array('http', 'https'), true))
                return false;
            if (strcasecmp($aIn['host'], $aSite['host']) !== 0)
                return false;
            $sInPort = isset($aIn['port']) ? (int)$aIn['port'] : (strtolower($aIn['scheme']) === 'https' ? 443 : 80);
            if ($sInPort !== $sSitePort)
                return false;
            $sPath = isset($aIn['path']) && $aIn['path'] !== '' ? $aIn['path'] : '/';
            $sQuery = isset($aIn['query']) ? '?' . $aIn['query'] : '';
            if (strpos($sPath, $sBasePath) !== 0)
                return false;
        } else {
            $sRest = preg_replace('/#.*$/', '', $sInput);
            $sQuery = '';
            $iPos = strpos($sRest, '?');
            if ($iPos !== false) {
                $sQuery = substr($sRest, $iPos);
                $sRest = substr($sRest, 0, $iPos);
            }
            if (strpos($sRest, '..') !== false)
                return false;
            if ($sRest !== '' && substr($sRest, 0, 1) === '/') {
                if (strpos($sRest, $sBasePath) !== 0)
                    $sRest = rtrim($sBasePath, '/') . $sRest;
                $sPath = $sRest;
            } else {
                $sPath = $sBasePath . $sRest;
            }
        }

        if (strpos($sPath, $sBasePath) !== 0)
            return false;

        return $sOrigin . $sPath . $sQuery;
    }

    function _sanitizeOfflineHtml($sHtml)
    {
        $sHtml = (string)$sHtml;
        $sHtml = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', '', $sHtml);
        return trim(strip_tags($sHtml, '<p><br><strong><b><em><i><ul><ol><li><a><h1><h2><h3><div><span>'));
    }

    function _siteUrl()
    {
        return rtrim(BX_DOL_URL_ROOT, '/') . '/';
    }

    function _rootPath()
    {
        return rtrim(BX_DIRECTORY_PATH_ROOT, '/\\') . '/';
    }

    function _iconSizes()
    {
        return array(16, 32, 48, 72, 96, 128, 144, 152, 168, 180, 192, 256, 384, 512);
    }

    function _maskableSizes()
    {
        return array(192, 512);
    }

    function _iconUrl($sFile, $aSettings)
    {
        return $this->_siteUrl() . 'pwa/icons/' . $sFile . '?v=' . rawurlencode((string)$aSettings['version']);
    }

    function _iconPrecacheUrls($aSettings)
    {
        $aUrls = array();
        foreach ($this->_iconSizes() as $iSize)
            $aUrls[] = $this->_iconUrl('icon-' . $iSize . '.png', $aSettings);
        foreach ($this->_maskableSizes() as $iSize)
            $aUrls[] = $this->_iconUrl('icon-maskable-' . $iSize . '.png', $aSettings);
        return array_values(array_unique($aUrls));
    }

    function _iconsExist()
    {
        $sDir = $this->_rootPath() . 'pwa/icons/';
        return is_file($sDir . 'icon-512.png') && is_file($sDir . 'icon-192.png');
    }

    function _isBuilt()
    {
        $aSettings = $this->_getSettings();
        if ((string)$aSettings['enabled'] !== '1')
            return false;
        $sRoot = $this->_rootPath();
        return is_file($sRoot . 'manifest.json')
            && is_file($sRoot . 'sw.js')
            && is_file($sRoot . 'pwa/offline.html')
            && is_file($sRoot . 'pwa/icons/icon-512.png');
    }

    function _validateIcon($sPath)
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng'))
            return _t('_bx_pwa_err_gd');
        $sData = @file_get_contents($sPath);
        if ($sData === false)
            return _t('_bx_pwa_err_icon_format');
        $oSrc = @imagecreatefromstring($sData);
        if (!$oSrc)
            return _t('_bx_pwa_err_icon_format');
        $iW = imagesx($oSrc);
        $iH = imagesy($oSrc);
        imagedestroy($oSrc);
        if ($iW !== $iH)
            return _t('_bx_pwa_err_icon_square');
        if ($iW < 192)
            return _t('_bx_pwa_err_icon_small');
        if ($iW > 2048)
            return _t('_bx_pwa_err_icon_big');
        return true;
    }

    function _buildIcons($sSourcePath, $sBgColor)
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagepng'))
            return _t('_bx_pwa_err_gd');
        $sData = @file_get_contents($sSourcePath);
        if ($sData === false)
            return _t('_bx_pwa_err_icon_format');
        $oSrc = @imagecreatefromstring($sData);
        if (!$oSrc)
            return _t('_bx_pwa_err_icon_format');
        if (function_exists('imagepalettetotruecolor'))
            @imagepalettetotruecolor($oSrc);
        $iW = imagesx($oSrc);
        $iH = imagesy($oSrc);

        $sDir = $this->_rootPath() . 'pwa/icons';
        if (!is_dir($sDir) && !@mkdir($sDir, 0755, true)) {
            imagedestroy($oSrc);
            return _t('_bx_pwa_err_write');
        }

        foreach ($this->_iconSizes() as $iSize) {
            $mixed = $this->_writeResizedIcon($oSrc, $iW, $iH, $iSize, $sDir . '/icon-' . $iSize . '.png', false, $sBgColor);
            if ($mixed !== true) {
                imagedestroy($oSrc);
                return $mixed;
            }
        }
        foreach ($this->_maskableSizes() as $iSize) {
            $mixed = $this->_writeResizedIcon($oSrc, $iW, $iH, $iSize, $sDir . '/icon-maskable-' . $iSize . '.png', true, $sBgColor);
            if ($mixed !== true) {
                imagedestroy($oSrc);
                return $mixed;
            }
        }

        imagedestroy($oSrc);
        return true;
    }

    function _writeResizedIcon($oSrc, $iW, $iH, $iSize, $sDest, $bMaskable, $sBgColor)
    {
        $oDst = imagecreatetruecolor($iSize, $iSize);
        if (!$oDst)
            return _t('_bx_pwa_err_icon_build');

        if ($bMaskable) {
            $aRgb = $this->_hexToRgb($sBgColor);
            imagealphablending($oDst, true);
            imagesavealpha($oDst, false);
            $iBg = imagecolorallocate($oDst, $aRgb[0], $aRgb[1], $aRgb[2]);
            imagefilledrectangle($oDst, 0, 0, $iSize, $iSize, $iBg);
            $iInner = max(1, (int)round($iSize * 0.8));
            $iOffset = (int)floor(($iSize - $iInner) / 2);
            imagecopyresampled($oDst, $oSrc, $iOffset, $iOffset, 0, 0, $iInner, $iInner, $iW, $iH);
        } else {
            imagealphablending($oDst, false);
            imagesavealpha($oDst, true);
            $iTrans = imagecolorallocatealpha($oDst, 0, 0, 0, 127);
            imagefilledrectangle($oDst, 0, 0, $iSize, $iSize, $iTrans);
            imagecopyresampled($oDst, $oSrc, 0, 0, 0, 0, $iSize, $iSize, $iW, $iH);
        }

        $bOk = @imagepng($oDst, $sDest, 9);
        imagedestroy($oDst);
        if (!$bOk || !is_file($sDest))
            return _t('_bx_pwa_err_icon_build');
        return true;
    }

    function _writeFile($sPath, $sContent)
    {
        $sDir = dirname($sPath);
        if (!is_dir($sDir) && !@mkdir($sDir, 0755, true))
            return _t('_bx_pwa_err_write');
        if (@file_put_contents($sPath, $sContent) === false)
            return _t('_bx_pwa_err_write');
        return true;
    }

    function _writeManifest($aSettings)
    {
        $sRootUrl = $this->_siteUrl();
        $aIcons = array();
        foreach ($this->_iconSizes() as $iSize) {
            $aIcons[] = array(
                'src' => $this->_iconUrl('icon-' . $iSize . '.png', $aSettings),
                'sizes' => $iSize . 'x' . $iSize,
                'type' => 'image/png',
                'purpose' => 'any',
            );
        }
        foreach ($this->_maskableSizes() as $iSize) {
            $aIcons[] = array(
                'src' => $this->_iconUrl('icon-maskable-' . $iSize . '.png', $aSettings),
                'sizes' => $iSize . 'x' . $iSize,
                'type' => 'image/png',
                'purpose' => 'maskable',
            );
        }

        $aManifest = array(
            'id' => $sRootUrl,
            'name' => $aSettings['app_name'],
            'short_name' => $aSettings['short_name'],
            'description' => $aSettings['description'],
            'start_url' => $aSettings['start_url'],
            'scope' => $sRootUrl,
            'display' => $aSettings['display'],
            'orientation' => $aSettings['orientation'],
            'background_color' => $aSettings['background_color'],
            'theme_color' => $aSettings['theme_color'],
            'icons' => $aIcons,
        );

        $sJson = json_encode($aManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($sJson === false)
            return _t('_bx_pwa_err_write');
        return $this->_writeFile($this->_rootPath() . 'manifest.json', $sJson . "\n");
    }

    function _writeServiceWorker($aSettings)
    {
        $sManifestUrl = $this->_siteUrl() . 'manifest.json?v=' . rawurlencode((string)$aSettings['version']);
        $sOfflineUrl = $this->_siteUrl() . 'pwa/offline.html';
        $aPrecache = array_merge(
            array($sManifestUrl, $sOfflineUrl, $aSettings['start_url']),
            $this->_iconPrecacheUrls($aSettings)
        );
        $aPrecache = array_values(array_unique($aPrecache));

        $s = "/* Dolphin 8 PWA service worker. Built by the PWA Builder module. */\n";
        $s .= "const VERSION = " . json_encode((string)$aSettings['version']) . ";\n";
        $s .= "const CACHE_NAME = 'dolphin8-pwa-' + VERSION;\n";
        $s .= "const OFFLINE_URL = " . json_encode($sOfflineUrl, JSON_UNESCAPED_SLASHES) . ";\n";
        $s .= "const START_URL = " . json_encode($aSettings['start_url'], JSON_UNESCAPED_SLASHES) . ";\n";
        $s .= "const PRECACHE = " . json_encode($aPrecache, JSON_UNESCAPED_SLASHES) . ";\n\n";
        $s .= "self.addEventListener('install', function (event) {\n";
        $s .= "  event.waitUntil(\n";
        $s .= "    caches.open(CACHE_NAME).then(function (cache) {\n";
        $s .= "      return Promise.all(PRECACHE.map(function (url) {\n";
        $s .= "        return cache.add(new Request(url, { cache: 'reload' })).catch(function () {});\n";
        $s .= "      }));\n";
        $s .= "    }).then(function () { return self.skipWaiting(); })\n";
        $s .= "  );\n";
        $s .= "});\n\n";
        $s .= "self.addEventListener('activate', function (event) {\n";
        $s .= "  event.waitUntil(\n";
        $s .= "    caches.keys().then(function (keys) {\n";
        $s .= "      return Promise.all(keys.filter(function (key) {\n";
        $s .= "        return key.indexOf('dolphin8-pwa-') === 0 && key !== CACHE_NAME;\n";
        $s .= "      }).map(function (key) { return caches.delete(key); }));\n";
        $s .= "    }).then(function () { return self.clients.claim(); })\n";
        $s .= "  );\n";
        $s .= "});\n\n";
        $s .= "self.addEventListener('fetch', function (event) {\n";
        $s .= "  var request = event.request;\n";
        $s .= "  if (request.method !== 'GET') return;\n";
        $s .= "  var url = new URL(request.url);\n";
        $s .= "  if (url.origin !== self.location.origin) return;\n";
        $s .= "  if (request.mode === 'navigate') {\n";
        $s .= "    event.respondWith(\n";
        $s .= "      fetch(request).catch(function () {\n";
        $s .= "        return caches.match(request).then(function (response) {\n";
        $s .= "          if (response) return response;\n";
        $s .= "          return caches.match(START_URL).then(function (startResponse) {\n";
        $s .= "            if (url.href === START_URL && startResponse) return startResponse;\n";
        $s .= "            return caches.match(OFFLINE_URL).then(function (offline) {\n";
        $s .= "              return offline || Response.error();\n";
        $s .= "            });\n";
        $s .= "          });\n";
        $s .= "        });\n";
        $s .= "      })\n";
        $s .= "    );\n";
        $s .= "    return;\n";
        $s .= "  }\n";
        $s .= "  if (PRECACHE.indexOf(request.url) !== -1) {\n";
        $s .= "    event.respondWith(\n";
        $s .= "      caches.match(request).then(function (response) {\n";
        $s .= "        return response || fetch(request);\n";
        $s .= "      })\n";
        $s .= "    );\n";
        $s .= "  }\n";
        $s .= "});\n";

        return $this->_writeFile($this->_rootPath() . 'sw.js', $s);
    }

    function _writeOfflinePage($aSettings)
    {
        $sTitle = $this->_h($aSettings['offline_title']);
        $sApp = $this->_h($aSettings['app_name']);
        $sTheme = $aSettings['theme_color'];
        $sBg = $aSettings['background_color'];
        $sContent = $aSettings['offline_content'];
        $sStart = $this->_h($aSettings['start_url']);
        $sIcon = $this->_h('icons/icon-192.png?v=' . rawurlencode((string)$aSettings['version']));
        $sRetry = $this->_h(_t('_bx_pwa_offline_retry'));
        $sOpen = $this->_h(_t('_bx_pwa_offline_open'));

        $sHtml = '<!DOCTYPE html>' . "\n";
        $sHtml .= '<html lang="en">' . "\n";
        $sHtml .= '<head>' . "\n";
        $sHtml .= '<meta charset="utf-8" />' . "\n";
        $sHtml .= '<meta name="viewport" content="width=device-width, initial-scale=1" />' . "\n";
        $sHtml .= '<meta name="theme-color" content="' . $this->_h($sTheme) . '" />' . "\n";
        $sHtml .= '<title>' . $sTitle . ' - ' . $sApp . '</title>' . "\n";
        $sHtml .= '<style>' . "\n";
        $sHtml .= 'html,body{margin:0;padding:0;min-height:100%;font-family:Arial,Helvetica,sans-serif;background:' . $sBg . ';color:#1f2933;}' . "\n";
        $sHtml .= 'body{display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;}' . "\n";
        $sHtml .= 'main{max-width:520px;width:100%;background:#ffffff;border:1px solid #d9e2ec;border-radius:18px;padding:28px;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,0.08);}' . "\n";
        $sHtml .= 'img{width:96px;height:96px;border-radius:20px;margin-bottom:14px;}' . "\n";
        $sHtml .= 'h1{margin:8px 0 14px;font-size:26px;color:' . $sTheme . ';}' . "\n";
        $sHtml .= 'a.button,button{display:inline-block;margin:8px 6px 0;padding:11px 18px;border:0;border-radius:10px;font-size:15px;text-decoration:none;cursor:pointer;}' . "\n";
        $sHtml .= 'button{background:' . $sTheme . ';color:#ffffff;}' . "\n";
        $sHtml .= 'a.button{background:#eef2f7;color:#1f2933;}' . "\n";
        $sHtml .= '</style>' . "\n";
        $sHtml .= '</head>' . "\n";
        $sHtml .= '<body>' . "\n";
        $sHtml .= '<main>' . "\n";
        $sHtml .= '<img src="' . $sIcon . '" alt="" />' . "\n";
        $sHtml .= '<h1>' . $sTitle . '</h1>' . "\n";
        $sHtml .= '<div>' . $sContent . '</div>' . "\n";
        $sHtml .= '<button type="button" onclick="window.location.reload()">' . $sRetry . '</button>' . "\n";
        $sHtml .= '<a class="button" href="' . $sStart . '">' . $sOpen . '</a>' . "\n";
        $sHtml .= '</main>' . "\n";
        $sHtml .= '</body>' . "\n";
        $sHtml .= '</html>' . "\n";

        return $this->_writeFile($this->_rootPath() . 'pwa/offline.html', $sHtml);
    }
}
