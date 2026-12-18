<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/videos/classes/BxVideosMedia.php');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/sounds/classes/BxSoundsMedia.php');

class BxDolXMLRPCMedia
{
    // ----------------- albums list

    static function _getMediaAlbums ($sType, $iIdProfile, $iIdProfileViewer, $isShowEmptyAlbums = false)
    {
        $aAlbums = (new BxDolXMLRPCMedia)->_getMediaAlbumsArray ($sType, $iIdProfile, $iIdProfileViewer, $isShowEmptyAlbums);

        $aXmlRpc = array ();

        foreach ($aAlbums as $r) {
            $a = array (
                'Id' => new xmlrpcval($r['Id']),
                'Title' => new xmlrpcval($r['Title']),
                'Num' => new xmlrpcval($r['Num']),
                'DefaultAlbum' => new xmlrpcval($r['DefaultAlbum']),
            );
            $aXmlRpc[] = new xmlrpcval($a, 'struct');
        }

        return new xmlrpcval ($aXmlRpc, "array");
    }

    function _getMediaCount ($sType, $iIdProfile, $iIdProfileViewer)
    {
        $a = (new BxDolXMLRPCMedia)->_getMediaAlbumsArray ($sType, $iIdProfile, $iIdProfileViewer);
        $iNum = 0;
        foreach ($a as $r)
            $iNum += $r['Num'];
        return $iNum;
    }

    function _getMediaAlbumsArray ($sType, $iIdProfile, $iIdProfileViewer, $isShowEmptyAlbums = false)
    {
        switch ($sType) {
            case 'photo':
                $sModuleName = 'photos';
                $sType = 'bx_photos';
                $sMemAction = 'BX_PHOTOS_VIEW';
                break;
            case 'video':
                $sModuleName = 'videos';
                $sType = 'bx_videos';
                $sMemAction = 'BX_VIDEOS_VIEW';
                break;
            case 'music':
                $sModuleName = 'sounds';
                $sType = 'bx_sounds';
                $sMemAction = 'BX_SOUNDS_VIEW';
                break;
            default:
                return array();
        }

        if (!BxDolXMLRPCMedia::_isMembershipEnabledFor($iIdProfileViewer, $sMemAction))
            return array ();

        bx_import('BxDolMemberInfo');
        $oMemberInfo = BxDolMemberInfo::getObjectInstance(getParam('sys_member_info_thumb'));
        $isSetAvatarFromDefaultAlbumOnly = $oMemberInfo->isSetAvatarFromDefaultAlbumOnly();

        bx_import('BxDolAlbums');
        $o = new BxDolAlbums ($sType, (int)$iIdProfile);
        $aList = $o->getAlbumList (array('owner' => (int)$iIdProfile, 'show_empty' => $isShowEmptyAlbums), 1, 1000);
        $aRet = array ();
        foreach ($aList as $r) {
            if (!BxDolService::call ($sModuleName, 'get_album_privacy', array((int)$r['ID'], $iIdProfileViewer), 'Search'))
                continue;
            
            if ($isSetAvatarFromDefaultAlbumOnly) {
            	bx_import('BxDolAlbums');
                $isDefaulAlbum = $r['Uri'] == BxDolAlbums::getAbumUri(getParam($sType . '_profile_album_name'), $iIdProfile) ? 1 : 0;
            }
            else
                $isDefaulAlbum = 1;

            $aRet[] = array (
                'Id' => $r['ID'],
                'Title' => $r['Caption'],
                'Num' => $r['ObjCount'],
                'DefaultAlbum' => $isDefaulAlbum,
            );
        }
        return $aRet;
    }

    // ----------------- file list in albums

    static function _getFilesInAlbum ($sModuleName, $iIdProfile, $iIdProfileViewer, $iAlbumId, $sWidget = '', $sFuncToken = '', $sTokenUrl = '')
    {
        $a = BxDolService::call ($sModuleName, 'get_files_in_album', array((int)$iAlbumId, $iIdProfileViewer != $iIdProfile, $iIdProfileViewer, array('per_page' => 100)), 'Search');
        if (!$a)
            return new xmlrpcval (array(), "array");

        $aFiles = array();
        foreach ($a as $k => $aRow) {
            $iFileId = isset($aRow['id']) ? (int)$aRow['id'] : 0;
            $sUrl = '';
            if (!empty($aRow['source']) && 'youtube' == $aRow['source'] && !empty($aRow['video'])) {
                $sUrl = $aRow['video'];
            } elseif ('videos' == $sModuleName) {
                $sToken = $iFileId ? BxVideosMedia::getToken($iFileId) : '';
                $sUrl = $sToken ? BX_DOL_URL_ROOT . 'm/videos/stream/' . $iFileId . '?token=' . rawurlencode($sToken) : (isset($aRow['file']) ? $aRow['file'] : '');
            } elseif ('sounds' == $sModuleName) {
                $sToken = $iFileId ? BxSoundsMedia::getToken($iFileId) : '';
                $sUrl = $sToken ? BX_DOL_URL_ROOT . 'm/sounds/stream/' . $iFileId . '?token=' . rawurlencode($sToken) : (isset($aRow['file']) ? $aRow['file'] : '');
            } else {
                $sUrl = isset($aRow['file']) ? $aRow['file'] : '';
            }

            $sThumb = isset($aRow['thumb']) ? $aRow['thumb'] : '';
            $sSize = isset($aRow['size']) ? $aRow['size'] : '';
            $a = array (
                'id' => new xmlrpcval($iFileId),
                'title' => new xmlrpcval(isset($aRow['title']) ? $aRow['title'] : ''),
                'desc' => new xmlrpcval(BxDolService::call ($sModuleName, 'get_length', array($sSize), 'Search')),
                'icon' => new xmlrpcval(isset($aRow['icon']) ? $aRow['icon'] : $sThumb),
                'thumb' => new xmlrpcval($sThumb),
                'file' => new xmlrpcval($sUrl),
                'cat' => new xmlrpcval(isset($aRow['Categories']) ? $aRow['Categories'] : (isset($aRow['category']) ? $aRow['category'] : '')),
                'rate' => new xmlrpcval(isset($aRow['Rate']) ? $aRow['Rate'] : (isset($aRow['rate']) ? $aRow['rate'] : 0)),
                'rate_count' => new xmlrpcval(isset($aRow['RateCount']) ? (int)$aRow['RateCount'] : (isset($aRow['rate_count']) ? (int)$aRow['rate_count'] : 0)),
            );
            $aFiles[] = new xmlrpcval($a, 'struct');
        }
        return new xmlrpcval ($aFiles, "array");
    }

