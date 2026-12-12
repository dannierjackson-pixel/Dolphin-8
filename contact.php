<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once( 'inc/header.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'design.inc.php' );
require_once( BX_DIRECTORY_PATH_INC . 'utils.inc.php' );

// A session keeps the honeypot form token and the time the visitor got the form.
if (function_exists('session_status') && session_status() !== PHP_SESSION_ACTIVE)
    @session_start();

// --------------- page variables and login

$_page['name_index'] 	= 16;

check_logged();

$_page['header'] = _t( "_CONTACT_H" );
$_page['header_text'] = _t( "_CONTACT_H1" );

// --------------- page components

$showForm = getParam('enable_contact_form') == 'on' ? true : false ;

$_ni = $_page['name_index'];

if( $showForm ) {
    $_page_cont[$_ni]['page_main_code'] = PageCompPageMainCodeWithForm();
} else {
    $_page_cont[$_ni]['page_main_code'] = PageCompPageMainCode();
}

// --------------- [END] page components

PageCode();

// --------------- page components functions

/**
 * page code function
 */
function PageCompPageMainCode()
{
    global $oTemplConfig;
    return DesignBoxContent( _t('_CONTACT_H1'), MsgBox(_t('_CONTACT')), $oTemplConfig->PageCompThird_db_num);
}

function PageCompPageMainCodeWithForm()
{
    global $oTemplConfig, $site;

    $aForm = array(
        'form_attrs' => array(
            'id' => 'post_us_form',
            'action' => BX_DOL_URL_ROOT . 'contact.php',
            'method' => 'post',
        ),
        'params' => array (
            'db' => array(
                'submit_name' => 'do_submit',
            ),
        ),
        'inputs' => array(
            'name' => array(
                'type' => 'text',
                'name' => 'name',
                'caption' => _t('_Your name'),
                'required' => true,
                'checker' => array(
                    'func' => 'length',
                    'params' => array(1, 150),
                    'error' => _t( '_Name is required' )
                ),
            ),
            'email' => array(
                'type' => 'text',
                'name' => 'email',
                'caption' => _t('_Your email'),
                'required' => true,
                'checker' => array(
                    'func' => 'email',
                    'error' => _t( '_Incorrect Email' )
                ),
            ),
            'message_subject' => array(
                'type' => 'text',
                'name' => 'subject',
                'caption' => _t('_message_subject'),
                'required' => true,
                'checker' => array(
                    'func' => 'length',
                    'params' => array(5, 300),
                    'error' => _t( '_ps_ferr_incorrect_length' )
                ),
            ),
            'message_text' => array(
                'type' => 'textarea',
                'name' => 'body',
                'caption' => _t('_Message text'),
                'required' => true,
                'checker' => array(
                    'func' => 'length',
                    'params' => array(10, 5000),
                    'error' => _t( '_ps_ferr_incorrect_length' )
                ),
            ),
            'captcha' => array(
                'type' => 'captcha',
                'caption' => _t('_Enter what you see'),
                'name' => 'securityImageValue',
                'required' => true,
                'checker' => array(
                    'func' => 'captcha',
                    'error' => _t( '_Incorrect Captcha' ),
                ),
            ),
            'submit' => array(
                'type' => 'submit',
                'name' => 'do_submit',
                'value' => _t('_Submit'),
            ),
        ),
    );

    // Show the captcha only when the captcha service has its keys.
    // The honeypot below protects the form when the captcha is off.
    bx_import('BxDolCaptcha');
    $oCaptcha = BxDolCaptcha::getObjectInstance();
    if (!$oCaptcha || !$oCaptcha->isAvailable())
        unset($aForm['inputs']['captcha']);

    $oForm = new BxTemplFormView($aForm);
    $sForm = $oForm->getCode();
    $oForm->initChecker();
    if ( $oForm->isSubmittedAndValid() ) {
        $aSpamReasons = bx_contact_hp_check();
        if ($aSpamReasons) {
            // Silent reject: show the usual success text and send no mail.
            bx_contact_hp_log($aSpamReasons);
            $sForm = MsgBox(_t('_ADM_PROFILE_SEND_MSG')) . $sForm;
        } else {
            $sSenderName	= process_pass_data($_POST['name'], BX_TAGS_STRIP);
            $sSenderEmail	= process_pass_data($_POST['email'], BX_TAGS_STRIP);
            $sLetterSubject = process_pass_data($_POST['subject'], BX_TAGS_STRIP);
            $sLetterBody	= process_pass_data($_POST['body'], BX_TAGS_STRIP);

            $sLetterBody = $sLetterBody . "\r\n" . '============' . "\r\n" . _t('_from') . ' ' . $sSenderName . "\r\n" . 'with email ' .  $sSenderEmail;

            if (sendMail($site['email'], $sLetterSubject, $sLetterBody)) {
                $sActionKey = '_ADM_PROFILE_SEND_MSG';
            } else {
                $sActionKey = '_Email sent failed';
            }
            if (!isset($_SESSION['bx_contact_sent']) || !is_array($_SESSION['bx_contact_sent']))
                $_SESSION['bx_contact_sent'] = array();
            $_SESSION['bx_contact_sent'][] = time();

            $sActionText = MsgBox(_t($sActionKey));
            $sForm = $sActionText . $sForm;
        }
    }
    else
        $sForm = $oForm->getCode();

    $sForm = bx_contact_hp_inject($sForm, bx_contact_hp_token());

    return DesignBoxContent(_t('_CONTACT_H1'), $sForm, $oTemplConfig->PageCompThird_db_num);
}

// --------------- honeypot functions

/**
 * Make a form token and keep its age in the session.
 */
function bx_contact_hp_token()
{
    if (function_exists('session_status') && session_status() !== PHP_SESSION_ACTIVE)
        return '';

    $sToken = md5(uniqid(mt_rand(), true));
    if (!isset($_SESSION['bx_contact_forms']) || !is_array($_SESSION['bx_contact_forms']))
        $_SESSION['bx_contact_forms'] = array();

    $iNow = time();
    foreach ($_SESSION['bx_contact_forms'] as $sKey => $iTime) {
        if ($iTime < $iNow - 10800)
            unset($_SESSION['bx_contact_forms'][$sKey]);
    }
    $_SESSION['bx_contact_forms'][$sToken] = $iNow;

    return $sToken;
}

/**
 * Add the honeypot fields to the form.
 */
function bx_contact_hp_fields($sToken)
{
    $sToken = htmlspecialchars($sToken, ENT_QUOTES, 'UTF-8');

    return '<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">'
        . '<label for="c_website">Website</label>'
        . '<input type="text" id="c_website" name="c_website" value="" tabindex="-1" autocomplete="off" />'
        . '</div>'
        . '<input type="hidden" name="c_token" value="' . $sToken . '" />'
        . '<input type="hidden" name="c_js" id="c_js" value="" />'
        . '<script type="text/javascript">document.getElementById("c_js").value = "1";</script>';
}

/**
 * Put the honeypot fields inside the form tag.
 */
function bx_contact_hp_inject($sForm, $sToken)
{
    if ('' === $sToken)
        return $sForm;

    $iPos = strpos($sForm, '<form');
    if (false === $iPos)
        return $sForm;
    $iPos = strpos($sForm, '>', $iPos);
    if (false === $iPos)
        return $sForm;

    return substr($sForm, 0, $iPos + 1) . bx_contact_hp_fields($sToken) . substr($sForm, $iPos + 1);
}

/**
 * Check the form for robot signs. Return a list of reasons, or an empty list.
 */
function bx_contact_hp_check()
{
    $aReasons = array();
    $iScore = 0;
    $bSession = function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE;

    // 1. The hidden bait field must stay empty.
    if (!empty($_POST['c_website'])) {
        $iScore += 5;
        $aReasons[] = 'bait';
    }

    // 2. The token must be one we gave to this session. The age is a time trap.
    if ($bSession) {
        $sToken = isset($_POST['c_token']) ? $_POST['c_token'] : '';
        if ('' === $sToken || !isset($_SESSION['bx_contact_forms'][$sToken])) {
            $iScore += 5;
            $aReasons[] = 'token';
        } else {
            $iAge = time() - (int)$_SESSION['bx_contact_forms'][$sToken];
            if ($iAge < 3) {
                $iScore += 5;
                $aReasons[] = 'fast';
            } elseif ($iAge > 10800) {
                $iScore += 2;
                $aReasons[] = 'old';
            }
        }
    }

    // 3. JavaScript must set the marker. Soft signal only.
    if (empty($_POST['c_js'])) {
        $iScore += 1;
        $aReasons[] = 'nojs';
    }

    // 4. Too many links in one message.
    $sText = (isset($_POST['body']) ? $_POST['body'] : '') . ' ' . (isset($_POST['subject']) ? $_POST['subject'] : '');
    if (substr_count(strtolower($sText), 'http') > 3) {
        $iScore += 3;
        $aReasons[] = 'links';
    }

    // 5. Rate limit for this session.
    if ($bSession && isset($_SESSION['bx_contact_sent']) && is_array($_SESSION['bx_contact_sent'])) {
        $iSent = 0;
        foreach ($_SESSION['bx_contact_sent'] as $iTime) {
            if ($iTime > time() - 3600)
                $iSent++;
        }
        if ($iSent >= 5) {
            $iScore += 5;
            $aReasons[] = 'rate';
        }
    }

    return $iScore >= 3 ? $aReasons : array();
}

/**
 * Write a short line about a rejected message.
 */
function bx_contact_hp_log($aReasons)
{
    $sIp = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '-';
    $sLine = date('c') . "\t" . $sIp . "\t" . implode(',', $aReasons) . "\n";
    @file_put_contents(BX_DIRECTORY_PATH_ROOT . 'tmp/contact_spam.log', $sLine, FILE_APPEND);
}
