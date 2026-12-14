<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

//--- BX_DOL_PG_ALL comes from this file.
require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolPrivacy.php');

/**
 * A picture that a member puts in a Post or a Blog text.
 * The picture is saved as a normal photo of the author, in the album "My Post Photos".
 * The profile Photos page shows it too.
 */
class BxDolPostPhotos
{
    const ALBUM_NAME = 'My Post Photos';
    const ALBUM_URI = 'My-Post-Photos'; // uriFilter('My Post Photos')
    const MAX_SIZE = 8388608; // 8 MB

    /**
     * Save one uploaded picture.
     * @return array array('id' => .., 'url' => .., 'name' => ..) or array('error' => ..)
     */
    public static function add ($sTmpFile, $iOwner)
    {
        $iOwner = (int)$iOwner;
        if (!$iOwner)
            return array('error' => _t('_LOGIN_REQUIRED_AE1'));

        if (empty($sTmpFile) || !is_uploaded_file($sTmpFile) || !is_file($sTmpFile))
            return array('error' => _t('_sys_txt_upload_failed'));

        if (filesize($sTmpFile) > self::MAX_SIZE)
            return array('error' => _t('_sys_txt_upload_failed'));

        $aSize = @getimagesize($sTmpFile);
        if (!$aSize)
            return array('error' => _t('_sys_txt_wrong_file_extension'));

        switch ($aSize[2]) {
            case IMAGETYPE_JPEG: $sExt = 'jpg'; break;
            case IMAGETYPE_PNG:  $sExt = 'png'; break;
            case IMAGETYPE_GIF:  $sExt = 'gif'; break;
            default:
                return array('error' => _t('_sys_txt_wrong_file_extension'));
        }

        $sPath = BX_DIRECTORY_PATH_ROOT . 'modules/boonex/photos/data/files/';
        if (!is_dir($sPath) || !is_writable($sPath))
            return array('error' => _t('_sys_txt_upload_failed'));

        $sTitle = 'Post photo ' . date('Y-m-d H:i');
        $aData = array(
            'Owner'      => $iOwner,
            'Ext'        => $sExt,
            'Size'       => $aSize[0] . 'x' . $aSize[1],
            'Title'      => $sTitle,
            'Uri'        => uriGenerate($sTitle, 'bx_photos_main', 'Uri'),
            'Desc'       => '',
            'Tags'       => '',
            'Categories' => '',
            'Date'       => time(),
            'Status'     => 'approved',
            'Hash'       => md5(microtime() . mt_rand()),
        );

        $sFields = $sValues = '';
        foreach ($aData as $sField => $mixedValue) {
            $sFields .= '`' . $sField . '`, ';
            $sValues .= "'" . process_db_input($mixedValue, BX_TAGS_STRIP) . "', ";
        }

        $sSql = "INSERT INTO `bx_photos_main` (" . rtrim($sFields, ', ') . ") VALUES (" . rtrim($sValues, ', ') . ")";
        if (!db_res($sSql))
            return array('error' => _t('_sys_txt_upload_failed'));

        $iId = (int)db_last_id();
        if (!$iId)
            return array('error' => _t('_sys_txt_upload_failed'));

        $sOriginal = $sPath . $iId . '.' . $sExt;
        if (!move_uploaded_file($sTmpFile, $sOriginal)) {
            db_res("DELETE FROM `bx_photos_main` WHERE `ID` = " . $iId);
            return array('error' => _t('_sys_txt_upload_failed'));
        }
        @chmod($sOriginal, 0644);

        //--- The same sizes that the Photos module makes.
        imageResize($sOriginal, $sPath . $iId . '_m.jpg', 600, 600, true);
        imageResize($sOriginal, $sPath . $iId . '_t.jpg', 240, 240, true, true);
        imageResize($sOriginal, $sPath . $iId . '_t_2x.jpg', 480, 480, true, true);
        imageResize($sOriginal, $sPath . $iId . '_rt.jpg', 64, 64, true, true);
        imageResize($sOriginal, $sPath . $iId . '_ri.jpg', 32, 32, true, true);

        //--- The medium picture is the one that the text shows.
        if (!is_file($sPath . $iId . '_m.jpg')) {
            self::_removeFiles($iId, $sExt, $sPath);
            db_res("DELETE FROM `bx_photos_main` WHERE `ID` = " . $iId);
            return array('error' => _t('_sys_txt_upload_failed'));
        }

        self::_addToAlbum($iId, $iOwner);

        return array('id' => $iId, 'url' => self::getUrl($iId), 'name' => $sTitle);
    }

