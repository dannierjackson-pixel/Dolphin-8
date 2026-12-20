<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModuleDb.php');

class BxPwaDb extends BxDolModuleDb
{
    function __construct($oConfig = null)
    {
        parent::__construct($oConfig);
    }

    function getSettings()
    {
        $aResult = array();
        $aRows = $this->getAll("SELECT `name`, `value` FROM `" . $this->_sPrefix . "settings`");
        if (is_array($aRows)) {
            foreach ($aRows as $aRow)
                $aResult[$aRow['name']] = $aRow['value'];
        }
        return $aResult;
    }

    function saveSettings($aSettings)
    {
        foreach ($aSettings as $sName => $sValue) {
            $this->query(
                "INSERT INTO `" . $this->_sPrefix . "settings` (`name`, `value`) VALUES (?, ?) " .
                "ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
                array($sName, (string)$sValue)
            );
        }
    }
}
