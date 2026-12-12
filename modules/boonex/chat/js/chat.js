/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 *
 * HTML5 chat client. It talks to modules/?r=chat/ajax with JSON.
 */
(function () {
    'use strict';

    var oCfg = {};
    var eRooms, eRoom, eList, eMessages, eInput, eForm, eName, eCount, eUsers, eError;
    var iRoom = 0, iLast = 0, iTimer = null, bBusy = false;

    function id(s) {
        return document.getElementById(s);
    }

    function post(aData, fDone) {
        aData.csrf_token = oCfg.sToken || '';

        var aParts = [];
        for (var k in aData) {
            if (aData.hasOwnProperty(k))
                aParts.push(encodeURIComponent(k) + '=' + encodeURIComponent(aData[k]));
        }

        var oReq = new XMLHttpRequest();
        oReq.open('POST', oCfg.sUrl, true);
        oReq.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        oReq.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        oReq.onreadystatechange = function () {
            if (4 !== oReq.readyState)
                return;

            var aRes;
            try {
                aRes = JSON.parse(oReq.responseText);
            } catch (e) {
                aRes = {error: 'network'};
            }
            fDone(aRes || {error: 'network'});
        };
        oReq.send(aParts.join('&'));
    }

    function message(aRes) {
        switch (aRes.error) {
            case 'login': return 'You are not logged in. Reload the page.';
            case 'denied': return aRes.message || 'You are not allowed to use the chat.';
            case 'room': return 'This room is closed. Go back to the room list.';
            case 'token': return 'The page is out of date. Reload the page.';
            case 'empty': return 'Please type a message.';
            case 'network': return 'Connection problem. Please try again.';
        }
        return 'Something went wrong. Please try again.';
    }

    function showError(sText) {
        if (!eError)
            return;
        eError.textContent = sText;
        eError.hidden = false;
    }

    function hideError() {
        if (eError)
            eError.hidden = true;
    }

    function loadRooms() {
        iRoom = 0;
        iLast = 0;
        stopPoll();

        eRoom.hidden = true;
        document.getElementById('sys-chat').classList.remove('sys-chat-room-open');
        eList.innerHTML = '<li class="sys-chat-loading">Loading...</li>';

        post({action: 'rooms'}, function (aRes) {
            if (aRes.error) {
                eList.innerHTML = '';
                return showError(message(aRes));
            }

            eList.innerHTML = '';
            if (!aRes.rooms || !aRes.rooms.length) {
                eList.innerHTML = '<li class="sys-chat-loading">No rooms yet.</li>';
                return;
            }

            for (var i = 0; i < aRes.rooms.length; i++)
                eList.appendChild(roomItem(aRes.rooms[i]));
        });
    }

    function roomItem(oRoom) {
        var eItem = document.createElement('li');
        eItem.className = 'sys-chat-room-item';

        var eButton = document.createElement('button');
        eButton.type = 'button';
        eButton.className = 'sys-chat-room-enter';

        var eName = document.createElement('span');
        eName.className = 'sys-chat-room-item-name';
        eName.textContent = oRoom.name + (oRoom.password ? ' (locked)' : '');

        var eCount = document.createElement('span');
        eCount.className = 'sys-chat-room-item-count';
        eCount.textContent = oRoom.users + (1 === oRoom.users ? ' member' : ' members');

        var eDesc = document.createElement('span');
        eDesc.className = 'sys-chat-room-item-desc';
        eDesc.textContent = oRoom.desc || '';

        eButton.appendChild(eName);
        eButton.appendChild(eCount);
        eButton.appendChild(eDesc);
        eButton.onclick = function () {
            joinRoom(oRoom);
        };

        eItem.appendChild(eButton);
        return eItem;
    }

    function joinRoom(oRoom) {
        var sPassword = '';
        if (oRoom.password) {
            sPassword = window.prompt('This room has a password:', '') || '';
            if ('' === sPassword)
                return;
        }

        hideError();
        post({action: 'join', room: oRoom.id, password: sPassword}, function (aRes) {
            if (aRes.error) {
                if ('password' === aRes.error)
                    return showError('Wrong password.');
                return showError(message(aRes));
            }

            iRoom = oRoom.id;
            iLast = 0;

            eRoom.hidden = false;
            document.getElementById('sys-chat').classList.add('sys-chat-room-open');
            eName.textContent = aRes.room.name;
            eMessages.innerHTML = '';
            eInput.value = '';

            renderMessages(aRes.messages);
            renderUsers(aRes.users);

            eInput.focus({preventScroll: true});
            startPoll();
        });
    }

    function renderMessages(aMessages) {
        if (!aMessages)
            return;

        for (var i = 0; i < aMessages.length; i++) {
            var oMsg = aMessages[i];
            if (oMsg.id <= iLast)
                continue;
            eMessages.appendChild(messageItem(oMsg));
            iLast = oMsg.id;
        }

        eMessages.scrollTop = eMessages.scrollHeight;
    }

    function messageItem(oMsg) {
        var eRow = document.createElement('div');
        eRow.className = 'sys-chat-msg' + (oMsg.sender === oCfg.iProfile ? ' sys-chat-msg-mine' : '');

        var eHead = document.createElement('div');
        eHead.className = 'sys-chat-msg-head';

        var eNick = document.createElement('span');
        eNick.className = 'sys-chat-msg-nick';
        eNick.textContent = oMsg.nick;

        var eTime = document.createElement('span');
        eTime.className = 'sys-chat-msg-time';
        eTime.textContent = oMsg.time;

        var eText = document.createElement('div');
        eText.className = 'sys-chat-msg-text';
        eText.textContent = oMsg.text;

        eHead.appendChild(eNick);
        eHead.appendChild(eTime);
        eRow.appendChild(eHead);
        eRow.appendChild(eText);
        return eRow;
    }

    function renderUsers(aUsers) {
        var aNames = [];
        if (aUsers) {
            for (var i = 0; i < aUsers.length; i++)
                aNames.push(aUsers[i].nick);
        }
        eCount.textContent = aNames.length + (1 === aNames.length ? ' member' : ' members');
        eUsers.textContent = aNames.length ? 'Online: ' + aNames.join(', ') : 'Nobody else is here yet.';
    }

    function poll() {
        if (!iRoom || bBusy)
            return;

        bBusy = true;
        post({action: 'poll', room: iRoom, last: iLast}, function (aRes) {
            bBusy = false;
            if (aRes.error) {
                stopPoll();
                return showError(message(aRes));
            }
            renderMessages(aRes.messages);
            renderUsers(aRes.users);
        });
    }

    function startPoll() {
        stopPoll();
        iTimer = window.setInterval(poll, 3000);
    }

    function stopPoll() {
        if (iTimer) {
            window.clearInterval(iTimer);
            iTimer = null;
        }
    }

    function sendMessage() {
        var sText = (eInput.value || '').replace(/^\s+|\s+$/g, '');
        if (!sText || !iRoom)
            return;

        eInput.value = '';
        hideError();
        post({action: 'send', room: iRoom, text: sText}, function (aRes) {
            if (aRes.error) {
                eInput.value = sText;
                return showError(message(aRes));
            }
            if (aRes.message)
                renderMessages([aRes.message]);
        });
    }

    function leaveRoom() {
        if (!iRoom)
            return;

        var iOld = iRoom;
        stopPoll();
        post({action: 'leave', room: iOld}, function () {});
        loadRooms();
    }

    function beaconLeave() {
        if (!iRoom || !navigator.sendBeacon)
            return;

        var sBody = 'action=leave&room=' + encodeURIComponent(iRoom)
            + '&csrf_token=' + encodeURIComponent(oCfg.sToken || '');
        navigator.sendBeacon(oCfg.sUrl, new Blob([sBody], {type: 'application/x-www-form-urlencoded'}));
    }

    function init() {
        oCfg = window.oSysChatConfig || {};
        if (!oCfg.sUrl)
            return;

        eRooms = id('sys-chat-rooms');
        if (!eRooms)
            return;

        eRoom = id('sys-chat-room');
        eList = id('sys-chat-room-list');
        eMessages = id('sys-chat-messages');
        eInput = id('sys-chat-input');
        eForm = id('sys-chat-form');
        eName = id('sys-chat-room-name');
        eCount = id('sys-chat-room-count');
        eUsers = id('sys-chat-users');
        eError = id('sys-chat-error');

        eForm.onsubmit = function (e) {
            e.preventDefault();
            sendMessage();
        };
        id('sys-chat-leave').onclick = leaveRoom;
        id('sys-chat-back').onclick = leaveRoom;
        window.addEventListener('beforeunload', beaconLeave);

        loadRooms();
    }

    if ('loading' === document.readyState)
        document.addEventListener('DOMContentLoaded', init);
    else
        init();
}());
