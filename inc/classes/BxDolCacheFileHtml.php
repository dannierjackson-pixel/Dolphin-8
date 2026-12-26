<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolCacheFile.php');

class BxDolCacheFileHtml extends BxDolCacheFile
{
    /**
     * constructor
     */
    function __construct()
    {
        parent::__construct();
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
        if(!file_exists($sFile))
            return null;

        if ($iTTL > 0 && $this->_removeFileIfTtlExpired ($sFile, $iTTL))
            return null;

        $sContent = @file_get_contents($sFile);
        if ($sContent === false || $sContent === '' || $sContent === '<?php $mixedData=null; ?>')
            return null;

        return $sContent;
    }

    /**
     * Get full path to cache file
     */
    function getDataFilePath($sKey, $iTTL = false)
    {
        $sFile = $this->sPath . $sKey;
        if (!file_exists($sFile))
            return null;

        if ($iTTL > 0 && $this->_removeFileIfTtlExpired ($sFile, $iTTL))
            return null;

        $iSize = @filesize($sFile);
        if ($iSize === 0)
            return null;
        if ($iSize === strlen('<?php $mixedData=null; ?>') && @file_get_contents($sFile) === '<?php $mixedData=null; ?>')
            return null;

        return $sFile;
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
        if (!is_string($mixedData))
            $mixedData = (string)$mixedData;

        $bResult = $this->_writeFile($sFile, $mixedData);
        if ($bResult)
            @chmod($sFile, 0666);

        return $bResult;
    }

    /**
     * Delete a template cache file. If unlink() is blocked, empty the file
     * so getDataFilePath() treats it as missing and rebuilds it.
     */
    function delData($sKey)
    {
        $sFile = $this->sPath . $sKey;
        if (!file_exists($sFile) || @unlink($sFile))
            return true;

        return $this->_writeFile($sFile, '');
    }
}
