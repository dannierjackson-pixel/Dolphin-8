<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

class BxMsgModule extends BxDolModule
{
    /**
     * Constructor
     */
    function __construct($aModule)
    {
        parent::__construct($aModule);

        //--- Define Membership Actions ---//
        $aActions = $this->_oDb->getMembershipActions();
        foreach($aActions as $aAction) {
            $sName = 'ACTION_ID_' . strtoupper(str_replace(' ', '_', $aAction['name']));
            if(!defined($sName))
                define($sName, $aAction['id']);
        }
    }

    function actionGetInvitation()
    {
        $aForm = array(
            'form_attrs' => array(
                'name' => 'invitation_form'
            ),
            'params' => array(
                'remove_form' => true
            ),
            'inputs' => array(
                array(
                    'type' => 'input_set',
                    'colspan' => true,
                    0 => array(
                        'type' => 'button',
                        'name' => 'accept',
                        'value' => _t("_messenger_invitation_accept"),
                        'attrs' => array(
                            'class' => 'bx-btn-small',
                            'onclick' => 'BxMsgPerformAction("__sender_id__", "accept");'
                        )
                    ),
                    1 => array(
                        'type' => 'button',
                        'name' => 'decline',
                        'value' => _t("_messenger_invitation_decline"),
                        'attrs' => array(
                            'class' => 'bx-btn-small',
                            'onclick' => 'BxMsgPerformAction("__sender_id__", "decline");'
                        )
                    ),
                    2 => array(
                        'type' => 'button',
                        'name' => 'block',
                        'value' => _t("_messenger_invitation_block"),
                        'attrs' => array(
                            'class' => 'bx-btn-small',
                            'onclick' => 'BxMsgPerformAction("__sender_id__", "block");'
                        )
                    ),
                    3 => array(
                        'type' => 'button',
                        'name' => 'report',
                        'value' => _t("_messenger_invitation_report"),
                        'attrs' => array(
                            'class' => 'bx-btn-small',
                            'onclick' => 'BxMsgPerformAction("__sender_id__", "spam");'
                        )
                    )
                )
            )
        );

        $oForm = new BxTemplFormView($aForm);

        $aVariables = array(
            'invitation_buttons' => $oForm->getCode()
        );
        $sResult = $this->_oTemplate->parseHtmlByName("invitation.html", $aVariables);
        return $sResult;
    }

    function getMessenger($iSndId, $sSndPassword, $iRspId)
    {
        // The old video chat used the Flash server. Dolphin 8 removed that server.
        return MsgBox('Messenger is not available in Dolphin 8. The old Flash server is removed.');
    }

    function actionGetThumbnail($iId)
    {
        return get_member_thumbnail($iId, "left");
    }

    function serviceGetInvitation()
    {
        // The old invitation poll used the Flash server. Do not add it to pages.
        return '';
    }

    function serviceGetActionLink($iMemberId, $iProfileId)
    {
        // The old video chat action used the Flash server.
        return '';
    }
}
