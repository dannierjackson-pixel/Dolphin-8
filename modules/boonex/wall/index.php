<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('Module', $aModule);
bx_import('BxTemplProfileView');
bx_import('BxTemplProfileGenerator');
bx_import('BxTemplConfig');

class BxWallPage extends BxTemplProfileView
{
    var $_sOwner;
    var $_oWall;
    var $_bFullTimeline;

    function __construct($sOwner, &$oWall, $bFullTimeline = false)
    {
        $this->_sOwner = $sOwner;
        $this->_oWall = &$oWall;
        $this->_bFullTimeline = (bool)$bFullTimeline;

        $this->oProfileGen = new BxTemplProfileGenerator(getId($sOwner, 0));
        $this->aConfSite = $GLOBALS['site'];
        $this->aConfDir  = $GLOBALS['dir'];
        parent::__construct($this->oProfileGen, $this->aConfSite, $this->aConfDir, 'wall');
    }

    /**
     * The editor. Only the profile owner sees it. Other members see the list only.
     */
    function getBlockCode_Post()
    {
    	$sResult = '';

        if(!isLogged())
            return '';

        if(!empty($this->_sOwner) && (int)getId($this->_sOwner) != getLoggedId())
            return '';

        //--- The wall page uses the visual editor on PC. Phone uses a plain text box.
        $bPhoneView = function_exists('bx_is_phone_view') ? bx_is_phone_view() : (class_exists('BxDolPageView') && BxDolPageView::isPhoneView());
        $bEditor = !$bPhoneView;

        if(!empty($this->_sOwner))
            $sResult = $this->_oWall->servicePostBlockProfileTimeline($this->_sOwner, 'username', $bEditor);
		else if(isLogged())
			$sResult = $this->_oWall->servicePostBlockProfileTimeline(getLoggedId(), 'id', $bEditor);

		return !empty($sResult) ? $sResult : '';
    }

    /**
     * The list of posts.
     * The Post page shows the posts of the profile owner.
     * The full timeline shows every post on the profile.
     */
    function getBlockCode_View()
    {
    	$sResult = '';
    	$sFilter = $this->_bFullTimeline ? BX_WALL_FILTER_ALL : BX_WALL_FILTER_OWNER;

        if(!empty($this->_sOwner))
            $sResult = $this->_oWall->serviceViewBlockProfileTimeline($this->_sOwner, -1, -1, $sFilter, '', 'username');
        else if(isLogged())
            $sResult = $this->_oWall->serviceViewBlockProfileTimeline(getLoggedId(), -1, -1, $sFilter);

        if(!$this->_bFullTimeline && !empty($this->_sOwner)) {
            $sLink = BX_DOL_URL_ROOT . $this->_oWall->_oConfig->getBaseUri() . 'index/' . rawurlencode($this->_sOwner) . '/full/';
            $sBox = '<div class="wall-view-full"><a class="bx-btn bx-btn-small" href="' . $sLink . '">' . _t('_wall_view_full') . '</a></div>';

            //--- The block can be a plain string or the block info array.
            if(is_array($sResult))
                $sResult[0] = $sBox . $sResult[0];
            else
                $sResult = $sBox . $sResult;
        }

        return !empty($sResult) ? $sResult : MsgBox(_t('_wall_msg_no_results'));
    }
    function getCode()
    {
        if(!empty($this->_sOwner)) {
            $aOwner = $this->_oWall->_oDb->getUser($this->_sOwner, 'username');
            if((int)$aOwner['id'] == 0)
                return MsgBox(_t('_wall_msg_page_not_found'));
        }

        return parent::getCode();
    }
}

global $_page;
global $_page_cont;

$iIndex = 1;
$_page['name_index'] = $iIndex;
$_page['css_name'] = 'cmts.css';
$_page['js_name'] = 'BxDolCmts.js';
$_page['header'] = _t('_wall_page_caption');

$oSubscription = BxDolSubscription::getInstance();
$oWall = new BxWallModule($aModule);
$sOwnerUsername = isset($aRequest[0]) ? process_db_input($aRequest[0], BX_TAGS_STRIP) : '';
$bFullTimeline = isset($aRequest[1]) && $aRequest[1] == 'full';
$oWallPage = new BxWallPage($sOwnerUsername, $oWall, $bFullTimeline);
$_page_cont[$iIndex]['page_main_code'] = $oSubscription->getData() . $oWallPage->getCode();

$oWall->_oTemplate->setPageTitle((!empty($sOwnerUsername) ? _t('_wall_page_caption', ucfirst($sOwnerUsername)) : _t('_wall_page_caption_my')) );
PageCode($oWall->_oTemplate);
