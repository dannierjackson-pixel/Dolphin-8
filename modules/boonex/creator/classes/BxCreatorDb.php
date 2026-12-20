<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModuleDb.php');

class BxCreatorDb extends BxDolModuleDb
{
    function __construct($oConfig = null)
    {
        parent::__construct($oConfig);
    }

    function getSetting($sName, $sDefault = '')
    {
        $sValue = $this->getOne(
            "SELECT `value` FROM `" . $this->_sPrefix . "settings` WHERE `name` = ? LIMIT 1",
            array($sName)
        );
        return $sValue === false || $sValue === null ? $sDefault : $sValue;
    }

    function saveSetting($sName, $sValue)
    {
        return $this->query(
            "INSERT INTO `" . $this->_sPrefix . "settings` (`name`, `value`) VALUES (?, ?) " .
            "ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)",
            array($sName, (string)$sValue)
        );
    }

    function getDaily($iProfileId, $iDays = 30)
    {
        $sFrom = date('Y-m-d', time() - (int)$iDays * 86400);
        return $this->getAll(
            "SELECT `profile_id`, `day`, `profile_views`, `post_views`, `friends` " .
            "FROM `" . $this->_sPrefix . "daily` " .
            "WHERE `profile_id` = ? AND `day` >= ? ORDER BY `day` ASC",
            array((int)$iProfileId, $sFrom)
        );
    }

    function saveDaily($iProfileId, $sDay, $iProfileViews, $iPostViews, $iFriends)
    {
        return $this->query(
            "REPLACE INTO `" . $this->_sPrefix . "daily` " .
            "(`profile_id`, `day`, `profile_views`, `post_views`, `friends`) VALUES (?, ?, ?, ?, ?)",
            array((int)$iProfileId, $sDay, (int)$iProfileViews, (int)$iPostViews, (int)$iFriends)
        );
    }

    function getMediaKit($iProfileId)
    {
        $aRow = $this->getRow(
            "SELECT `profile_id`, `enabled`, `headline`, `about`, `updated` " .
            "FROM `" . $this->_sPrefix . "media_kits` WHERE `profile_id` = ? LIMIT 1",
            array((int)$iProfileId)
        );
        if (!is_array($aRow)) {
            return array(
                'profile_id' => (int)$iProfileId,
                'enabled' => 1,
                'headline' => '',
                'about' => '',
                'updated' => 0,
            );
        }
        return $aRow;
    }

    function saveMediaKit($iProfileId, $bEnabled, $sHeadline, $sAbout)
    {
        return $this->query(
            "INSERT INTO `" . $this->_sPrefix . "media_kits` " .
            "(`profile_id`, `enabled`, `headline`, `about`, `updated`) VALUES (?, ?, ?, ?, ?) " .
            "ON DUPLICATE KEY UPDATE `enabled` = VALUES(`enabled`), `headline` = VALUES(`headline`), " .
            "`about` = VALUES(`about`), `updated` = VALUES(`updated`)",
            array((int)$iProfileId, $bEnabled ? 1 : 0, (string)$sHeadline, (string)$sAbout, time())
        );
    }

    function getProfileByNickName($sNickName)
    {
        return $this->getRow(
            "SELECT `ID`, `NickName`, `Status` FROM `Profiles` WHERE `NickName` = ? AND `Status` = 'Active' LIMIT 1",
            array((string)$sNickName)
        );
    }

    function getProfileNickName($iProfileId)
    {
        return $this->getOne(
            "SELECT `NickName` FROM `Profiles` WHERE `ID` = ? AND `Status` = 'Active' LIMIT 1",
            array((int)$iProfileId)
        );
    }

    function getActiveProfileIds()
    {
        return $this->getColumn("SELECT `ID` FROM `Profiles` WHERE `Status` = 'Active' ORDER BY `ID` ASC");
    }
}
