<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Backend of the HTML5 chat. It reads and writes the same chat tables
 * (RayChatRooms, RayChatRoomsUsers, RayChatMessages) as the old Flash client.
 * No Flash and no extra tables are used.
 */
class BxChatHtml5
{
    const USERS_TTL = 60;    // a member counts as present in a room for 60 seconds
    const MESSAGES_TTL = 86400; // text messages older than one day are removed
    const MAX_MESSAGES = 80;    // messages sent to the page per request
    const MAX_TEXT = 500;       // longest message

    var $_oDb;

    function __construct()
    {
        require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModuleDb.php');
        $this->_oDb = new BxDolModuleDb();
    }

    /**
     * List of open rooms with the number of members inside.
     */
    function getRooms()
    {
        $this->_createLobbyIfEmpty();

        $aRows = $this->_oDb->getAll(
            "SELECT `r`.`ID`, `r`.`Name`, `r`.`Desc`, `r`.`Password`,
                    (SELECT COUNT(DISTINCT `ru`.`User`) FROM `RayChatRoomsUsers` AS `ru`
                     WHERE `ru`.`Room`=`r`.`ID` AND `ru`.`Status`='normal' AND `ru`.`When`>?) AS `Users`
             FROM `RayChatRooms` AS `r`
             WHERE `r`.`Status`='normal'
             ORDER BY `r`.`ID` ASC",
            array(time() - self::USERS_TTL));

        $aRooms = array();
        foreach ($aRows as $aRow)
            $aRooms[] = $this->_roomToArray($aRow);
        return $aRooms;
    }

    /**
     * Enter a room and return its last messages and members.
     */
    function joinRoom($iRoomId, $sPassword = '')
    {
        $aRoom = $this->_getRoom($iRoomId);
        if (!$aRoom)
            return array('error' => 'room');

        if ('' != $aRoom['Password'] && $aRoom['Password'] !== (string)$sPassword)
            return array('error' => 'password');

        $this->_touchUser($iRoomId);
        $this->_cleanup();

        return array(
            'room' => $this->_roomToArray($aRoom),
            'messages' => $this->_getMessages($iRoomId, 0, true),
            'users' => $this->_getUsers($iRoomId),
        );
    }

    /**
     * New messages and members since the last call.
     */
    function getUpdates($iRoomId, $iLastId = 0)
    {
        if (!$this->_getRoom($iRoomId))
            return array('error' => 'room');

        $this->_touchUser($iRoomId);

        return array(
            'messages' => $this->_getMessages($iRoomId, $iLastId),
            'users' => $this->_getUsers($iRoomId),
        );
    }

    /**
     * Store one text message and return it.
     */
    function sendMessage($iRoomId, $sText)
    {
        if (!$this->_getRoom($iRoomId))
            return array('error' => 'room');

        $sText = trim(strip_tags((string)$sText));
        if ('' === $sText)
            return array('error' => 'empty');

        if (function_exists('mb_substr')) {
            if (mb_strlen($sText, 'UTF-8') > self::MAX_TEXT)
                $sText = mb_substr($sText, 0, self::MAX_TEXT, 'UTF-8');
        } else if (strlen($sText) > self::MAX_TEXT * 4) {
            $sText = substr($sText, 0, self::MAX_TEXT * 4);
        }

        $this->_touchUser($iRoomId);

        $this->_oDb->query(
            "INSERT INTO `RayChatMessages` (`Room`, `SndRcp`, `Sender`, `Recipient`, `Whisper`, `Message`, `Style`, `Type`, `When`)
             VALUES (?, '', ?, '', 'false', ?, '', 'text', ?)",
            array((int)$iRoomId, (string)getLoggedId(), $sText, time()));

        $iId = (int)db_last_id();
        $aRow = $this->_oDb->getRow(
            "SELECT `m`.`ID`, `m`.`Sender`, `m`.`Message`, `m`.`When`, `p`.`NickName`
             FROM `RayChatMessages` AS `m`
             LEFT JOIN `Profiles` AS `p` ON `p`.`ID`=`m`.`Sender`
             WHERE `m`.`ID`=? LIMIT 1",
            array($iId));

        return array('message' => $aRow ? $this->_messageToArray($aRow) : null);
    }

    /**
     * Mark the member as gone from the room.
     */
    function leaveRoom($iRoomId)
    {
        $this->_oDb->query(
            "UPDATE `RayChatRoomsUsers` SET `When`=?, `Status`='delete' WHERE `Room`=? AND `User`=?",
            array(time(), (int)$iRoomId, (string)getLoggedId()));

        return array('result' => true);
    }