    /**
     * Get the web address of the picture.
     * The Photos module sends the file, because the data folder is closed to direct reading.
     */
    public static function getUrl ($iId)
    {
        $aPhoto = BxDolService::call('photos', 'get_photo_array', array((int)$iId, 'file'), 'Search');
        return is_array($aPhoto) && !empty($aPhoto['file']) ? $aPhoto['file'] : '';
    }

    /**
     * True when the picture belongs to this profile.
     */
    public static function checkOwn ($iId, $iOwner)
    {
        $iId = (int)$iId;
        $iOwner = (int)$iOwner;
        if (!$iId || !$iOwner)
            return false;

        $iFound = (int)db_value("SELECT COUNT(*) FROM `bx_photos_main` WHERE `ID` = $iId AND `Owner` = $iOwner", array(), false);
        return $iFound > 0;
    }

    /**
     * Remove the files of a picture that was not saved.
     */
    protected static function _removeFiles ($iId, $sExt, $sPath)
    {
        $aFiles = array(
            $iId . '.' . $sExt,
            $iId . '_m.jpg',
            $iId . '_t.jpg',
            $iId . '_t_2x.jpg',
            $iId . '_rt.jpg',
            $iId . '_ri.jpg',
        );
        foreach ($aFiles as $sName) {
            if (is_file($sPath . $sName))
                @unlink($sPath . $sName);
        }
    }

    /**
     * Give the album "My Post Photos" of the author.
     * Make the album again if it is missing, so the album always exists.
     * The album is a normal album, but a member cannot delete it (see BxDolAlbums::isProtectedAlbum).
     * @return int album id, or 0 on error
     */
    public static function ensureAlbum ($iOwner)
    {
        $iOwner = (int)$iOwner;
        if (!$iOwner)
            return 0;

        bx_import('BxDolAlbums');
        $oAlbums = new BxDolAlbums('bx_photos');

        $aAlbum = $oAlbums->getAlbumInfo(array('fileUri' => self::ALBUM_URI, 'owner' => $iOwner), array('ID', 'AllowAlbumView', 'Status'));
        if (is_array($aAlbum) && !empty($aAlbum['ID'])) {
            $iAlbumId = (int)$aAlbum['ID'];

            //--- Put back the standard settings if the album was changed.
            if ($aAlbum['AllowAlbumView'] != BX_DOL_PG_ALL || $aAlbum['Status'] != 'active')
                $oAlbums->updateAlbumById($iAlbumId, array(
                    'Owner'          => $iOwner,
                    'AllowAlbumView' => BX_DOL_PG_ALL,
                    'Status'         => 'active',
                ));

            return $iAlbumId;
        }

        return (int)$oAlbums->addAlbum(array(
            'caption'        => self::ALBUM_NAME,
            'owner'          => $iOwner,
            'AllowAlbumView' => BX_DOL_PG_ALL,
        ), false);
    }

    /**
     * Put the picture in the album "My Post Photos" of the author.
     */
    protected static function _addToAlbum ($iId, $iOwner)
    {
        bx_import('BxDolAlbums');
        $oAlbums = new BxDolAlbums('bx_photos');
        if (!$oAlbums)
            return;

        $iAlbumId = self::ensureAlbum($iOwner);
        if ($iAlbumId)
            $oAlbums->addObject($iAlbumId, (int)$iId, true);
    }
}
