<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Tracked audio storage and streaming helpers.
 * These replace the old Flash module helpers that are not part of Dolphin 8.
 */
class BxSoundsMedia
{
    static function getConfig()
    {
        $oModule = BxDolModule::getInstance('BxSoundsModule');
        if ($oModule && !empty($oModule->_oConfig))
            return $oModule->_oConfig;

        return null;
    }

    static function getDefaultFilesConfig()
    {
        return array(
            'browse' => array('postfix' => '.jpg', 'fallback' => 'default.png', 'image' => true, 'w' => 240, 'h' => 240, 'square' => true),
            'browse2x' => array('postfix' => '-2x.jpg', 'fallback' => 'default.png', 'image' => true, 'w' => 480, 'h' => 480, 'square' => true),
            'file' => array('postfix' => '.mp3'),
        );
    }

    static function getFilesConfig()
    {
        $oConfig = self::getConfig();
        if (!$oConfig)
            return self::getDefaultFilesConfig();
        if (!empty($oConfig->aFilesConfig))
            return $oConfig->aFilesConfig;

        $aFiles = BxDolService::call('sounds', 'get_files_config');
        return is_array($aFiles) && $aFiles ? $aFiles : self::getDefaultFilesConfig();
    }

    static function getDir($bCreate = false)
    {
        $oConfig = self::getConfig();
        $sDir = $oConfig ? $oConfig->getFilesPath() : BX_DIRECTORY_PATH_MODULES . 'boonex/sounds/data/files/';
        $sDir = rtrim(str_replace('\\', '/', $sDir), '/') . '/';

        if ($bCreate) {
            if (!is_dir($sDir))
                @mkdir($sDir, 0777, true);

            if (is_dir($sDir) && !file_exists($sDir . 'index.html'))
                @file_put_contents($sDir . 'index.html', '<!DOCTYPE html><html><head><title></title></head><body></body></html>');
        }

        return $sDir;
    }

    static function getUrl()
    {
        $oConfig = self::getConfig();
        $sUrl = $oConfig ? $oConfig->getFilesUrl() : BX_DOL_URL_ROOT . 'modules/boonex/sounds/data/files/';

        return rtrim($sUrl, '/') . '/';
    }

    static function getLegacyDir()
    {
        return rtrim(str_replace('\\', '/', BX_DIRECTORY_PATH_ROOT . 'flash/modules/mp3/files/'), '/') . '/';
    }

    static function getLegacyUrl()
    {
        return rtrim(BX_DOL_URL_ROOT . 'flash/modules/mp3/files/', '/') . '/';
    }

    /**
     * Audio settings used by the old Flash XML config, with the same defaults.
     */
    static function getSetting($sKey)
    {
        switch ($sKey) {
            case 'autoApprove':
                return true;
            case 'autoPlay':
                return false;
            case 'save':
                return true;
            default:
                return '';
        }
    }

    static function getAudioExts()
    {
        return array('mp3', 'm4a', 'webm', 'ogg', 'wav');
    }

    static function getMime($sExt)
    {
        $aTypes = array(
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'webm' => 'audio/webm',
            'ogg' => 'audio/ogg',
            'wav' => 'audio/wav',
        );
        $sExt = strtolower((string)$sExt);

        return isset($aTypes[$sExt]) ? $aTypes[$sExt] : 'application/octet-stream';
    }

    static function findFile($iId, $sExt = '')
    {
        $iId = (int)$iId;
        if (!$iId)
            return '';

        $aExts = $sExt ? array(strtolower($sExt)) : self::getAudioExts();
        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            foreach ($aExts as $sTry) {
                $sFile = $sDir . $iId . '.' . $sTry;
                if (is_file($sFile) && filesize($sFile) > 0)
                    return $sFile;
            }
        }

