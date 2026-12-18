<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Tracked storage and streaming helpers for video comments.
 * These replace the old Flash video_comments helpers.
 */
class BxVideoCommentsMedia
{
    static function getDir($bCreate = false)
    {
        $sDir = BX_DIRECTORY_PATH_ROOT . 'modules/boonex/html5av/data/video_comments/';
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
        return BX_DOL_URL_ROOT . 'modules/boonex/html5av/data/video_comments/';
    }

    static function getLegacyDir()
    {
        return rtrim(str_replace('\\', '/', BX_DIRECTORY_PATH_ROOT . 'flash/modules/video_comments/files/'), '/') . '/';
    }

    static function getLegacyUrl()
    {
        return BX_DOL_URL_ROOT . 'flash/modules/video_comments/files/';
    }

    static function getVideoExts()
    {
        return array('webm', 'm4v', 'mp4', 'mov', 'ogv', 'ogg', 'flv');
    }

    static function getMime($sExt)
    {
        $aTypes = array(
            'webm' => 'video/webm',
            'm4v' => 'video/x-m4v',
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'ogv' => 'video/ogg',
            'ogg' => 'video/ogg',
            'flv' => 'video/x-flv',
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

    static function getToken($iFileId)
    {
        $iFileId = (int)$iFileId;
        if (!$iFileId || !self::findFile($iFileId))
            return '';

        $iNow = time();
        $sToken = md5($iNow . '|' . mt_rand() . '|' . $iFileId);
        $oDb = BxDolDb::getInstance();
        $oDb->query("DELETE FROM `RayVideo_commentsTokens` WHERE `ID` = ? AND `Date` < ?", array($iFileId, $iNow - 86400));
        $oDb->query("INSERT INTO `RayVideo_commentsTokens` (`ID`, `Token`, `Date`) VALUES (?, ?, ?)", array($iFileId, $sToken, $iNow));

        return $sToken;
    }

    static function checkToken($iFileId, $sToken)
    {
        $iFileId = (int)$iFileId;
        $sToken = trim((string)$sToken);
        if (!$iFileId || '' === $sToken)
            return false;

        $oDb = BxDolDb::getInstance();
        $iFound = (int)$oDb->getOne("SELECT `ID` FROM `RayVideo_commentsTokens` WHERE `ID` = ? AND `Token` = ? LIMIT 1", array($iFileId, $sToken));
        return $iFound > 0;
    }

    static function deleteCmtsFiles($iFileId)
    {
        $iFileId = (int)$iFileId;
        if (!$iFileId)
            return false;

        foreach (array(self::getDir(false), self::getLegacyDir()) as $sDir) {
            if (!is_dir($sDir))
                continue;

            foreach (self::getVideoExts() as $sExt)
                @unlink($sDir . $iFileId . '.' . $sExt);

            @unlink($sDir . $iFileId . '.jpg');
            @unlink($sDir . $iFileId . '_small.jpg');
        }

        BxDolDb::getInstance()->query("DELETE FROM `RayVideo_commentsTokens` WHERE `ID` = ?", array($iFileId));

        return true;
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
