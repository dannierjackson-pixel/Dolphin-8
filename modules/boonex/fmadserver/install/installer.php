<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 *
 * Based on FM Client Ad Server (Family Market CMS).
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

require_once(BX_DIRECTORY_PATH_CLASSES . "BxDolInstaller.php");

class BxFmadserverInstaller extends BxDolInstaller
{
    function __construct($aConfig)
    {
        parent::__construct($aConfig);
    }

    function install($aParams)
    {
        $aResult = parent::install($aParams);
        if (!$aResult['result'])
            return $aResult;

        $this->_installPageBlocks();
        $this->_recompilePageBuilder();

        return $aResult;
    }

    function uninstall($aParams)
    {
        $aResult = parent::uninstall($aParams);
        if ($aResult['result'])
            $this->_recompilePageBuilder();

        return $aResult;
    }

    /**
     * Add ad blocks to standard Dolphin pages so admins see where they go.
     */
    private function _installPageBlocks()
    {
        $sBase = rtrim(BX_DOL_URL_ROOT, '/') . '/';
        $sMain = '<iframe data-ad-src="' . $sBase . 'modules/?r=fmadserver/serveAd&zone=main" data-desktop-zone="main" data-mobile-zone="mobile" title="Advertisement" loading="lazy" style="border:0;width:100%;height:150px;"></iframe>';
        $sSidebar = '<iframe src="' . $sBase . 'modules/?r=fmadserver/serveAd&zone=sidebar" title="Advertisement" loading="lazy" style="border:0;width:100%;height:150px;"></iframe>';
        $sSidebarTall = '<iframe src="' . $sBase . 'modules/?r=fmadserver/serveAd&zone=sidebar" title="Advertisement" loading="lazy" style="border:0;width:100%;height:400px;"></iframe>';

        $aBlocks = array(
            array('index', 'Sponsored Ad', 1, 0, '100', $sMain),
            array('index', 'Ads', 3, 0, '25', $sSidebarTall),
            array('ads_home', 'Sponsored Ad', 1, 0, '100', $sMain),
            array('ads_home', 'Ads', 3, 1, '25', $sSidebar),
            array('articles_home', 'Sponsored Ad', 1, 0, '100', $sMain),
            array('articles_home', 'Ads', 3, 2, '25', $sSidebar),
            array('bx_pages_band_view', 'Sponsored Ad', 1, 0, '100', $sMain),
            array('bx_pages_band_view', 'Ads', 3, 1, '25', $sSidebar),
            array('bx_pages_business_view', 'Sponsored Ad', 1, 0, '100', $sMain),
            array('bx_pages_business_view', 'Ads', 3, 1, '25', $sSidebar),
        );

        $oDb = $GLOBALS['MySQL'];
        foreach ($aBlocks as $aBlock) {
            list($sPage, $sCaption, $iColumn, $iOrder, $sWidth, $sContent) = $aBlock;

            $iExists = (int)$oDb->getOne(
                "SELECT COUNT(*) FROM `sys_page_compose`
                 WHERE `Page` = :page AND `Caption` = :caption
                   AND `Content` LIKE '%r=fmadserver/serveAd%'",
                array('page' => $sPage, 'caption' => $sCaption)
            );
            if ($iExists > 0)
                continue;

            $oDb->query(
                "INSERT INTO `sys_page_compose`
                    (`Page`, `PageWidth`, `Desc`, `Caption`, `Column`, `Order`, `Func`, `Content`, `DesignBox`, `ColWidth`, `Visible`, `VisibleDevices`, `MinWidth`, `Cache`)
                 VALUES
                    (:page, '1200px', 'Simple Text Block', :caption, :col, :order, 'Text', :content, 11, :width, 'non,memb', 'pc,phone', 0, 0)",
                array(
                    'page' => $sPage,
                    'caption' => $sCaption,
                    'col' => $iColumn,
                    'order' => $iOrder,
                    'content' => $sContent,
                    'width' => $sWidth,
                )
            );
        }
    }

    private function _recompilePageBuilder()
    {
        ob_start();
        $oPVCacher = new BxDolPageViewCacher('sys_page_compose', 'sys_page_compose.inc');
        $bResult = $oPVCacher->createCache();
        ob_get_clean();

        return $bResult;
    }
}
