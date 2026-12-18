<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolFilesUploader');
bx_import('BxDolCategories');
bx_import('BxDolAlbums');
bx_import('BxDolModule');
require_once(dirname(__FILE__) . '/BxVideosMedia.php');

// The old Flash video inc files are not part of Dolphin 8.

class BxVideosUploader extends BxDolFilesUploader
{
    // constructor
    function __construct()
    {
        parent::__construct('Video');

        $this->oModule = BxDolModule::getInstance('BxVideosModule');
        $this->sWorkingFile = BX_DOL_URL_ROOT . $this->oModule->_oConfig->getBaseUri() . 'albums/my/add_objects';

        $iMaxByAdmin = 1024*1024*(int)getParam($this->oModule->_oConfig->getMainPrefix() . '_max_file_size');
        if ($iMaxByAdmin > 0 && $iMaxByAdmin < $this->iMaxFilesize)
            $this->iMaxFilesize = $iMaxByAdmin;

        $this->sAcceptMimeType = '*';
    }

    function getEmbedFormFile()
    {
        return $this->_getEmbedFormFile();
    }

    function getRecordFormFile($aExtras)
    {
        //--- The old camera recorder used Flash. No recorder is shown now.
        return '';
    }

    function GenSendFileInfoForm($iFileID, $aDefaultValues = array())
    {
        $sVideoUrl = "";
        if(isset($aDefaultValues['image']))
            $sVideoUrl = $aDefaultValues['image'];
        else if(!empty($iFileID)) {
            $aVideoInfo = BxDolService::call('videos', 'get_video_array', array($iFileID), 'Search');
            $sVideoUrl = $aVideoInfo['file'];
        }

        $sVideoUrl .= (false === strpos($sVideoUrl, '?') ? '?' : '&') . '_t=' . time();

        $sProtoEl = '<img src="' . $sVideoUrl . '" />';

        $aPossibleImage = array();
        $aPossibleImage['preview_image'] = array(
            'type' => 'custom',
            'content' => $sProtoEl,
            'caption' => _t('_bx_videos_preview'),
        );

        $aPossibleDuration = array();
        $aPossibleDuration['duration'] = array(
            'type' => 'hidden',
            'name' => 'duration',
            'value' => isset($aDefaultValues['duration']) ? $aDefaultValues['duration'] : "0"
        );

        return $this->_GenSendFileInfoForm($iFileID, $aDefaultValues, $aPossibleImage, $aPossibleDuration);
    }

    function serviceCancelFileInfo()
    {
        return parent::serviceCancelFileInfo();
    }

    function servicePerformVideoUpload($sFilePath, $aInfo, $isMoveUploadedFile = false)
    {
        $a = $this->performUpload($sFilePath, '', $aInfo, $isMoveUploadedFile);

        return isset($a['id']) && $a['id'] ? $a['id'] : false;
    }

    function serviceAcceptRecordFile()
    {
        $sResult = $this->_recordVideo();
        return ($sResult!='') ? $this->GenJquieryInjection() . $sResult : '';
    }

    function serviceAcceptEmbedFile()
    {
        $sErrorReturn = '<script type="text/javascript">parent.' . $this->_sJsPostObject . '.showErrorMsg("video_embed_failed_message");parent.' . $this->_sJsPostObject . '.resetEmbed();</script>';
        $sVideoId = BxVideosMedia::extractYouTubeId(isset($_POST['embed']) ? $_POST['embed'] : '');
        if (empty($sVideoId))
            return $sErrorReturn;

        $aInfo = BxVideosMedia::fetchYouTubeInfo($sVideoId);
        $sTitle = $aInfo['title'];
        $sDesc = $aInfo['description'];
        $sTags = $aInfo['keywords'];
        $iDuration = (int)$aInfo['duration'];

        if (empty($sTitle))
            return $sErrorReturn;

        $sImage = BxVideosMedia::getEmbedThumbnail($this->_getAuthorId(), $aInfo['thumbnail'], $this->oModule->_oConfig->aFilesConfig);
        $sResult = $this->_embedVideo($sVideoId, $sTitle, $sDesc, $sTags, $sImage, $iDuration);
        return ($sResult != '') ? $this->GenJquieryInjection() . $sResult : '';
    }