    //--- Private methods ---//

    function _getRoom($iRoomId)
    {
        return $this->_oDb->getRow(
            "SELECT * FROM `RayChatRooms` WHERE `ID`=? AND `Status`='normal' LIMIT 1",
            array((int)$iRoomId));
    }

    function _createLobbyIfEmpty()
    {
        $iCount = (int)$this->_oDb->getOne("SELECT COUNT(`ID`) FROM `RayChatRooms` WHERE `Status`='normal'");
        if (0 == $iCount) {
            $iNow = time();
            $this->_oDb->query(
                "INSERT INTO `RayChatRooms` (`Name`, `OwnerID`, `Desc`, `When`, `Status`)
                 VALUES ('Lobby', '0', 'Welcome to our chat!', ?, 'normal')",
                array($iNow));
        }
    }

    function _touchUser($iRoomId)
    {
        $sUserId = (string)getLoggedId();
        $iId = (int)$this->_oDb->getOne(
            "SELECT `ID` FROM `RayChatRoomsUsers` WHERE `Room`=? AND `User`=? LIMIT 1",
            array((int)$iRoomId, $sUserId));

        if ($iId)
            $this->_oDb->query(
                "UPDATE `RayChatRoomsUsers` SET `When`=?, `Status`='normal' WHERE `ID`=?",
                array(time(), $iId));
        else
            $this->_oDb->query(
                "INSERT INTO `RayChatRoomsUsers` (`Room`, `User`, `When`, `Status`) VALUES (?, ?, ?, 'normal')",
                array((int)$iRoomId, $sUserId, time()));
    }

    function _cleanup()
    {
        $iOld = time() - self::MESSAGES_TTL;
        $this->_oDb->query("DELETE FROM `RayChatMessages` WHERE `Type`='text' AND `When`<?", array($iOld));
        $this->_oDb->query("DELETE FROM `RayChatRoomsUsers` WHERE `Status`='delete' AND `When`<?", array($iOld));
    }

    function _getMessages($iRoomId, $iFromId = 0, $bLast = false)
    {
        $aRows = $this->_oDb->getAll(
            "SELECT `m`.`ID`, `m`.`Sender`, `m`.`Message`, `m`.`When`, `p`.`NickName`
             FROM `RayChatMessages` AS `m`
             LEFT JOIN `Profiles` AS `p` ON `p`.`ID`=`m`.`Sender`
             WHERE `m`.`Room`=? AND `m`.`Type`='text' AND `m`.`ID`>?
             ORDER BY `m`.`ID` " . ($bLast ? 'DESC' : 'ASC') . "
             LIMIT " . self::MAX_MESSAGES,
            array((int)$iRoomId, (int)$iFromId));

        if ($bLast)
            $aRows = array_reverse($aRows);

        $aMessages = array();
        foreach ($aRows as $aRow)
            $aMessages[] = $this->_messageToArray($aRow);
        return $aMessages;
    }

    function _getUsers($iRoomId)
    {
        $aRows = $this->_oDb->getAll(
            "SELECT `ru`.`User` AS `ID`, `p`.`NickName`
             FROM `RayChatRoomsUsers` AS `ru`
             LEFT JOIN `Profiles` AS `p` ON `p`.`ID`=`ru`.`User`
             WHERE `ru`.`Room`=? AND `ru`.`Status`='normal' AND `ru`.`When`>?
             ORDER BY `p`.`NickName` ASC",
            array((int)$iRoomId, time() - self::USERS_TTL));

        $aUsers = array();
        foreach ($aRows as $aRow)
            $aUsers[] = array(
                'id' => (int)$aRow['ID'],
                'nick' => !empty($aRow['NickName']) ? $aRow['NickName'] : 'Member',
            );
        return $aUsers;
    }

    function _roomToArray($aRow)
    {
        return array(
            'id' => (int)$aRow['ID'],
            'name' => stripslashes($aRow['Name']),
            'desc' => stripslashes($aRow['Desc']),
            'password' => '' != $aRow['Password'] ? 1 : 0,
            'users' => isset($aRow['Users']) ? (int)$aRow['Users'] : 0,
        );
    }

    function _messageToArray($aRow)
    {
        return array(
            'id' => (int)$aRow['ID'],
            'sender' => (int)$aRow['Sender'],
            'nick' => !empty($aRow['NickName']) ? $aRow['NickName'] : 'Member',
            'text' => $aRow['Message'],
            'time' => date('H:i', (int)$aRow['When']),
        );
    }
}
