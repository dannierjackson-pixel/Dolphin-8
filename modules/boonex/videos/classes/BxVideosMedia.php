<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Tracked video storage, thumbnail and streaming helpers.
 * These replace the old Flash module helpers that are not part of Dolphin 8.
 */
class BxVideosMedia
{
    static function getConfig()
    {
        $oModule = BxDolModule::getInstance('BxVideosModule');
        if ($oModule && !empty($oModule->_oConfig))
            return $oModule->_oConfig;

        return null;
    }

    static function getFilesConfig()
    {
        $oConfig = self::getConfig();
        if ($oConfig && !empty($oConfig->aFilesConfig))
            return $oConfig->aFilesConfig;

        return BxDolService::call('videos', 'get_files_config');
    }

    static function getDir($bCreate = false)
    {
        $oConfig = self::getConfig();
        $sDir = $oConfig ? $oConfig->getFilesPath() : BX_DIRECTORY_PATH_MODULES . 'boonex/videos/data/files/';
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
        $sUrl = $oConfig ? $oConfig->getFilesUrl() : BX_DOL_URL_ROOT . 'modules/boonex/videos/data/files/';

        return rtrim($sUrl, '/') . '/';
    }

    static function getLegacyDir()
    {
        return rtrim(str_replace('\\', '/', BX_DIRECTORY_PATH_ROOT . 'flash/modules/video/files/'), '/') . '/';
    }

    static function getLegacyUrl()
    {
        return rtrim(BX_DOL_URL_ROOT . 'flash/modules/video/files/', '/') . '/';
    }

    /**
     * Video settings used by the old Flash XML config, with the same defaults.
     */
    static function getSetting($sKey)
    {
        switch ($sKey) {
            case 'autoApprove':
                return true;
            case 'usex264':
                return true;
            case 'autoPlay':
                return false;
            case 'save':
                return true;
            case 'player_height':
                return 400;
            default:
                return '';
        }
    }

    static function getVideoExts()
    {
        return array('mp4', 'm4v', 'webm', 'flv', 'mov', 'ogv', 'ogg', 'avi', 'mpg', 'mpeg', 'wmv', '3gp', 'divx', 'xvid');
    }

    static function getMime($sExt)
    {
        $aTypes = array(
            'mp4' => 'video/mp4',
            'm4v' => 'video/x-m4v',
            'webm' => 'video/webm',
            'flv' => 'video/x-flv',
            'mov' => 'video/quicktime',
            'ogv' => 'video/ogg',
            'ogg' => 'video/ogg',
            'avi' => 'video/x-msvideo',
            'divx' => 'video/x-msvideo',
            'xvid' => 'video/x-msvideo',
            'mpg' => 'video/mpeg',
            'mpeg' => 'video/mpeg',
            'wmv' => 'video/x-ms-wmv',
            '3gp' => 'video/3gpp',
        );
        $sExt = strtolower((string)$sExt);

        return isset($aTypes[$sExt]) ? $aTypes[$sExt] : 'application/octet-stream';
    }

    static function findFile($iId, $sExt = '')
    {
        $iId = (int)$iId;
        if (!$iId)
            return '';

        $aExts = $sExt ? array(strtolower($sExt)) : self::getVideoExts();
        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            foreach ($aExts as $sTry) {
                $sFile = $sDir . $iId . '.' . $sTry;
                if (is_file($sFile) && filesize($sFile) > 0)
                    return $sFile;
            }
        }