    static function _isMembershipEnabledFor ($iProfileId, $sMembershipActionConstant, $isPerformAction = false)
    {
        defineMembershipActions (array('photos add', 'photos view', 'sounds view', 'sounds add', 'videos view', 'videos add'));
        if (!defined($sMembershipActionConstant))
            return false;
        $aCheck = checkAction($iProfileId ? $iProfileId : (int)$_COOKIE['memberID'], constant($sMembershipActionConstant), $isPerformAction);
        return $aCheck[CHECK_ACTION_RESULT] == CHECK_ACTION_RESULT_ALLOWED;
    }

    // ----------------- upload


    static function _uploadFile ($sType, $sUser, $sPwd, $sAlbum, $binData, $iDataLength, $sTitle, $sTags, $sDesc, $sExt)
    {
        $sFieldTitle = 'title';
        $sFieldDesc = 'desc';
        $sFieldTags = 'tags';
        $sFieldCats = 'categories';
        $sFieldAlbum = 'album';
        switch ($sType) {
            case 'photo':
                $sModuleName = 'photos';
                $sService = 'perform_photo_upload';
                $sMemAction = 'BX_PHOTOS_ADD';
                $sFieldTitle = 'medTitle';
                $sFieldDesc = 'medDesc';
                $sFieldTags = 'medTags';
                $sFieldCats = 'Categories';
                $sFieldAlbum = 'album';
                $sModuleUnit = 'bx_photos';
                break;
            case 'video':
                $sModuleName = 'videos';
                $sService = 'perform_video_upload';
                $sMemAction = 'BX_VIDEOS_ADD';
                $sModuleUnit = 'bx_videos';
                break;
            case 'music':
                $sModuleName = 'sounds';
                $sService = 'perform_music_upload';
                $sMemAction = 'BX_SOUNDS_ADD';
                $sModuleUnit = 'bx_sounds';
                break;
            default:
                return array();
        }

        if (!($iId = BxDolXMLRPCUtil::checkLogin ($sUser, $sPwd)))
            return new xmlrpcresp(new xmlrpcval(array('error' => new xmlrpcval(1,"int")), "struct"));

        if (!BxDolXMLRPCMedia::_isMembershipEnabledFor($iId, $sMemAction, true))
            return new xmlrpcval ("fail access");

        if (!BxDolService::call($sModuleName, 'is_ext_allowed', array($sExt), 'Uploader'))
            return new xmlrpcval ("fail wrong extension - " . $sExt);

        // write tmp file

        $sTmpFilename = BX_DIRECTORY_PATH_ROOT . "tmp/" . time() . $sType . $iId . '.' . $sExt;
        $f = fopen($sTmpFilename, "wb");
        if (!$f)
            return new xmlrpcval ("fail fopen");
        if (!fwrite ($f, $binData, (int)$iDataLength)) {
            fclose($f);
            return new xmlrpcval ("fail write");
        }
        fclose($f);

        // upload
        $aFileInfo = array();
        $aFileInfo[$sFieldTitle] = $sTitle;
        $aFileInfo[$sFieldDesc] = $sDesc;
        $aFileInfo[$sFieldTags] = $sTags;
        $aFileInfo[$sFieldCats] = 'photo' == $sType ? array ($sAlbum) : $sAlbum;
        $aFileInfo[$sFieldAlbum] = $sAlbum;

        if ('photo' == $sType && BxDolService::call($sModuleName, $sService, array($sTmpFilename, $aFileInfo, 0, $iId), 'Uploader')) {
            return new xmlrpcval ("ok");
        } elseif ('photo' != $sType && ($iFileId = BxDolService::call($sModuleName, $sService, array($sTmpFilename, $aFileInfo, true), 'Uploader'))) {
            $oZ = new BxDolAlerts($sModuleUnit, 'add', $iFileId , $iId);
            $oZ->alert();
            return new xmlrpcval ("ok");
        } else {
            return new xmlrpcval ("fail upload");
        }
    }    

}
