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

bx_import('BxDolModuleTemplate');

class BxFmadserverTemplate extends BxDolModuleTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        parent::__construct($oConfig, $oDb);
    }

    /**
     * Show one normal site page with the Dolphin 8 header and footer.
     * The selected Dolphin theme is used automatically.
     */
    function defaultPage($sTitle, $sContent, $iPageIndex = 7)
    {
        global $_page, $_page_cont;

        $_page['name_index'] = (int)$iPageIndex;

        $_page['header'] = $sTitle ? $sTitle : $GLOBALS['site']['title'];
        $_page['header_text'] = $sTitle;

        $_page_cont[$_page['name_index']]['page_main_code'] = $sContent;

        PageCode();
    }

    /**
     * Wrap an ad server page in the Dolphin content area with the ad server navigation.
     */
    function renderAppPage($sTitle, $sActive, $aUser, $sContent)
    {
        $this->addCss('fmadserver.css');

        $bAdmin = is_array($aUser) && (($aUser['role'] ?? '') === 'admin');
        $aActiveMap = array(
            'login.php' => 'login',
            'register.php' => 'register',
            'dashboard.php' => 'dashboard',
            'ads.php' => 'ads',
            'ad.php' => 'ads',
            'edit-ad.php' => 'ads',
            'create-ad.php' => 'createAd',
            'account.php' => 'account',
            'top-up.php' => 'topUp',
            'top-up-success.php' => 'topUp',
            'admin-overview.php' => 'adminOverview',
            'admin-ads.php' => 'adminAds',
            'admin-users.php' => 'adminUsers',
            'admin-user.php' => 'adminUsers',
        );
        $sActiveKey = $aActiveMap[$sActive] ?? '';

        if (is_array($aUser)) {
            $aNav = array(
                'dashboard' => _t('_bx_fmadserver_nav_dashboard'),
                'ads' => $bAdmin ? _t('_bx_fmadserver_nav_all_ads') : _t('_bx_fmadserver_nav_my_ads'),
                'createAd' => _t('_bx_fmadserver_nav_create_ad'),
                'topUp' => _t('_bx_fmadserver_nav_top_up'),
                'account' => _t('_bx_fmadserver_nav_account'),
            );
            if ($bAdmin) {
                $aNav['adminAds'] = _t('_bx_fmadserver_nav_review_ads');
                $aNav['adminUsers'] = _t('_bx_fmadserver_nav_advertisers');
                $aNav['adminOverview'] = _t('_bx_fmadserver_nav_admin_overview');
            }
            $sHomeAction = 'dashboard';
        } else {
            $aNav = array(
                'login' => _t('_bx_fmadserver_nav_login'),
                'register' => _t('_bx_fmadserver_nav_register'),
            );
            $sHomeAction = 'login';
        }

        $sNav = '';
        foreach ($aNav as $sAction => $sLabel) {
            $sCurrent = ($sActiveKey === $sAction) ? ' aria-current="page"' : '';
            $sNav .= '<li><a href="' . fmads_h(fmads_url($sAction)) . '"' . $sCurrent . '>'
                . fmads_h($sLabel) . '</a></li>';
        }

        if (is_array($aUser)) {
            $sNav .= '<li><form method="post" action="' . fmads_h(fmads_url('logout')) . '">'
                . '<input type="hidden" name="csrf" value="' . fmads_h(fmads_csrf_token()) . '">'
                . '<button type="submit">' . fmads_h(_t('_bx_fmadserver_nav_logout')) . '</button>'
                . '</form></li>';
        }

        $sHtml = '<div class="bx-fmadserver">'
            . '<div class="bx-fm-app-header">'
            . '<div class="bx-fm-brand"><a href="' . fmads_h(fmads_url($sHomeAction)) . '">FM Ad Server</a></div>'
            . '<nav class="bx-fm-app-nav"><ul>' . $sNav . '</ul></nav>'
            . '</div>'
            . '<div class="bx-fm-app-body">' . $sContent . '</div>'
            . '<div class="bx-fm-credit">' . fmads_h(_t('_bx_fmadserver_credit')) . '</div>'
            . '</div>';

        $this->defaultPage($sTitle, $sHtml);
    }

    /**
     * Show an error inside the Dolphin header and footer.
     */
    function errorPage($iStatus, $sTitle, $sMessage, $aUser = null)
    {
        http_response_code((int)$iStatus);

        if (is_array($aUser)) {
            $sBackAction = (($aUser['role'] ?? '') === 'admin') ? 'adminOverview' : 'dashboard';
        } else {
            $sBackAction = 'login';
        }

        $sContent = '<h1>' . fmads_h($sTitle) . '</h1>'
            . '<p class="err">' . fmads_h($sMessage) . '</p>'
            . '<p><a href="' . fmads_h(fmads_url($sBackAction)) . '">Back</a></p>';

        $this->renderAppPage($sTitle, '', $aUser, $sContent);
        exit;
    }

    /**
     * Show one admin page in the Dolphin admin template.
     */
    function showAdminPage($sTitle, $sContent)
    {
        global $_page, $_page_cont;

        $iNameIndex = 9;
        $_page = array(
            'name_index' => $iNameIndex,
            'css_name' => array(),
            'js_name' => array(),
            'header' => $sTitle,
            'header_text' => $sTitle,
        );
        $_page_cont[$iNameIndex]['page_main_code'] = $sContent;

        PageCodeAdmin();
    }

    /**
     * Admin Dashboard form for the ad server admin account and Stripe settings.
     */
    function adminSettingsHtml($aData)
    {
        $sMsg = '';
        if (!empty($aData['saved']))
            $sMsg .= '<div class="bx-fmadm-msg bx-fmadm-ok">' . fmads_h(_t('_bx_fmadserver_admin_saved')) . '</div>';
        if (!empty($aData['error']))
            $sMsg .= '<div class="bx-fmadm-msg bx-fmadm-err">' . fmads_h($aData['error']) . '</div>';

        $sAdminNote = !empty($aData['admin_exists'])
            ? _t('_bx_fmadserver_admin_account_exists', fmads_h($aData['admin_email_saved']))
            : _t('_bx_fmadserver_admin_account_missing');

        $sStripeSecretStatus = !empty($aData['stripe_secret_set'])
            ? _t('_bx_fmadserver_stripe_configured') : _t('_bx_fmadserver_stripe_not_configured');
        $sStripePublishableStatus = !empty($aData['stripe_publishable_set'])
            ? _t('_bx_fmadserver_stripe_configured') : _t('_bx_fmadserver_stripe_not_configured');
        $sStripeWebhookStatus = !empty($aData['stripe_webhook_set'])
            ? _t('_bx_fmadserver_stripe_configured') : _t('_bx_fmadserver_stripe_not_configured');

        $sIframe = '<iframe data-ad-src="' . fmads_h(fmads_url('serveAd', array('zone' => 'main')))
            . '" data-desktop-zone="main" data-mobile-zone="mobile" title="Advertisement" loading="lazy" style="border:0;width:100%;height:250px;"></iframe>';
        $sScript = '<script src="' . fmads_h(fmads_module_asset('js/ad-slot.js')) . '" defer></script>';
        $sArticlesIframe = fmads_articles_iframe_html();
        $sArticlesChecked = !empty($aData['articles_iframe_enabled']) ? ' checked' : '';
        $sGeoSource = (($aData['geo_source'] ?? 'traffic') === 'local') ? 'local' : 'traffic';
        $sGeoTrafficChecked = $sGeoSource === 'local' ? '' : ' checked';
        $sGeoLocalChecked = $sGeoSource === 'local' ? ' checked' : '';
        $sGeoStatus = (string)($aData['geo_status'] ?? '');

        return '<style>'
            . '.bx-fmadm{max-width:860px;font-size:14px;line-height:1.5;}'
            . '.bx-fmadm h2{font-size:18px;margin:22px 0 6px;}'
            . '.bx-fmadm p{margin:6px 0;}'
            . '.bx-fmadm .bx-fmadm-section{border:1px solid #d7d7d7;border-radius:6px;padding:14px 18px;margin:14px 0;background:#fff;}'
            . '.bx-fmadm label{display:block;font-weight:bold;margin:12px 0 4px;}'
            . '.bx-fmadm input[type="text"],.bx-fmadm input[type="email"],.bx-fmadm input[type="password"]{width:100%;max-width:520px;padding:8px 10px;border:1px solid #bbb;border-radius:4px;box-sizing:border-box;}'
            . '.bx-fmadm .bx-fmadm-note{color:#666;font-size:12px;margin:2px 0 0;}'
            . '.bx-fmadm .bx-fmadm-status{display:inline-block;font-size:12px;padding:1px 8px;border-radius:999px;border:1px solid #bbb;margin-left:6px;vertical-align:middle;}'
            . '.bx-fmadm .bx-fmadm-status-set{background:#e8f5e9;border-color:#a0d0a8;color:#060;}'
            . '.bx-fmadm .bx-fmadm-status-unset{background:#f4f4f4;color:#666;}'
            . '.bx-fmadm .bx-fmadm-msg{padding:10px 14px;border-radius:4px;margin:10px 0;}'
            . '.bx-fmadm .bx-fmadm-ok{background:#e8f5e9;border:1px solid #a0d0a8;}'
            . '.bx-fmadm .bx-fmadm-err{background:#fde8e8;border:1px solid #e0a0a0;}'
            . '.bx-fmadm .bx-fmadm-code{background:#f5f5f5;border:1px solid #ddd;border-radius:4px;padding:10px;overflow:auto;white-space:pre-wrap;font-family:Consolas,monospace;font-size:12px;}'
            . '.bx-fmadm .bx-fmadm-check{display:flex;align-items:center;gap:8px;}'
            . '.bx-fmadm .bx-fmadm-check input[type="checkbox"]{width:auto;margin:0;}'
            . '.bx-fmadm .bx-fmadm-btn{margin-top:16px;padding:9px 18px;cursor:pointer;}'
            . '</style>'
            . '<div class="bx-fmadm">'
            . '<h1>' . fmads_h(_t('_bx_fmadserver_admin_header')) . '</h1>'
            . $sMsg
            . '<form method="post" action="' . fmads_h(fmads_url('administration')) . '" autocomplete="off">'
            . '<input type="hidden" name="csrf" value="' . fmads_h(fmads_csrf_token()) . '">'

            . '<div class="bx-fmadm-section">'
            . '<h2>' . fmads_h(_t('_bx_fmadserver_admin_account_section')) . '</h2>'
            . '<p class="bx-fmadm-note">' . $sAdminNote . '</p>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_admin_account_desc')) . '</p>'
            . '<label for="fmads_admin_name">' . fmads_h(_t('_bx_fmadserver_admin_username')) . '</label>'
            . '<input id="fmads_admin_name" type="text" name="admin_name" maxlength="100" required value="' . fmads_h($aData['admin_name']) . '">'
            . '<label for="fmads_admin_email">' . fmads_h(_t('_bx_fmadserver_admin_email')) . '</label>'
            . '<input id="fmads_admin_email" type="email" name="admin_email" maxlength="254" required value="' . fmads_h($aData['admin_email']) . '">'
            . '<label for="fmads_admin_password">' . fmads_h(_t('_bx_fmadserver_admin_password')) . '</label>'
            . '<input id="fmads_admin_password" type="password" name="admin_password" minlength="12" autocomplete="new-password" value="">'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_admin_password_desc')) . '</p>'
            . '</div>'

            . '<div class="bx-fmadm-section">'
            . '<h2>' . fmads_h(_t('_bx_fmadserver_stripe_section')) . '</h2>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_stripe_desc')) . '</p>'
            . '<label for="fmads_stripe_secret">' . fmads_h(_t('_bx_fmadserver_stripe_secret'))
            . '<span class="bx-fmadm-status ' . (!empty($aData['stripe_secret_set']) ? 'bx-fmadm-status-set' : 'bx-fmadm-status-unset') . '">' . fmads_h($sStripeSecretStatus) . '</span></label>'
            . '<input id="fmads_stripe_secret" type="password" name="stripe_secret_key" autocomplete="off" value="">'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_stripe_secret_desc')) . '</p>'
            . '<label for="fmads_stripe_publishable">' . fmads_h(_t('_bx_fmadserver_stripe_publishable'))
            . '<span class="bx-fmadm-status ' . (!empty($aData['stripe_publishable_set']) ? 'bx-fmadm-status-set' : 'bx-fmadm-status-unset') . '">' . fmads_h($sStripePublishableStatus) . '</span></label>'
            . '<input id="fmads_stripe_publishable" type="text" name="stripe_publishable_key" autocomplete="off" value="">'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_stripe_publishable_desc')) . '</p>'
            . '<label for="fmads_stripe_webhook">' . fmads_h(_t('_bx_fmadserver_stripe_webhook'))
            . '<span class="bx-fmadm-status ' . (!empty($aData['stripe_webhook_set']) ? 'bx-fmadm-status-set' : 'bx-fmadm-status-unset') . '">' . fmads_h($sStripeWebhookStatus) . '</span></label>'
            . '<input id="fmads_stripe_webhook" type="password" name="stripe_webhook_secret" autocomplete="off" value="">'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_stripe_webhook_desc')) . '</p>'
            . '<label for="fmads_webhook_url">' . fmads_h(_t('_bx_fmadserver_stripe_webhook_url')) . '</label>'
            . '<input id="fmads_webhook_url" type="text" readonly value="' . fmads_h($aData['webhook_url']) . '" onclick="this.select();">'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_stripe_webhook_url_desc')) . '</p>'
            . '</div>'

            . '<div class="bx-fmadm-section">'
            . '<h2>' . fmads_h(_t('_bx_fmadserver_articles_section')) . '</h2>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_articles_desc')) . '</p>'
            . '<label class="bx-fmadm-check" for="fmads_articles_iframe_enabled">'
            . '<input id="fmads_articles_iframe_enabled" type="checkbox" name="articles_iframe_enabled" value="1"' . $sArticlesChecked . '>'
            . '<span>' . fmads_h(_t('_bx_fmadserver_articles_enable')) . '</span></label>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_articles_note')) . '</p>'
            . '<div class="bx-fmadm-code">' . fmads_h($sArticlesIframe) . '</div>'
            . '</div>'

            . '<div class="bx-fmadm-section">'
            . '<h2>' . fmads_h(_t('_bx_fmadserver_geo_section')) . '</h2>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_geo_desc')) . '</p>'
            . '<label>' . fmads_h(_t('_bx_fmadserver_geo_source')) . '</label>'
            . '<label class="bx-fmadm-check" for="fmads_geo_source_traffic">'
            . '<input id="fmads_geo_source_traffic" type="radio" name="geo_source" value="traffic"' . $sGeoTrafficChecked . '>'
            . '<span>' . fmads_h(_t('_bx_fmadserver_geo_source_traffic')) . '</span></label>'
            . '<label class="bx-fmadm-check" for="fmads_geo_source_local">'
            . '<input id="fmads_geo_source_local" type="radio" name="geo_source" value="local"' . $sGeoLocalChecked . '>'
            . '<span>' . fmads_h(_t('_bx_fmadserver_geo_source_local')) . '</span></label>'
            . '<label for="fmads_geo_file">' . fmads_h(_t('_bx_fmadserver_geo_file')) . '</label>'
            . '<input id="fmads_geo_file" type="text" name="geo_file" maxlength="191" value="' . fmads_h((string)($aData['geo_file'] ?? '')) . '">'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_geo_file_desc')) . '</p>'
            . ($sGeoStatus !== '' ? '<p class="bx-fmadm-note">' . fmads_h($sGeoStatus) . '</p>' : '')
            . '</div>'

            . '<button type="submit" class="bx-btn bx-btn-primary bx-fmadm-btn" style="float:none;display:inline-block;">' . fmads_h(_t('_bx_fmadserver_admin_save')) . '</button>'
            . '</form>'

            . '<div class="bx-fmadm-section">'
            . '<h2>' . fmads_h(_t('_bx_fmadserver_iframe_section')) . '</h2>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_iframe_desc')) . '</p>'
            . '<div class="bx-fmadm-code">' . fmads_h($sIframe) . '</div>'
            . '<p class="bx-fmadm-note">' . fmads_h(_t('_bx_fmadserver_iframe_script_desc')) . '</p>'
            . '<div class="bx-fmadm-code">' . fmads_h($sScript) . '</div>'
            . '</div>'
            . '</div>';
    }
}
