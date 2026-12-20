<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolInstaller');

class BxPwaInstaller extends BxDolInstaller
{
    function __construct($aConfig)
    {
        parent::__construct($aConfig);
    }

    function install($aParams)
    {
        return parent::install($aParams);
    }

    function uninstall($aParams)
    {
        $aResult = parent::uninstall($aParams);
        if (!empty($aResult['result']))
            $this->_removeGeneratedFiles();
        return $aResult;
    }

    function _removeGeneratedFiles()
    {
        $sRoot = rtrim(BX_DIRECTORY_PATH_ROOT, '/\\');
        $aFiles = array(
            $sRoot . '/manifest.json',
            $sRoot . '/sw.js',
        );
        foreach ($aFiles as $sFile) {
            if (is_file($sFile))
                @unlink($sFile);
        }

        $sPwaDir = $sRoot . '/pwa';
        if (is_dir($sPwaDir)) {
            if (function_exists('bx_rrmdir'))
                @bx_rrmdir($sPwaDir);
            else
                $this->_removeDir($sPwaDir);
        }
    }

    function _removeDir($sDir)
    {
        if (!is_dir($sDir))
            return;
        $rHandle = @opendir($sDir);
        if (!$rHandle)
            return;
        while (($sItem = readdir($rHandle)) !== false) {
            if ($sItem == '.' || $sItem == '..')
                continue;
            $sPath = $sDir . '/' . $sItem;
            if (is_dir($sPath))
                $this->_removeDir($sPath);
            else
                @unlink($sPath);
        }
        closedir($rHandle);
        @rmdir($sDir);
    }
}