    function serviceAcceptFileInfo()
    {
        $iAuthorId = $this->_getAuthorId();
        $sJSVideoId = isset($_POST['file_id']) ? (int)$_POST['file_id'] : 0;
        $sType = isset($_POST['type']) ? $_POST['type'] : 'upload';
        $sAlbum = !empty($_POST['extra_param_album']) ? $_POST['extra_param_album'] : getParam('sys_album_default_name');

        switch ($sType) {
            case 'embed':
                $iVideoID = (int)BxVideosMedia::embedVideo($iAuthorId, isset($_POST['video']) ? $_POST['video'] : '', isset($_POST['duration']) ? (int)$_POST['duration'] : 0, $this->oModule->_oConfig->aFilesConfig);
                if ($iVideoID)
                    $this->addObjectToAlbum($this->oModule->oAlbums, $sAlbum, $iVideoID, true, $iAuthorId);
                break;
            case 'record':
                $iVideoID = (int)BxVideosMedia::recordVideo($iAuthorId, $this->oModule->_oConfig->aFilesConfig);
                if ($iVideoID)
                    $this->addObjectToAlbum($this->oModule->oAlbums, $sAlbum, $iVideoID, true, $iAuthorId);
                break;
            case 'upload':
            default:
                $iVideoID = $sJSVideoId;
                break;
        }

        if ($iVideoID && $iAuthorId) {
            $sTitle = isset($_POST['title']) ? trim(strip_tags($_POST['title'])) : '';
            if ('' === $sTitle)
                $sTitle = 'YouTube video';
            $sTags = isset($_POST['tags']) ? $_POST['tags'] : '';
            $sDescription = isset($_POST['description']) ? $_POST['description'] : '';

            $aCategories = array();
            if (isset($_POST['Categories']) && is_array($_POST['Categories'])) {
                foreach ($_POST['Categories'] as $sKey => $sVal) {
                    if ($sVal != '')
                        $aCategories[] = $sVal;
                }
            }
            $sCategories = implode(CATEGORIES_DIVIDER, $aCategories);

            if ($this->initFile($iVideoID, $sTitle, $sCategories, $sTags, $sDescription)) {
                $this->alertAdd($iVideoID);
                return '<script type="text/javascript">parent.' . $this->_sJsPostObject . '.onSuccessSendingFileInfo("' . $sJSVideoId . '");</script>';
            }
        }
        return '<script type="text/javascript">parent.' . $this->_sJsPostObject . '.showErrorMsg("video_failed_message");</script>';
    }

    function _embedVideo($sVideoId, $sTitle, $sDesc, $sTags, $sImage, $iDuration)
    {
        $sAuthorCheck = $this->checkAuthorBeforeAdd();
        if(empty($sAuthorCheck)) {
            $sEmbedThumbUrl = $sImage;
            if($sEmbedThumbUrl) {
                $this->oModule->isAllowedAdd(true);
                $aDefault = array('video' => $sVideoId, 'title' => $sTitle, 'description' => $sDesc, 'tags' => $sTags, 'duration' => $iDuration, 'image' => $sEmbedThumbUrl, 'type' => "embed");
                return $this->GenSendFileInfoForm(1, $aDefault);
            } else
                return $this->getFileAddError();
        } else
            return $sAuthorCheck;
    }

    function _recordVideo()
    {
        $sAuthorCheck = $this->checkAuthorBeforeAdd();
        if(empty($sAuthorCheck)) {
            $iOwner = $this->_getAuthorId();
            $sDir = BxVideosMedia::getDir(false);
            $sFile = $sDir . $iOwner . '_temp_small.jpg';
            $sRecordThumbUrl = is_file($sFile) ? BxVideosMedia::getUrl() . $iOwner . '_temp_small.jpg' : '';
            if($sRecordThumbUrl) {
                $this->oModule->isAllowedAdd(true);
                $aDefault = array('image' => $sRecordThumbUrl, 'type' => "record");
                return $this->GenSendFileInfoForm(1, $aDefault);
            } else
                return $this->getFileAddError();
        } else
            return $sAuthorCheck;
    }

    /**
     * @return array with the following keys:
     *         - id: uploaded file ID if file was successfully uploaded
     *         - error: error message if file wasn't successfully uploaded
     */
    function performUpload ($sFilePath, $sRealFilename = '', $aInfo = array(), $isMoveUploadedFile = true, $aExtraParams = array())
    {
        $iOwner = $this->_getAuthorId();
        if ($this->_iOwnerId)
            $iOwner = $this->oModule->_iProfileId = $this->_iOwnerId;

        if (!$sRealFilename)
            $sRealFilename = pathinfo($sFilePath, PATHINFO_BASENAME);

        // basic checking before upload

        if ($this->checkAuthorBeforeAdd())
            return array('error' => _t('_LOGIN_REQUIRED_AE1'));

        if (!$this->oModule->_oConfig->checkAllowedExtsByFilename($sRealFilename))
            return array('error' => _t('_sys_txt_wrong_file_extension'));

        if (!$this->oModule->isAllowedAdd())
            return array('error' => _t('_Access denied'));

        // perform upload

        $this->sTempFilename = pathinfo($sRealFilename, PATHINFO_FILENAME);
        if (!($iMID = BxVideosMedia::uploadVideo($sFilePath, $iOwner, $isMoveUploadedFile, '', $sRealFilename, $this->oModule->_oConfig->aFilesConfig)))
            return array('error' => _t('_sys_txt_upload_failed'));

        // update uploaded file info if needed

        if ($aInfo) {
            foreach (array('title', 'categories', 'tags', 'desc') as $sKey)
                $aInfo[$sKey] = isset($aInfo[$sKey]) ? $aInfo[$sKey] : '';

            $this->initFile($iMID, $aInfo['title'], $aInfo['categories'], $aInfo['tags'], $aInfo['desc']);
        }

        // add uploaded file to the album

        $sAlbum = empty($_POST['extra_param_album']) ? getParam('sys_album_default_name') : $_POST['extra_param_album'];
        $aAlbumParams = isset($_POST['extra_param_albumPrivacy']) ? array('privacy' => (int)$_POST['extra_param_albumPrivacy']) : array();
        $this->addObjectToAlbum($this->oModule->oAlbums, !empty($aInfo['album']) ? $aInfo['album'] : $sAlbum, $iMID, true, $iOwner, $aAlbumParams);

        // perfom action

        $this->oModule->isAllowedAdd(true, true);

        // return uploaded file ID
    
        return array('id' => $iMID);
    }
}
