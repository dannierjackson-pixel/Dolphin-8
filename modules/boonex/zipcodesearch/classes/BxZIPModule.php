<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolModule');

class BxZIPModule extends BxDolModule
{
    var $_error = '';

    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    /**
     * Keep only the profiles inside the chosen distance of a zip code.
     *
     * The zip code is turned into a point by the free OpenStreetMap geocoder,
     * which needs no key and no account. The distance search then uses the
     * locations that the World Map module keeps.
     */
    function serviceGetSqlParts ($mixedCountry, $sZip, $sMetric, $iDistance, &$sJoin, &$aWhere)
    {
        if (!getParam('bx_zip_enabled'))
            return false;

        $sWhere = '';

        // check input fields
        $sZip = process_db_input(strtoupper(trim($sZip)), BX_TAGS_STRIP);
        $sMetric = process_db_input($sMetric, BX_TAGS_STRIP);
        $iDistance = (int)$iDistance;
        if (is_array($mixedCountry)) {
            $sCountry = process_db_input($mixedCountry[0], BX_TAGS_STRIP);
        } else {
            $sCountry = process_db_input($mixedCountry, BX_TAGS_STRIP);
        }

        do {
            if (!$this->_oDb->isModule('wmap')) {
                $this->_setError(_t('_bx_zip_err_no_wmap'));
                break;
            }

            if (!$sZip || !$sCountry) {
                $this->_setError(_t('_No zip codes found'));
                break;
            }

            // The distance helper counts in miles.
            if ('km' == $sMetric)
                $iDistance *= 0.62;
            $iDistance = max(1, $iDistance);

            $sAddress = $sZip . ' ' . $this->_getCountryName($sCountry);
            if (!$this->_geocode($sAddress, $fLat, $fLng, $sCountry)) {
                $this->_setError(_t('_No zip codes found'));
                break;
            }

            if (!class_exists('RadiusAssistant'))
                require_once(BX_DIRECTORY_PATH_INC . 'RadiusAssistant.inc.php');

            $oRadius = new RadiusAssistant($fLat, $fLng, $iDistance);

            $sWhere = " `Profiles`.`Country` = '$sCountry' AND `bx_wmap_locations`.`country` = '$sCountry'"
                . " AND `bx_wmap_locations`.`failed` = 0"
                . " AND `bx_wmap_locations`.`lat` >= " . $oRadius->MinLatitude()
                . " AND `bx_wmap_locations`.`lat` <= " . $oRadius->MaxLatitude()
                . " AND `bx_wmap_locations`.`lng` >= " . $oRadius->MinLongitude()
                . " AND `bx_wmap_locations`.`lng` <= " . $oRadius->MaxLongitude() . " ";
            $sJoin .= " INNER JOIN `bx_wmap_locations` ON (`bx_wmap_locations`.`part` = 'profiles' AND `bx_wmap_locations`.`id` = `Profiles`.`ID`) ";
        } while (0);

        if ($s = $this->getError()) {
            $aWhere[] = ' 0 ';
        } else {
            foreach ($aWhere as $k => $v)
                if (preg_match('/`zip`/', $v) || preg_match('/`Country`/', $v))
                    unset($aWhere[$k]);
            $aWhere[] = $sWhere ? $sWhere : ' 0 ';
        }

        return true;
    }

    function actionAdministration ()
    {
        if (!$this->isAdmin()) {
            $this->_oTemplate->displayAccessDenied ();
            return;
        }

        $this->_oTemplate->pageStart();

        $iId = $this->_oDb->getSettingsCategory();
        if (empty($iId)) {
            echo MsgBox(_t('_sys_request_page_not_found_cpt'));
            $this->_oTemplate->pageCodeAdmin (_t('_bx_zip_administration'));
            return;
        }

        bx_import('BxDolAdminSettings');

        $mixedResult = '';
        if (isset($_POST['save']) && isset($_POST['cat'])) {
            $oSettings = new BxDolAdminSettings($iId);
            $mixedResult = $oSettings->saveChanges($_POST);
        }

        $oSettings = new BxDolAdminSettings($iId);
        $sResult = $oSettings->getForm();

        if ($mixedResult !== true && !empty($mixedResult))
            $sResult = $mixedResult . $sResult;

        $aVars = array(
            'content' => $sResult,
        );
        echo $this->_oTemplate->adminBlock($this->_oTemplate->parseHtmlByName('default_padding', $aVars), _t('_bx_zip_administration'));

        $aVars = array(
            'content' => _t('_bx_zip_help_text'),
        );
        echo $this->_oTemplate->adminBlock($this->_oTemplate->parseHtmlByName('default_padding', $aVars), _t('_bx_zip_help'));

        $this->_oTemplate->addCssAdmin('forms_adv.css');
        $this->_oTemplate->pageCodeAdmin(_t('_bx_zip_administration'));
    }

    function isAdmin ()
    {
        return $GLOBALS['logged']['admin'] ? true : false;
    }

    /**
     * English name of a country code, for the geocoder.
     */
    function _getCountryName($sCountry)
    {
        if (!empty($GLOBALS['aPreValues']['Country'][$sCountry]['LKey'])) {
            $sName = _t($GLOBALS['aPreValues']['Country'][$sCountry]['LKey']);
            if ($sName && 0 !== strpos($sName, '_'))
                return $sName;
            return str_replace('_', ' ', $GLOBALS['aPreValues']['Country'][$sCountry]['LKey']);
        }

        return $sCountry;
    }

    /**
     * Find a point for an address. Uses the free OpenStreetMap geocoder.
     */
    function _geocode($sAddress, &$fLat, &$fLng, $sCountryCode)
    {
        // Build the address here: the site helper does not encode spaces.
        $sUrl = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1'
            . '&q=' . rawurlencode($sAddress)
            . '&countrycodes=' . rawurlencode(strtolower($sCountryCode));

        $s = bx_file_get_contents($sUrl, array(), 'get', array(
            'User-Agent: Dolphin-8 ZIP Code Search (' . BX_DOL_URL_ROOT . ')',
        ));

        $aData = json_decode($s, true);
        if (!is_array($aData) || empty($aData[0]['lat']))
            return false;

        $fLat = $aData[0]['lat'];
        $fLng = $aData[0]['lon'];

        return true;
    }

    function _setError ($s)
    {
        $this->_error = $s;
    }

    function getError ()
    {
        return $this->_error;
    }
}
