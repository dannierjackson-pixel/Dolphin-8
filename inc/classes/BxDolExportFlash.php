<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolExport');

class BxDolExportFlash extends BxDolExport
{
    protected function __construct($aSystem)
    {
        parent::__construct($aSystem);
        $this->_aTables = array(
            'RayBoardBoards' => '`OwnerID` = {profile_id}',
            'RayBoardUsers' => '`User` = {profile_id}',

            'RayChatHistory' => '`Sender` = {profile_id}',
            'RayChatMessages' => '`Sender` = {profile_id}',
            'RayChatProfiles' => '`ID` = {profile_id}',
            'RayChatRoomsUsers' => '`User` = {profile_id}',
            
            'RayImContacts' => '`SenderID` = {profile_id}',
            'RayImPendings' => '`SenderID` = {profile_id}',

            'RayMp3Files' => '`Owner` = {profile_id}',

            'RayVideoFiles' => '`Owner` = {profile_id}',

            'RayVideo_commentsFiles' => '`Owner` = {profile_id}',
        );
        $this->_sFilesBaseDir = 'flash/modules/';
        $this->_aTablesWithFiles = array(
            'RayMp3Files' => array( // table name
                'ID' => array ( // field name
                    '.mp3', '.ogg', // prefixes & extensions                    
                ),
            ),
            'RayVideoFiles' => array( // table name
                'ID' => array ( // field name
                    '.m4v', '.mp4', '.webm', '.flv', '.jpg', '_small.jpg', '_small_2x.jpg', // prefixes & extensions
                ),
            ),
            'RayVideo_commentsFiles' => array( // table name
                'ID' => array ( // field name
                    '.m4v', '.mp4', '.webm', '.flv', '.jpg', '_small.jpg', '_small_2x.jpg', // prefixes & extensions
                ),
            ),
        );
    }

    protected function _getFilePath($sTableName, $sField, $sFileName, $sPrefix, $sExt)
    {
        switch ($sTableName) {
        case 'RayMp3Files':
            $sNew = 'modules/boonex/sounds/data/files/';
            $sOld = 'mp3/files/';
            break;
        case 'RayVideoFiles':
            $sNew = 'modules/boonex/videos/data/files/';
            $sOld = 'video/files/';
            break;
        case 'RayVideo_commentsFiles':
            $sNew = 'modules/boonex/html5av/data/video_comments/';
            $sOld = 'video_comments/files/';
            break;
        default:
            return $this->_sFilesBaseDir . (is_string($sPrefix) ? $sPrefix : '') . $sFileName . $sExt;
        }

        if (file_exists(BX_DIRECTORY_PATH_ROOT . $sNew . $sFileName . $sExt))
            return $sNew . $sFileName . $sExt;

        return $this->_sFilesBaseDir . $sOld . $sFileName . $sExt;
    }
}