        return '';
    }

    static function getFileUrl($iId, $sExt = '')
    {
        $sFile = self::findFile($iId, $sExt);
        if (!$sFile)
            return '';

        $sName = basename($sFile);
        if (strpos(str_replace('\\', '/', $sFile), self::getDir(false)) === 0)
            return self::getUrl() . $sName;

        return self::getLegacyUrl() . $sName;
    }

    static function getStoredExt($iId)
    {
        $sFile = self::findFile($iId);
        return $sFile ? strtolower(pathinfo($sFile, PATHINFO_EXTENSION)) : '';
    }

    static function getImagePostfix($sType = 'browse')
    {
        $aFiles = self::getFilesConfig();
        if (isset($aFiles[$sType]['postfix']))
            return $aFiles[$sType]['postfix'];
        if (isset($aFiles['browse']['postfix']))
            return $aFiles['browse']['postfix'];

        return '.jpg';
    }

    static function getImagePath($iId, $sType = 'browse')
    {
        $iId = (int)$iId;
        if (!$iId)
            return '';

        $sPostfix = self::getImagePostfix($sType);
        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            $sFile = $sDir . $iId . $sPostfix;
            if (is_file($sFile) && filesize($sFile) > 0)
                return $sFile;
        }

        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            $sFile = $sDir . 'default.png';
            if (is_file($sFile) && filesize($sFile) > 0)
                return $sFile;
        }

        return '';
    }

    static function getImageUrl($iId, $sType = 'browse')
    {
        $iId = (int)$iId;
        if (!$iId)
            return '';

        $sPostfix = self::getImagePostfix($sType);
        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            $sFile = $sDir . $iId . $sPostfix;
            if (is_file($sFile) && filesize($sFile) > 0) {
                $sUrl = ($sDir == self::getDir(false)) ? self::getUrl() : self::getLegacyUrl();
                return $sUrl . $iId . $sPostfix;
            }
        }

        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            $sFile = $sDir . 'default.png';
            if (is_file($sFile) && filesize($sFile) > 0) {
                $sUrl = ($sDir == self::getDir(false)) ? self::getUrl() : self::getLegacyUrl();
                return $sUrl . 'default.png';
            }
        }

        return '';
    }

    /**
     * Save an uploaded audio file and create its database record.
     */
    static function uploadMusic($sFilePath, $iOwner, $sFileName = '', $isMoveUploadedFile = false, $aFilesConfig = array())
    {
        $iOwner = (int)$iOwner;
        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sDir = self::getDir(true);
        if (!$iOwner || !$sFilePath || !is_file($sFilePath) || filesize($sFilePath) <= 0)
            return false;

        $sExt = strtolower(pathinfo((string)$sFileName, PATHINFO_EXTENSION));
        if (!$sExt || !in_array($sExt, self::getAudioExts(), true))
            $sExt = 'mp3';

        $sTemp = $sDir . 'upload_' . $iOwner . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $sExt;
        $bMoved = false;
        if ($isMoveUploadedFile && is_uploaded_file($sFilePath))
            $bMoved = @move_uploaded_file($sFilePath, $sTemp);
        if (!$bMoved && is_file($sFilePath)) {
            $bMoved = @copy($sFilePath, $sTemp);
            if ($bMoved && !is_uploaded_file($sFilePath))
                @unlink($sFilePath);
        }
        if (!$bMoved || !is_file($sTemp) || filesize($sTemp) <= 0) {
            @unlink($sTemp);
            return false;
        }
        @chmod($sTemp, 0666);

        $sTitle = $sFileName ? (string)$sFileName : ('audio.' . $sExt);
        $sUri = uriGenerate($sTitle, 'RayMp3Files', 'Uri');
        $oDb = BxDolDb::getInstance();
        $sSql = "INSERT INTO `RayMp3Files` SET `Categories` = '', `Title` = ?, " . ($sUri ? "`Uri` = ?, " : "")
            . "`Tags` = '', `Description` = ?, `Time` = 0, `Date` = ?, `Owner` = ?, `Rate` = 0, `RateCount` = 0, `CommentsCount` = 0, `Featured` = 0, `Status` = 'approved'";
        $aParams = array($sTitle);
        if ($sUri)
            $aParams[] = $sUri;
        $aParams[] = $sTitle;
        $aParams[] = time();
        $aParams[] = (string)$iOwner;
        $oDb->query($sSql, $aParams);
        $iId = (int)$oDb->lastId();
        if (!$iId) {
            @unlink($sTemp);
            return false;
        }

        $sDest = $sDir . $iId . '.' . $sExt;
        if (!@rename($sTemp, $sDest)) {
            @unlink($sTemp);
            $oDb->query("DELETE FROM `RayMp3Files` WHERE `ID` = ?", array($iId));
            return false;
        }
        @chmod($sDest, 0666);

        return $iId;
    }

    static function findTempRecord($iOwner)
    {
        $iOwner = (int)$iOwner;
        if (!$iOwner)
            return '';

        $sDir = self::getDir(false);
        foreach (self::getAudioExts() as $sExt) {
            $sTry = $sDir . $iOwner . '_temp.' . $sExt;
            if (is_file($sTry) && filesize($sTry) > 0)
                return $sTry;
        }

        return '';
    }

    static function hasRecord($iOwner)
    {
        return '' !== self::findTempRecord($iOwner);
    }

    static function recordMusic($iOwner, $aFilesConfig = array())
    {
        $iOwner = (int)$iOwner;
        if (!$iOwner)
            return 0;

        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sSource = self::findTempRecord($iOwner);
        if (!$sSource)
            return 0;

        return self::uploadMusic($sSource, $iOwner, basename($sSource), false, $aFilesConfig);
    }

    static function deleteMusicFiles($iFileId, $aFilesConfig = array())
    {
        $iFileId = (int)$iFileId;
        if (!$iFileId)
            return false;

        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            if (!is_dir($sDir))
                continue;

            foreach (self::getAudioExts() as $sExt)
                @unlink($sDir . $iFileId . '.' . $sExt);

            foreach ($aFilesConfig as $a) {
                if (!empty($a['postfix']) && false === strpos($a['postfix'], 'default'))
                    @unlink($sDir . $iFileId . $a['postfix']);
            }
        }

        return true;
    }

    static function deleteMusic($iFile, $aFilesConfig = array())
    {
        $iFile = (int)$iFile;
        if (!$iFile)
            return false;

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `RayMp3Files` WHERE `ID` = ?", array($iFile));
        $oDb->query("DELETE FROM `RayMp3Tokens` WHERE `ID` = ?", array($iFile));
        self::deleteMusicFiles($iFile, $aFilesConfig);

        return true;
    }

    static function getToken($iFileId)
    {
        $iFileId = (int)$iFileId;
        if (!$iFileId || !self::findFile($iFileId))
            return '';

        $iNow = time();
        $sToken = md5($iNow . '|' . mt_rand() . '|' . $iFileId);
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `RayMp3Tokens` WHERE `ID` = ? AND `Date` < ?", array($iFileId, $iNow - 86400));
        $oDb->query("INSERT INTO `RayMp3Tokens` (`ID`, `Token`, `Date`) VALUES (?, ?, ?)", array($iFileId, $sToken, $iNow));

        return $sToken;
    }

    static function checkToken($iFileId, $sToken)
    {
        $iFileId = (int)$iFileId;
        $sToken = trim((string)$sToken);
        if (!$iFileId || '' === $sToken)
            return false;

        $oDb = BxDolDb::getInstance();
        $iFound = (int)$oDb->getOne("SELECT `ID` FROM `RayMp3Tokens` WHERE `ID` = ? AND `Token` = ? LIMIT 1", array($iFileId, $sToken));
        return $iFound > 0;
    }

    static function readFile($sPath, $sMime, $sFilename = '', $bAttachment = false)
    {
        if (!is_file($sPath)) {
            header('HTTP/1.1 404 Not Found');
            return false;
        }

        $iSize = filesize($sPath);
        $iStart = 0;
        $iEnd = $iSize - 1;
        $bPartial = false;

        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $aMatch)) {
            if ('' === $aMatch[1] && '' !== $aMatch[2]) {
                $iStart = max(0, $iSize - (int)$aMatch[2]);
            } else {
                $iStart = (int)$aMatch[1];
            }
            if ('' !== $aMatch[2])
                $iEnd = min($iEnd, (int)$aMatch[2]);

            if ($iStart > $iEnd || $iStart >= $iSize) {
                header('HTTP/1.1 416 Requested Range Not Satisfiable');
                header('Content-Range: bytes */' . $iSize);
                return false;
            }
            $bPartial = true;
        }

        $iLength = $iEnd - $iStart + 1;
        header('Content-Type: ' . $sMime);
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . $iLength);
        if ($sFilename) {
            $sFilename = str_replace(array('"', "\r", "\n"), '', $sFilename);
            header('Content-Disposition: ' . ($bAttachment ? 'attachment' : 'inline') . '; filename="' . $sFilename . '"');
        }
        if ($bPartial) {
            header('HTTP/1.1 206 Partial Content');
            header('Content-Range: bytes ' . $iStart . '-' . $iEnd . '/' . $iSize);
        }

        @set_time_limit(0);
        while (ob_get_level())
            @ob_end_clean();

        $rFile = @fopen($sPath, 'rb');
        if (!$rFile)
            return false;

        fseek($rFile, $iStart);
        $iRemain = $iLength;
        while ($iRemain > 0 && !feof($rFile)) {
            $sBuffer = fread($rFile, min(65536, $iRemain));
            if (false === $sBuffer || '' === $sBuffer)
                break;
            echo $sBuffer;
            flush();
            $iRemain -= strlen($sBuffer);
        }
        fclose($rFile);

        return true;
    }
}