        return '';
    }

    static function getStoredExt($iId)
    {
        $sFile = self::findFile($iId);
        return $sFile ? strtolower(pathinfo($sFile, PATHINFO_EXTENSION)) : '';
    }

    static function getPosterPath($iId, $sPostfix = '.jpg')
    {
        $iId = (int)$iId;
        if (!$iId)
            return '';

        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            $sFile = $sDir . $iId . $sPostfix;
            if (is_file($sFile) && filesize($sFile) > 0)
                return $sFile;
        }

        return '';
    }

    static function getPosterUrl($iId, $sPostfix = '.jpg')
    {
        $iId = (int)$iId;
        if (!$iId)
            return '';

        $sNewDir = self::getDir(false);
        if (is_file($sNewDir . $iId . $sPostfix) && filesize($sNewDir . $iId . $sPostfix) > 0)
            return self::getUrl() . $iId . $sPostfix;

        $sLegacyDir = self::getLegacyDir();
        if (is_file($sLegacyDir . $iId . $sPostfix) && filesize($sLegacyDir . $iId . $sPostfix) > 0)
            return self::getLegacyUrl() . $iId . $sPostfix;

        return '';
    }

    static function download($sUrl)
    {
        if (!$sUrl)
            return '';

        $sData = bx_file_get_contents($sUrl);
        if (empty($sData)) {
            $aContext = stream_context_create(array('http' => array('timeout' => 10, 'user_agent' => 'Mozilla/5.0')));
            $sData = @file_get_contents($sUrl, false, $aContext);
        }

        return $sData ? $sData : '';
    }

    /**
     * Create all image sizes for a prefix from a source image.
     */
    static function makeImages($sSource, $sPrefix, $aFilesConfig = array(), $bCopyPoster = true)
    {
        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sSource = str_replace('\\', '/', (string)$sSource);
        if (!is_file($sSource))
            return false;

        $sDir = self::getDir(true);
        $bPoster = false;
        foreach ($aFilesConfig as $a) {
            if (empty($a['image']) || empty($a['postfix']))
                continue;

            $sOut = $sDir . $sPrefix . $a['postfix'];
            $bSame = (realpath($sSource) && realpath($sOut) && realpath($sSource) === realpath($sOut));
            if ($bSame) {
                $bPoster = true;
                @chmod($sOut, 0644);
                continue;
            }

            @unlink($sOut);
            if ($bCopyPoster && '.jpg' === $a['postfix']) {
                @copy($sSource, $sOut);
                $bPoster = true;
            } elseif (!empty($a['w']) && !empty($a['h'])) {
                imageResize($sSource, $sOut, (int)$a['w'], (int)$a['h'], true, !empty($a['square']));
            } else {
                @copy($sSource, $sOut);
                $bPoster = true;
            }
            if (is_file($sOut))
                @chmod($sOut, 0644);
        }

        return $bPoster;
    }

    /**
     * Generate a simple poster when no video frame or remote thumbnail is available.
     */
    static function makePlaceholder($sPrefix, $aFilesConfig = array())
    {
        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sDir = self::getDir(true);
        $sPoster = $sDir . $sPrefix . '.jpg';
        $iW = 640;
        $iH = 360;
        $im = @imagecreatetruecolor($iW, $iH);
        if (!$im)
            return false;

        for ($iY = 0; $iY < $iH; $iY++) {
            $f = $iY / max(1, $iH - 1);
            $iR = (int)(14 + 28 * $f);
            $iG = (int)(38 + 48 * $f);
            $iB = (int)(62 + 60 * $f);
            imageline($im, 0, $iY, $iW, $iY, imagecolorallocate($im, $iR, $iG, $iB));
        }

        $iCircle = imagecolorallocatealpha($im, 255, 255, 255, 112);
        imagefilledellipse($im, 320, 180, 92, 92, $iCircle);
        $iWhite = imagecolorallocate($im, 255, 255, 255);
        imagefilledpolygon($im, array(306, 146, 306, 214, 358, 180), $iWhite);
        $iText = imagecolorallocate($im, 228, 238, 248);
        imagestring($im, 5, 24, 330, 'Video', $iText);

        $bOk = @imagejpeg($im, $sPoster, 88);
        imagedestroy($im);
        if (!$bOk)
            return false;

        @chmod($sPoster, 0644);
        self::makeImages($sPoster, $sPrefix, $aFilesConfig, false);
        return true;
    }

    static function getEmbedThumbnail($iUserId, $sImageUrl, $aFilesConfig = array())
    {
        $iUserId = (int)$iUserId;
        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sDir = self::getDir(true);
        $sPrefix = $iUserId . '_temp';
        $sPoster = $sDir . $sPrefix . '.jpg';

        foreach ($aFilesConfig as $a) {
            if (!empty($a['image']) && !empty($a['postfix']))
                @unlink($sDir . $sPrefix . $a['postfix']);
        }

        $aUrls = is_array($sImageUrl) ? $sImageUrl : array($sImageUrl);
        foreach ($aUrls as $sUrl) {
            $sData = self::download($sUrl);
            if (empty($sData))
                continue;

            if (@file_put_contents($sPoster, $sData) === false)
                continue;

            $aSize = @getimagesize($sPoster);
            if (!$aSize) {
                @unlink($sPoster);
                continue;
            }

            if (self::makeImages($sPoster, $sPrefix, $aFilesConfig, false) && is_file($sDir . $sPrefix . '_small.jpg'))
                return self::getUrl() . $sPrefix . '_small.jpg';

            @unlink($sPoster);
        }

        self::makePlaceholder($sPrefix, $aFilesConfig);
        return self::getUrl() . $sPrefix . '_small.jpg';
    }

    static function uploadVideo($sFilePath, $iOwner, $isMoveUploadedFile = false, $sImageFilePath = '', $sFileName = '', $aFilesConfig = array())
    {
        $iOwner = (int)$iOwner;
        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sDir = self::getDir(true);
        if (!$iOwner || !$sFilePath || !is_file($sFilePath) || filesize($sFilePath) <= 0)
            return false;

        $sExt = strtolower(pathinfo((string)$sFileName, PATHINFO_EXTENSION));
        if (!$sExt || !preg_match('/^[a-z0-9]+$/', $sExt))
            $sExt = 'mp4';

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

        $sTitle = $sFileName ? (string)$sFileName : ('video.' . $sExt);
        $sUri = uriGenerate($sTitle, 'RayVideoFiles', 'Uri');
        $oDb = BxDolDb::getInstance();
        $sSql = "INSERT INTO `RayVideoFiles` SET `Title` = ?, " . ($sUri ? "`Uri` = ?, " : "")
            . "`Description` = ?, `Date` = ?, `Owner` = ?, `Status` = 'approved', `Source` = '', `Video` = ''";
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
            $oDb->query("DELETE FROM `RayVideoFiles` WHERE `ID` = ?", array($iId));
            return false;
        }
        @chmod($sDest, 0666);

        if ($sImageFilePath && is_file($sImageFilePath) && @getimagesize($sImageFilePath))
            self::makeImages($sImageFilePath, (string)$iId, $aFilesConfig, true);
        else
            self::makePlaceholder((string)$iId, $aFilesConfig);

        // Move any old temporary poster images for this user.
        foreach ($aFilesConfig as $a) {
            if (empty($a['image']) || empty($a['postfix']))
                continue;
            $sFrom = $sDir . $iOwner . '_temp' . $a['postfix'];
            $sTo = $sDir . $iId . $a['postfix'];
            if (is_file($sFrom)) {
                @unlink($sTo);
                @rename($sFrom, $sTo);
            }
        }

        return $iId;
    }

    static function embedVideo($iOwner, $sVideoId, $iDuration, $aFilesConfig = array())
    {
        $iOwner = (int)$iOwner;
        $sVideoId = preg_replace('/[^0-9A-Za-z_-]/', '', (string)$sVideoId);
        if (!$iOwner || 11 !== strlen($sVideoId))
            return 0;

        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sDir = self::getDir(true);
        $sUri = uriGenerate($sVideoId, 'RayVideoFiles', 'Uri');
        $oDb = BxDolDb::getInstance();
        $oDb->query(
            "INSERT INTO `RayVideoFiles` SET `Title` = 'YouTube video', `Uri` = ?, `Description` = '', `Date` = ?, `Owner` = ?, `Status` = 'approved', `Source` = 'youtube', `Video` = ?, `Time` = ?",
            array($sUri, time(), (string)$iOwner, $sVideoId, (int)$iDuration * 1000)
        );
        $iId = (int)$oDb->lastId();
        if (!$iId)
            return 0;

        $bAny = false;
        foreach ($aFilesConfig as $a) {
            if (empty($a['image']) || empty($a['postfix']))
                continue;
            $sFrom = $sDir . $iOwner . '_temp' . $a['postfix'];
            $sTo = $sDir . $iId . $a['postfix'];
            if (is_file($sFrom)) {
                @unlink($sTo);
                if (@rename($sFrom, $sTo))
                    $bAny = true;
            }
        }
        if (!$bAny)
            self::makePlaceholder((string)$iId, $aFilesConfig);

        return $iId;
    }

    static function recordVideo($iOwner, $aFilesConfig = array())
    {
        $iOwner = (int)$iOwner;
        if (!$iOwner)
            return 0;

        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        $sDir = self::getDir(true);
        $sSource = '';
        foreach (array('mp4', 'webm', 'flv') as $sExt) {
            $sTry = $sDir . $iOwner . '_temp.' . $sExt;
            if (is_file($sTry) && filesize($sTry) > 0) {
                $sSource = $sTry;
                break;
            }
        }
        if (!$sSource)
            return 0;

        $iId = self::uploadVideo($sSource, $iOwner, false, '', basename($sSource), $aFilesConfig);
        return $iId;
    }

    static function deleteVideoFiles($iFileId, $aFilesConfig = array())
    {
        $iFileId = (int)$iFileId;
        if (!$iFileId)
            return false;

        if (!$aFilesConfig)
            $aFilesConfig = self::getFilesConfig();

        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            if (!is_dir($sDir))
                continue;

            foreach (self::getVideoExts() as $sExt)
                @unlink($sDir . $iFileId . '.' . $sExt);

            foreach ($aFilesConfig as $a) {
                if (!empty($a['postfix']))
                    @unlink($sDir . $iFileId . $a['postfix']);
            }
        }

        return true;
    }

    static function deleteVideo($iFile, $aFilesConfig = array())
    {
        $iFile = (int)$iFile;
        if (!$iFile)
            return false;

        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `RayVideoFiles` WHERE `ID` = ?", array($iFile));
        $oDb->query("DELETE FROM `RayVideoTokens` WHERE `ID` = ?", array($iFile));
        self::deleteVideoFiles($iFile, $aFilesConfig);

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
        $oDb->query("DELETE FROM `RayVideoTokens` WHERE `ID` = ? AND `Date` < ?", array($iFileId, $iNow - 86400));
        $oDb->query("INSERT INTO `RayVideoTokens` (`ID`, `Token`, `Date`) VALUES (?, ?, ?)", array($iFileId, $sToken, $iNow));

        return $sToken;
    }

    static function checkToken($iFileId, $sToken)
    {
        $iFileId = (int)$iFileId;
        $sToken = trim((string)$sToken);
        if (!$iFileId || '' === $sToken)
            return false;

        $oDb = BxDolDb::getInstance();
        $iFound = (int)$oDb->getOne("SELECT `ID` FROM `RayVideoTokens` WHERE `ID` = ? AND `Token` = ? LIMIT 1", array($iFileId, $sToken));
        return $iFound > 0;
    }

    static function extractYouTubeId($sInput)
    {
        if (is_array($sInput))
            $sInput = reset($sInput);
        $sInput = html_entity_decode(trim((string)$sInput), ENT_QUOTES, 'UTF-8');
        $sInput = preg_replace('/\s+/', '', $sInput);
        if ('' === $sInput)
            return '';

        if (preg_match('/^[0-9A-Za-z_-]{11}$/', $sInput))
            return $sInput;
        if (preg_match('~youtu\.be/([0-9A-Za-z_-]{11})~i', $sInput, $aMatch))
            return $aMatch[1];
        if (preg_match('~youtube(?:-nocookie)?\.com/(?:watch\?(?:.*?&)?v=|embed/|shorts/|live/|v/)([0-9A-Za-z_-]{11})~i', $sInput, $aMatch))
            return $aMatch[1];

        return '';
    }

    static function fetchYouTubeInfo($sVideoId)
    {
        $aResult = array('title' => '', 'description' => '', 'keywords' => '', 'duration' => 0, 'thumbnail' => array());
        $sVideoId = preg_replace('/[^0-9A-Za-z_-]/', '', (string)$sVideoId);
        if (11 !== strlen($sVideoId))
            return $aResult;

        $sWatch = 'https://www.youtube.com/watch?v=' . $sVideoId;
        $aSite = getSiteInfo($sWatch, array(
            'name' => array(),
            'duration' => array(),
            'thumbnailUrl' => array('tag' => 'link', 'content_attr' => 'href'),
        ));

        $sTitle = isset($aSite['title']) ? trim($aSite['title']) : '';
        if ('' !== $sTitle)
            $sTitle = preg_replace('/\s+-\s+YouTube$/i', '', $sTitle);
        $sDesc = isset($aSite['description']) ? trim($aSite['description']) : '';
        $sKeywords = isset($aSite['keywords']) ? trim($aSite['keywords']) : '';
        $iDuration = isset($aSite['duration']) ? (int)bx_parse_time_duration($aSite['duration']) : 0;

        $aThumbs = array();
        if (!empty($aSite['thumbnailUrl']))
            $aThumbs[] = $aSite['thumbnailUrl'];

        if ('' === $sTitle || empty($aThumbs)) {
            $sJson = bx_file_get_contents('https://www.youtube.com/oembed', array('url' => $sWatch, 'format' => 'json'));
            $aJson = json_decode($sJson, true);
            if ('' === $sTitle && !empty($aJson['title']))
                $sTitle = trim($aJson['title']);
            if (empty($aThumbs) && !empty($aJson['thumbnail_url']))
                $aThumbs[] = $aJson['thumbnail_url'];
        }

        foreach (array('maxresdefault.jpg', 'hqdefault.jpg', 'mqdefault.jpg', 'default.jpg') as $sFile)
            $aThumbs[] = 'https://i.ytimg.com/vi/' . $sVideoId . '/' . $sFile;
        $aThumbs = array_values(array_unique($aThumbs));

        if ('' === $sTitle)
            $sTitle = 'YouTube video';

        $aResult['title'] = $sTitle;
        $aResult['description'] = $sDesc;
        $aResult['keywords'] = $sKeywords;
        $aResult['duration'] = $iDuration > 0 ? $iDuration : 0;
        $aResult['thumbnail'] = $aThumbs;

        return $aResult;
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
