<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolCache.php');

class BxDolCacheFile extends BxDolCache
{
    var $sPath;

    /**
     * constructor
     */
    function __construct()
    {
        parent::__construct();

        $this->sPath = BX_DIRECTORY_PATH_DBCACHE;
    }

    /**
     * Get all data from the cache file.
     *
     * @param  string $sKey - file name
     * @param  int    $iTTL - time to live
     * @return the    data is got from cache.
     */
    function getData($sKey, $iTTL = false)
    {
        $sFile = $this->sPath . $sKey;
        if (!file_exists($sFile))
            return null;

        if ($iTTL > 0 && $this->_removeFileIfTtlExpired($sFile, $iTTL))
            return null;

        $mixedData = null;
        try {
            @include($sFile);
        } catch (\Throwable $e) {
            $this->delData($sKey);
            return null;
        }

        return $mixedData;
    }

    /**
     * Save all data in cache file.
     *
     * @param  string  $sKey      - file name
     * @param  mixed   $mixedData - the data to be cached in the file
     * @param  int     $iTTL      - time to live
     * @return boolean result of operation.
     */
    function setData($sKey, $mixedData, $iTTL = false)
    {
        $sFile = $this->sPath . $sKey;
        $sContent = '<?php $mixedData=' . var_export($mixedData, true) . '; ?>';
        $bResult = $this->_writeFile($sFile, $sContent);
        if ($bResult)
            @chmod($sFile, 0666);

        return $bResult;
    }

    /**
     * Write a full file without leaving a half-written cache in place.
     */
    protected function _writeFile($sFile, $sContent)
    {
        $iLength = strlen($sContent);

        // Try a temporary file first, so a running site never reads a half-written cache.
        $sTmpFile = $sFile . '.tmp' . getmypid() . mt_rand(1000, 9999);
        if (@file_put_contents($sTmpFile, $sContent) === $iLength) {
            if (@rename($sTmpFile, $sFile))
                return true;
            @unlink($sTmpFile);
        } else {
            @unlink($sTmpFile);
        }

        // Fallback for hosts where rename() is blocked.
        if (@file_put_contents($sFile, $sContent) === $iLength)
            return true;

        $rHandler = @fopen($sFile, 'w');
        if (!$rHandler)
            return false;

        $iWritten = @fwrite($rHandler, $sContent);
        @fclose($rHandler);

        return $iWritten === $iLength;
    }

    /**
     * Delete cache file.
     *
     * @param  string $sKey - file name
     * @return result of the operation
     */
    function delData($sKey)
    {
        $sFile = $this->sPath . $sKey;
        if (!file_exists($sFile) || @unlink($sFile))
            return true;

        // Some hosts disable unlink(). Mark the cache file as empty instead (25 bytes).
        if (@file_put_contents($sFile, '<?php $mixedData=null; ?>') === 25)
            return true;

        $rHandler = @fopen($sFile, 'w');
        if (!$rHandler)
            return false;

        $bResult = @fwrite($rHandler, '<?php $mixedData=null; ?>') === 25;
        fclose($rHandler);

        return $bResult;
    }

    /**
     * remove all data from cache by key prefix
     * @return true on success
     */
    function removeAllByPrefix ($s)
    {
        if (!($rHandler = opendir($this->sPath)))
            return false;

        $l = strlen($s);
        while (($sFile = readdir($rHandler)) !== false)
            if (0 === strncmp($sFile, $s, $l))
                $this->delData($sFile);

        closedir($rHandler);

        return true;
    }

    /**
     * get size of cached data by name prefix
     */
    function getSizeByPrefix ($s)
    {
        if (!($rHandler = opendir($this->sPath)))
            return false;

        $iSize = 0;
        $l = strlen($s);
        while (($sFile = readdir($rHandler)) !== false)
            if (0 === strncmp($sFile, $s, $l))
                $iSize += @filesize ($this->sPath . $sFile);

        closedir($rHandler);

        return $iSize;
    }

    /**
     * remove file from dist if TTL expored
     * @param  string $sFile - full path to filename
     * @param  int    $iTTL  - time to live in seconds
     * @return true   if TTL is expired and file is deleted or false otherwise
     */
    function _removeFileIfTtlExpired ($sFile, $iTTL)
    {
        $iTimeDiff = time() - filectime($sFile);
        if ($iTimeDiff > $iTTL) {
            $this->delData(basename($sFile));
            return true;
        } else {
            return false;
        }
    }
}
