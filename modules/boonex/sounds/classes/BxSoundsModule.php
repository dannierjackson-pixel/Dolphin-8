<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolFilesModule');
require_once(dirname(__FILE__) . '/BxSoundsMedia.php');
define('PROFILE_SOUND_CATEGORY', 'Profile sounds');

class BxSoundsModule extends BxDolFilesModule
{
    function __construct (&$aModule)
    {
        parent::__construct($aModule);

        // add more sections for administration
        $this->aSectionsAdmin['processing'] = array('exclude_btns' => 'all');
        $this->aSectionsAdmin['failed'] = array(
            'exclude_btns' => array('activate', 'deactivate', 'featured', 'unfeatured')
        );
    }
    
    function actionGetFile($iFileId)
    {
        $aInfo = $this->_oDb->getFileInfo(array('fileId'=>(int)$iFileId), false, array('medID', 'medProfId', 'medUri', 'albumId', 'Approved'));

        if ($aInfo && $this->isAllowedDownload($aInfo)) {
            $sPathFull = BxSoundsMedia::findFile($aInfo['medID']);
            if ($sPathFull) {
                $this->isAllowedDownload($aInfo, true);
                $sExt = strtolower(pathinfo($sPathFull, PATHINFO_EXTENSION));
                BxSoundsMedia::readFile($sPathFull, BxSoundsMedia::getMime($sExt), $aInfo['medUri'] . '.' . $sExt, true);
                exit;
            } else {
                $this->_oTemplate->displayPageNotFound();
            }
        } elseif (!$aInfo) {
            $this->_oTemplate->displayPageNotFound();
        } else {
            $this->_oTemplate->displayAccessDenied();
        }
    }

    function actionStream($iFileId = 0)
    {
        $iFileId = (int)$iFileId;
        $sToken = isset($_GET['token']) ? $_GET['token'] : '';
        if (!$iFileId || !BxSoundsMedia::checkToken($iFileId, $sToken)) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Forbidden';
            exit;
        }

        $aFile = $this->_oDb->getRow("SELECT `ID`, `Uri` FROM `RayMp3Files` WHERE `ID` = ?", array($iFileId));
        if (!$aFile) {
            header('HTTP/1.1 404 Not Found');
            exit;
        }

        $sExt = isset($_GET['ext']) ? strtolower(preg_replace('/[^a-z0-9]/', '', $_GET['ext'])) : '';
        $sPath = BxSoundsMedia::findFile($iFileId, $sExt);
        if (!$sPath) {
            header('HTTP/1.1 404 Not Found');
            exit;
        }
        if (!$sExt)
            $sExt = strtolower(pathinfo($sPath, PATHINFO_EXTENSION));

        BxSoundsMedia::readFile($sPath, BxSoundsMedia::getMime($sExt), $aFile['Uri'] . '.' . $sExt, false);
        exit;
    }

    function actionUpdateFileTime()
    {
        $iId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $iTime = isset($_POST['time']) ? (int)$_POST['time'] : 0;
        if (!$iId || $iTime <= 0 || $iTime > 86400000)
            return '';

        BxDolDb::getInstance()->query("UPDATE `RayMp3Files` SET `Time` = ? WHERE `ID` = ? AND `Time` = 0", array($iTime, $iId));
        return '';
    }

    function _deleteFile($iFileId)
    {
        $bRet = parent::_deleteFile($iFileId);
        if ($bRet) {
            BxSoundsMedia::deleteMusicFiles($iFileId, $this->_oConfig->aFilesConfig);
            BxDolDb::getInstance()->query("DELETE FROM `RayMp3Tokens` WHERE `ID` = ?", array((int)$iFileId));
        }
        return $bRet;
    }

    function serviceGetProfileCat ()
    {
        return PROFILE_SOUND_CATEGORY;
    }

    function serviceGetMemberMenuItem ($sIcon = 'music')
    {
        return parent::serviceGetMemberMenuItem ($sIcon);
    }
    function serviceGetMemberMenuItemAddContent ($sIcon = 'music')
    {
        return parent::serviceGetMemberMenuItemAddContent ($sIcon);
    }

    function getEmbedCode ($iFileId)
    {
        return $this->_oTemplate->getEmbedCode($iFileId);
    }

	function isAllowedShare(&$aDataEntry)
    {
    	if($aDataEntry['AllowAlbumView'] != BX_DOL_PG_ALL)
    		return false;

        return true;
    }
    
    function isAllowedDownload (&$aFile, $isPerformAction = false)
    {
        if (!BxSoundsMedia::getSetting('save'))
            return false;
        return $this->isAllowedView($aFile, $isPerformAction);
    }

	function serviceGetWallPost($aEvent)
    {
        return $this->getWallPost($aEvent, 'music');
    }

    function serviceGetWallPostOutline($aEvent)
    {
        return $this->getWallPostOutline($aEvent, 'music');
    }
}
