<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

/**
 * Pages module.
 * A member can have ONE business page and any number of band pages.
 * Brand Pro members with the "brand unlimited pages" permission can have
 * more than one business page.
 * The Pages menu item shows the business pages.
 * The Bands menu item under Pages shows the band pages.
 */
class BxPagesModule extends BxDolModule
{
    /**
     * Constructor
     */
    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    //---------------------------------------------------------------- pages

    /**
     * The Pages menu item opens the list of business pages.
     */
    function actionHome()
    {
        $this->_browse('business');
    }

    /**
     * Show the list of pages of one kind: business or band.
     */
    function actionBrowse($sKind = 'business')
    {
        $this->_browse($sKind);
    }

    /**
     * Show the pages of the logged in member.
     */
    function actionMy()
    {
        $sTitle = _t('_bx_pages_my');

        if (!isLogged()) {
            $this->_oTemplate->defaultPage($sTitle, MsgBox(_t('_bx_pages_login')));
            return;
        }

        $iOwner = getLoggedId();
        $bBrandActive = is_brand_account($iOwner);
        $aPages = $this->_oDb->getOwnerPages($iOwner);

        $sUnits = '';
        $bHiddenBusiness = false;
        foreach ($aPages as $aPage) {
            if ($aPage['Kind'] == 'business' && !$bBrandActive && !isAdmin()) {
                $bHiddenBusiness = true;
                continue;
            }
            $sUnits .= $this->_unitHtml($aPage);
        }

        if (!$sUnits && !$bHiddenBusiness)
            $sUnits = MsgBox(_t('_bx_pages_empty_my'));

        if ($bHiddenBusiness)
            $sUnits = MsgBox(_t('_bx_pages_business_inactive')) . $this->_renewBrandProHtml() . $sUnits;

        if (is_brand_account(getLoggedId()))
            $sAdd = '<a class="bx-btn bx-btn-small bx-def-margin-sec-bottom" href="' . $this->_addUrl('business') . '">' . _t('_bx_pages_add') . '</a>';
        else
            $sAdd = '<a class="bx-btn bx-btn-small bx-def-margin-sec-bottom" href="' . $this->_addUrl('band') . '">' . _t('_bx_pages_add_band') . '</a>';

        if ($this->_isBrandPermissionAllowed(getLoggedId(), 'brand analytics'))
            $sAdd .= ' <a class="bx-btn bx-btn-small bx-def-margin-sec-bottom" href="' . $this->_analyticsUrl() . '">' . _t('_bx_pages_analytics') . '</a>';

        $sContent = $this->_oTemplate->parseHtmlByName('list.html', array(
            'add' => $sAdd,
            'units' => $sUnits,
        ));

        $this->_oTemplate->addCss('pages.css');
        $this->_oTemplate->defaultPage($sTitle, DesignBoxContent($sTitle, $sContent));
    }

    /**
     * Plain box with the Brand Pro ad benefit and a link to the ad server.
     */
    function _brandProAdBenefitHtml()
    {
        try {
            $aRows = $this->_oDb->getAll(
                "SELECT `setting_key`, `setting_value`
                 FROM `bx_fmadserver_settings`
                 WHERE `setting_key` IN ('brand_pro_discount_percent', 'brand_pro_monthly_credit_cents')"
            );
        } catch (Throwable $e) {
            return '';
        }

        $iDiscount = 0;
        $iCredit = 0;
        foreach ($aRows as $aRow) {
            $sKey = (string)$aRow['setting_key'];
            if (!ctype_digit((string)$aRow['setting_value']))
                continue;
            if ($sKey === 'brand_pro_discount_percent')
                $iDiscount = (int)$aRow['setting_value'];
            elseif ($sKey === 'brand_pro_monthly_credit_cents')
                $iCredit = (int)$aRow['setting_value'];
        }

        $aParts = array();
        if ($iDiscount > 0 && $iDiscount <= 100)
            $aParts[] = $iDiscount . '% off all ad prices';
        if ($iCredit > 0)
            $aParts[] = '$' . number_format($iCredit / 100, 2) . ' free ad credit each month';
        if ($aParts === array())
            return '';

        return '<div class="bx-pages-brandpro-ads">'
            . '<h3>' . _t('_bx_pages_brand_pro_ads_title') . '</h3>'
            . '<p>' . htmlspecialchars_adv(_t('_bx_pages_brand_pro_ads_desc', implode(' and ', $aParts))) . '</p>'
            . '<p><a class="bx-btn bx-btn-small" href="' . BX_DOL_URL_ROOT . 'modules/?r=fmadserver/dashboard">'
            . _t('_bx_pages_brand_pro_ads_link') . '</a></p>'
            . '</div>';
    }

    /**
     * Show Brand Pro analytics for the pages of the logged in member.
     */
    function actionAnalytics()
    {
        $sTitle = _t('_bx_pages_analytics_title');

        if (!isLogged()) {
            $this->_oTemplate->defaultPage($sTitle, MsgBox(_t('_bx_pages_login')));
            return;
        }

        $iOwner = getLoggedId();
        if (!$this->_isBrandPermissionAllowed($iOwner, 'brand analytics')) {
            $this->_oTemplate->defaultPage($sTitle, DesignBoxContent($sTitle, MsgBox(_t('_bx_pages_analytics_denied'))));
            return;
        }

        $aPages = $this->_oDb->getOwnerPages($iOwner);
        $iTotalViews = $iTotalFollowers = $iTotalPosts = 0;
        $sRows = '';

        foreach ($aPages as $aPage) {
            $iViews = (int)$aPage['Views'];
            $iFollowers = $this->_oDb->getFollowersCount((int)$aPage['ID']);
            $iPosts = $this->_oDb->getPostsCount((int)$aPage['ID']);

            $iTotalViews += $iViews;
            $iTotalFollowers += $iFollowers;
            $iTotalPosts += $iPosts;

            $sRows .= '<tr>'
                . '<td><a href="' . $this->_viewUrl((int)$aPage['ID']) . '">' . htmlspecialchars_adv($aPage['Title']) . '</a></td>'
                . '<td>' . _t($aPage['Kind'] == 'band' ? '_bx_pages_kind_band' : '_bx_pages_kind_business') . '</td>'
                . '<td>' . $iViews . '</td>'
                . '<td>' . $iFollowers . '</td>'
                . '<td>' . $iPosts . '</td>'
                . '</tr>';
        }

        if (!$sRows) {
            $sContent = MsgBox(_t('_bx_pages_analytics_empty'));
        } else {
            $sContent = '<div class="bx-pages-analytics-totals">'
                . '<div class="bx-pages-analytics-total"><span>' . _t('_bx_pages_analytics_pages') . '</span><strong>' . count($aPages) . '</strong></div>'
                . '<div class="bx-pages-analytics-total"><span>' . _t('_bx_pages_analytics_views') . '</span><strong>' . $iTotalViews . '</strong></div>'
                . '<div class="bx-pages-analytics-total"><span>' . _t('_bx_pages_analytics_followers') . '</span><strong>' . $iTotalFollowers . '</strong></div>'
                . '<div class="bx-pages-analytics-total"><span>' . _t('_bx_pages_analytics_posts') . '</span><strong>' . $iTotalPosts . '</strong></div>'
                . '</div>'
                . '<table class="bx-pages-analytics-table"><thead><tr>'
                . '<th>' . _t('_bx_pages_title') . '</th>'
                . '<th>' . _t('_bx_pages_kind') . '</th>'
                . '<th>' . _t('_bx_pages_analytics_views') . '</th>'
                . '<th>' . _t('_bx_pages_analytics_followers') . '</th>'
                . '<th>' . _t('_bx_pages_analytics_posts') . '</th>'
                . '</tr></thead><tbody>' . $sRows . '</tbody></table>';
        }

        $sAdBenefit = $this->_brandProAdBenefitHtml();
        if ($sAdBenefit !== '')
            $sContent = $sAdBenefit . $sContent;

        $this->_oTemplate->addCss('pages.css');
        $this->_oTemplate->defaultPage($sTitle, DesignBoxContent($sTitle, $sContent));
    }

    /**
     * Show one page.
     */
    function actionView($mixedId = 0)
    {
        $iId = (int)$mixedId;
        $aPage = $this->_oDb->getPage($iId);

        if (!$aPage) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_not_found'), MsgBox(_t('_bx_pages_not_found')));
            return;
        }

        if ($aPage['Kind'] == 'business' && !is_brand_account((int)$aPage['Owner']) && !isAdmin()) {
            $sContent = MsgBox(_t('_bx_pages_business_inactive'));
            if (isLogged() && getLoggedId() == (int)$aPage['Owner'])
                $sContent .= $this->_renewBrandProHtml();
            $this->_oTemplate->defaultPage(_t('_bx_pages'), DesignBoxContent(_t('_bx_pages'), $sContent));
            return;
        }

        $this->_oDb->addView($iId);
        $aPage['Views'] = (int)$aPage['Views'] + 1;

        $sLinks = '';
        if ($this->_isOwner($aPage) || isAdmin())
            $sLinks .= '<a class="bx-btn bx-btn-small" href="' . $this->_editUrl($iId) . '">' . _t('_bx_pages_edit') . '</a>';

        if (isAdmin())
            $sLinks .= '<a class="bx-btn bx-btn-small" href="' . $this->_deleteUrl($iId) . '" onclick="return confirm(\'' . bx_js_string(_t('_bx_pages_delete_confirm'), BX_ESCAPE_STR_APOS) . '\');">' . _t('_bx_pages_delete') . '</a>';

        bx_import('BxDolSubscription');
        $oSubscription = BxDolSubscription::getInstance();

        $sDescription = trim(str_replace('&nbsp;', ' ', strip_tags($aPage['Description']))) !== ''
            ? wrap_responsive_iframes(process_html_output($aPage['Description']))
            : '<span class="bx-def-font-grayed">' . _t('_bx_pages_description_empty') . '</span>';

        $sKindCaption = _t($aPage['Kind'] == 'band' ? '_bx_pages_kind_band' : '_bx_pages_kind_business');

        $sContent = $this->_oTemplate->parseHtmlByName('view.html', array(
            'cover' => $this->_coverHtml($aPage),
            'avatar' => $this->_avatarHtml($aPage),
            'title' => htmlspecialchars_adv($aPage['Title']),
            'kind' => $sKindCaption,
            'category' => htmlspecialchars_adv($aPage['Category']),
            'owner' => htmlspecialchars_adv(getUsername((int)$aPage['Owner'])),
            'description' => $sDescription,
            'about_title' => _t('_bx_pages_about_card'),
            'date' => getLocaleDate((int)$aPage['Date'], BX_DOL_LOCALE_DATE),
            'views' => (int)$aPage['Views'],
            'links' => $sLinks,
            'follow' => $this->_followHtml($aPage, $oSubscription),
            'follow_data' => $oSubscription->getData(),
            'timeline_title' => _t('_bx_pages_timeline_title'),
            'timeline' => $this->_timelineHtml($aPage),
        ));

        $this->_oTemplate->addCss('pages.css');
        $this->_oTemplate->defaultPage(htmlspecialchars_adv($aPage['Title']), $this->_viewPageCode($aPage, $sContent));
    }

    /**
     * Create a new page or edit an old one.
     */
    function actionEdit($mixedId = 0)
    {
        $iId = (int)$mixedId;
        $iOwner = getLoggedId();

        if (!isLogged() && !isAdmin()) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_add'), MsgBox(_t('_bx_pages_login')));
            return;
        }

        $aPage = $iId ? $this->_oDb->getPage($iId) : array();
        if ($iId && !$aPage) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_not_found'), MsgBox(_t('_bx_pages_not_found')));
            return;
        }

        if ($iId && !$this->_isOwner($aPage) && !isAdmin()) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_edit'), MsgBox(_t('_bx_pages_no_rights')));
            return;
        }

        $sKind = $iId ? ($aPage['Kind'] == 'band' ? 'band' : 'business') : (bx_get('kind') == 'band' ? 'band' : 'business');

        //--- Business pages are only for active Brand Pro members.
        if (!$iId && $sKind == 'business' && !is_brand_account($iOwner)) {
            $sContent = MsgBox(_t('_bx_pages_brand_only'));
            $sContent .= $this->_renewBrandProHtml()
                . '<div class="bx-def-margin-sec-top"><a class="bx-btn bx-btn-small" href="' . $this->_addUrl('band') . '">' . _t('_bx_pages_add_band') . '</a></div>';
            $this->_oTemplate->defaultPage(_t('_bx_pages_add'), DesignBoxContent(_t('_bx_pages_add'), $sContent));
            return;
        }

        if ($iId && $sKind == 'business' && !is_brand_account((int)$aPage['Owner']) && !isAdmin()) {
            $sContent = MsgBox(_t('_bx_pages_brand_only')) . $this->_renewBrandProHtml();
            $this->_oTemplate->defaultPage(_t('_bx_pages_edit'), DesignBoxContent(_t('_bx_pages_edit'), $sContent));
            return;
        }

        //--- One business page for each member, unless Brand Pro has the unlimited permission.
        if (!$iId && $sKind == 'business' && !$this->_isBrandPermissionAllowed($iOwner, 'brand unlimited pages') && $this->_oDb->getOwnerPagesCount($iOwner, 'business') > 0) {
            $aHave = $this->_oDb->getOwnerPage($iOwner, 'business');
            $sContent = MsgBox(_t('_bx_pages_one_business'));
            if (!empty($aHave['ID']))
                $sContent .= '<div class="bx-def-margin-sec-top"><a class="bx-btn" href="' . $this->_viewUrl($aHave['ID']) . '">' . htmlspecialchars_adv($aHave['Title']) . '</a></div>';
            $this->_oTemplate->defaultPage(_t('_bx_pages_add'), DesignBoxContent(_t('_bx_pages_add'), $sContent));
            return;
        }

        $sTitle = $iId ? _t('_bx_pages_edit') : (is_brand_account($iOwner) ? _t('_bx_pages_add') : _t('_bx_pages_add_band'));

        bx_import('BxTemplFormView');

        $aInputs = array(
            'Title' => array(
                'type' => 'text',
                'name' => 'Title',
                'caption' => _t('_bx_pages_title'),
                'required' => true,
                'value' => $iId ? $aPage['Title'] : '',
                'checker' => array(
                    'func' => 'length',
                    'params' => array(3, 128),
                    'error' => _t('_bx_pages_title_err', 128),
                ),
                'db' => array('pass' => 'Xss', 'params' => array()),
            ),
        );

        //--- The kind is chosen once, when the page is made.
        if (!$iId) {
            $aKinds = array('band' => _t('_bx_pages_kind_band'));
            if (is_brand_account($iOwner))
                $aKinds = array('business' => _t('_bx_pages_kind_business'), 'band' => _t('_bx_pages_kind_band'));

            $aInputs['Kind'] = array(
                'type' => 'select',
                'name' => 'Kind',
                'caption' => _t('_bx_pages_kind'),
                'values' => $aKinds,
                'value' => $sKind,
                'required' => true,
                'db' => array('pass' => 'Xss', 'params' => array()),
            );
        }

        $aInputs['Category'] = array(
            'type' => 'text',
            'name' => 'Category',
            'caption' => _t('_bx_pages_category'),
            'value' => $iId ? $aPage['Category'] : '',
            'checker' => array(
                'func' => 'length',
                'params' => array(0, 64),
                'error' => _t('_bx_pages_category_err', 64),
            ),
            'db' => array('pass' => 'Xss', 'params' => array()),
        );

        //--- The same TinyMCE editor as the Post and the Blog pages.
        //--- A picture put in the text goes to the album "My Post Photos".
        $aInputs['Description'] = array(
            'type' => 'textarea',
            'name' => 'Description',
            'caption' => _t('_bx_pages_description'),
            'value' => $iId ? $aPage['Description'] : '',
            'html' => 2,
            'checker' => array(
                'func' => 'length',
                'params' => array(0, 20000),
                'error' => _t('_bx_pages_description_err', 20000),
            ),
            'db' => array('pass' => 'XssHtml', 'params' => array()),
        );

        $aInputs['Avatar'] = array(
            'type' => 'file',
            'name' => 'Avatar',
            'caption' => _t('_bx_pages_avatar'),
            'attrs' => array('accept' => 'image/*'),
        );

        $aInputs['Cover'] = array(
            'type' => 'file',
            'name' => 'Cover',
            'caption' => _t('_bx_pages_cover'),
            'attrs' => array('accept' => 'image/*'),
        );

        $aInputs['save'] = array(
            'type' => 'submit',
            'name' => 'save',
            'value' => _t('_bx_pages_save'),
        );

        $aForm = array(
            'form_attrs' => array(
                'name' => 'bx_pages_edit',
                'action' => $iId ? $this->_editUrl($iId) : $this->_addUrl($sKind),
                'method' => 'post',
                'enctype' => 'multipart/form-data',
            ),
            'params' => array(
                'db' => array(
                    'table' => BX_PAGES_TABLE,
                    'key' => 'ID',
                    'submit_name' => 'save',
                ),
            ),
            'inputs' => $aInputs,
        );

        $oForm = new BxTemplFormView($aForm);
        $oForm->initChecker();

        $sCode = '';
        if ($oForm->isSubmittedAndValid()) {

            //--- Check the pictures before anything is saved.
            $sPicErr = $this->_checkImage('Avatar');
            if (!$sPicErr)
                $sPicErr = $this->_checkImage('Cover');

            if ($sPicErr) {
                $sCode = MsgBox($sPicErr, 1);
            } elseif ($iId) {
                $oForm->update($iId);
                $this->_saveImage('Avatar', $iId, 'Avatar', 200, 200, true);
                $this->_saveImage('Cover', $iId, 'Cover', 1200, 400);

                header('Location: ' . $this->_viewUrl($iId));
                exit;
            } else {
                $iNewId = (int)$oForm->insert(array(
                    'Owner' => $iOwner,
                    'Date' => time(),
                    'Uri' => uriGenerate($oForm->getCleanValue('Title'), BX_PAGES_TABLE, 'Uri'),
                ));

                if ($iNewId) {
                    $this->_saveImage('Avatar', $iNewId, 'Avatar', 200, 200, true);
                    $this->_saveImage('Cover', $iNewId, 'Cover', 1200, 400);

                    header('Location: ' . $this->_viewUrl($iNewId));
                    exit;
                }

                $sCode = MsgBox(_t('_bx_pages_not_saved'), 1);
            }
        }

        //--- Show the picture the page has now, or the default picture of its kind.
        $sKindPreview = $iId ? ($aPage['Kind'] == 'band' ? 'band' : 'business') : $sKind;

        $sAvatarUrl = $iId ? $this->_avatarUrl($aPage) : $this->_defaultImageUrl($sKindPreview, 'avatar');
        if ($sAvatarUrl)
            $sCode .= '<div class="bx-pages-edit-media"><span class="bx-def-font-small">' . _t('_bx_pages_avatar') . '</span><img class="bx-pages-edit-avatar" src="' . $sAvatarUrl . '" alt="" /></div>';

        $sCoverUrl = ($iId && !empty($aPage['Cover']) && file_exists(BX_DIRECTORY_PATH_ROOT . $aPage['Cover'])) ? BX_DOL_URL_ROOT . $aPage['Cover'] : $this->_defaultImageUrl($sKindPreview, 'cover');
        if ($sCoverUrl)
            $sCode .= '<div class="bx-pages-edit-media"><span class="bx-def-font-small">' . _t('_bx_pages_cover') . '</span><img class="bx-pages-edit-cover" src="' . $sCoverUrl . '" alt="" /></div>';

        //--- The editor uploads a picture into the album of the page owner.
        $sCode .= '<script>window.bxPostPhotoOwner = ' . (int)($iId ? $aPage['Owner'] : $iOwner) . ';</script>';

        $sCode .= $oForm->getCode();

        $this->_oTemplate->addCss('pages.css');
        $this->_oTemplate->defaultPage($sTitle, DesignBoxContent($sTitle, $sCode));
    }

    /**
     * Delete a page. Only the admin can do this.
     */
    function actionDelete($mixedId = 0)
    {
        $iId = (int)$mixedId;
        $aPage = $this->_oDb->getPage($iId);

        if (!isAdmin() || !$aPage) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_delete'), MsgBox(_t('_bx_pages_no_rights')));
            return;
        }

        $this->_oDb->deletePage($iId);

        header('Location: ' . BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'browse/' . ($aPage['Kind'] == 'band' ? 'band' : 'business'));
        exit;
    }

    //---------------------------------------------------------- admin side

    /**
     * Admin list of all pages with a Delete button.
     */
    function actionAdministration($sSubaction = '')
    {
        global $_page, $_page_cont;

        require_once(BX_DIRECTORY_PATH_INC . 'admin_design.inc.php');
        $logged['admin'] = member_auth(1, true, true);

        if (!empty($_POST['page_delete']) && !empty($_POST['page_id']))
            $this->_oDb->deletePage((int)$_POST['page_id']);

        $iNameIndex = 9;
        $_page = array(
            'name_index' => $iNameIndex,
            'css_name' => array(),
            'js_name' => array(),
            'header' => _t('_adm_page_cpt_pages'),
            'header_text' => _t('_adm_box_cpt_pages'),
        );
        $_page_cont[$iNameIndex]['page_main_code'] = $this->_adminListHtml();

        PageCodeAdmin();
    }

    /**
     * Build the table of all pages for the admin.
     */
    function _adminListHtml()
    {
        $sUrl = BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'administration/';
        $sConfirm = bx_js_string(_t('_bx_pages_delete_confirm'), BX_ESCAPE_STR_APOS);

        $sRows = '';
        $aPages = $this->_oDb->getAllPages();
        foreach ($aPages as $aPage) {
            $sDelete = '<form action="' . $sUrl . '" method="post" style="display:inline">'
                . '<input type="hidden" name="page_id" value="' . (int)$aPage['ID'] . '" />'
                . '<button class="bx-btn bx-btn-small" type="submit" name="page_delete" value="1" onclick="return confirm(\'' . $sConfirm . '\');">' . _t('_bx_pages_delete') . '</button>'
                . '</form>';

            $sRows .= '<tr>'
                . '<td><a href="' . $this->_viewUrl($aPage['ID']) . '">' . htmlspecialchars_adv($aPage['Title']) . '</a></td>'
                . '<td>' . _t($aPage['Kind'] == 'band' ? '_bx_pages_kind_band' : '_bx_pages_kind_business') . '</td>'
                . '<td>' . htmlspecialchars_adv(getUsername((int)$aPage['Owner'])) . '</td>'
                . '<td>' . getLocaleDate((int)$aPage['Date'], BX_DOL_LOCALE_DATE) . '</td>'
                . '<td>' . $sDelete . '</td>'
                . '</tr>';
        }

        if (!$sRows)
            $sRows = '<tr><td colspan="5">' . _t('_bx_pages_empty') . '</td></tr>';

        $sCode = '<table class="bx-pages-adm">'
            . '<tr>'
            . '<th>' . _t('_bx_pages_title') . '</th>'
            . '<th>' . _t('_bx_pages_kind') . '</th>'
            . '<th>' . _t('_bx_pages_owner') . '</th>'
            . '<th>' . _t('_bx_pages_date') . '</th>'
            . '<th>&nbsp;</th>'
            . '</tr>'
            . $sRows
            . '</table>';

        return DesignBoxAdmin(_t('_adm_box_cpt_pages'), $sCode);
    }

    //------------------------------------------------------------ services

    /**
     * Add a post to the timeline of one page. Only the owner or the admin can do this.
     */
    function actionPost($mixedId = 0)
    {
        $iId = (int)$mixedId;
        $aPage = $this->_oDb->getPage($iId);

        if (!$aPage) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_not_found'), MsgBox(_t('_bx_pages_not_found')));
            return;
        }

        if (!isLogged() || (!$this->_isOwner($aPage) && !isAdmin())) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_timeline_post'), MsgBox(_t('_bx_pages_no_rights')));
            return;
        }

        if ($aPage['Kind'] == 'business' && !is_brand_account((int)$aPage['Owner']) && !isAdmin()) {
            $this->_oTemplate->defaultPage(_t('_bx_pages_timeline_post'), MsgBox(_t('_bx_pages_brand_only')));
            return;
        }

        $sText = isset($_POST['Text']) ? trim($_POST['Text']) : '';
        if (trim(str_replace('&nbsp;', ' ', strip_tags($sText))) !== '') {
            $sText = clear_xss($sText);
            $iPostId = $this->_oDb->addPost($iId, getLoggedId(), $sText);
            if ($iPostId) {
                bx_import('BxDolSubscription');
                $oSubscription = BxDolSubscription::getInstance();
                $oSubscription->send('bx_pages', '', $iId);

                //--- Put the post in the home page timeline for followers.
                bx_import('BxDolAlerts');
                $oAlert = new BxDolAlerts('bx_pages', 'post', $iPostId, getLoggedId());
                $oAlert->alert();
            }
        }

        header('Location: ' . $this->_viewUrl($iId));
        exit;
    }

    /**
     * Subscription data for a page. The Follow button and the email use this.
     */
    function serviceGetSubscriptionParams($sAction, $iObjectId)
    {
        $aPage = $this->_oDb->getPage((int)$iObjectId);
        $sTitle = $aPage ? htmlspecialchars_adv($aPage['Title']) : '';

        $sPostText = '';
        $aPost = $this->_oDb->getLatestPost((int)$iObjectId);
        if ($aPost) {
            $sPostText = preg_replace('/\s+/', ' ', strip_tags(str_replace(array('<br>', '<br />', '</p>', '</div>'), ' ', $aPost['Content'])));
            $sPostText = htmlspecialchars_adv(trim($sPostText));
        }

        return array(
            'template' => array(
                'Subscription' => _t('_bx_pages_follow_subscription', $sTitle),
                'ViewLink' => $this->_viewUrl((int)$iObjectId),
                'EntryTitle' => $sTitle,
                'PostText' => $sPostText,
            ),
        );
    }

    /**
     * Register the page post handler with the Timeline module.
     */
    function serviceGetWallData()
    {
        return array(
            'handlers' => array(
                array(
                    'alert_unit' => 'bx_pages',
                    'alert_action' => 'post',
                    'module_uri' => 'pages',
                    'module_class' => 'Module',
                    'module_method' => 'get_wall_post',
                    'groupable' => 0,
                    'group_by' => '',
                    'timeline' => 1,
                    'outline' => 0,
                ),
            ),
            'alerts' => array(
                array('unit' => 'bx_pages', 'action' => 'post'),
            ),
        );
    }

    /**
     * Show one page post in the home page timeline.
     * Only the page owner, an admin and the followers see it.
     */
    function serviceGetWallPost($aEvent)
    {
        $aPost = $this->_oDb->getPost((int)$aEvent['object_id']);
        if (!$aPost)
            return array('perform_delete' => true);

        $aPage = $this->_oDb->getPage((int)$aPost['PageID']);
        if (!$aPage)
            return array('perform_delete' => true);

        if ($aPage['Kind'] == 'business' && !is_brand_account((int)$aPage['Owner']) && !isAdmin())
            return array('perform_delete' => true);

        if (!$this->_isOwner($aPage) && !isAdmin() && !$this->_oDb->isFollower((int)$aPage['ID'], getLoggedId()))
            return '';

        $sCss = '';
        if (!empty($aEvent['js_mode']))
            $sCss = $this->_oTemplate->addCss('pages.css', true);
        else
            $this->_oTemplate->addCss('pages.css');

        $sPlain = preg_replace('/\s+/', ' ', strip_tags(str_replace(array('<br>', '<br />', '</p>', '</div>'), ' ', $aPost['Content'])));

        return array(
            'title' => $aPage['Title'] . ' - ' . _t('_bx_pages_timeline_post'),
            'description' => trim($sPlain),
            'content' => $sCss . $this->_oTemplate->parseHtmlByName('wall_post.html', array(
                'avatar' => $this->_logoHtml($aPage, 48),
                'page_url' => bx_html_attribute($this->_viewUrl((int)$aPage['ID'])),
                'page_title' => htmlspecialchars_adv($aPage['Title']),
                'content' => wrap_responsive_iframes(process_html_output($aPost['Content'])),
            )),
        );
    }

    /**
     * Member menu item "Add Content > Add Page".
     */
    function serviceGetMemberMenuItemAddContent($sIcon = 'flag')
    {
        if (!isLogged())
            return '';

        $bBrand = is_brand_account(getLoggedId());
        $oMemberMenu = bx_instance('BxDolMemberMenu');
        $aLinkInfo = array(
            'item_img_src' => $sIcon,
            'item_img_alt' => _t('_bx_pages'),
            'item_link'    => $this->_addUrl($bBrand ? 'business' : 'band'),
            'item_onclick' => null,
            'item_title'   => $bBrand ? _t('_bx_pages_menu_add') : _t('_bx_pages_menu_add_band'),
            'extra_info'   => '',
        );

        return $oMemberMenu->getGetExtraMenuLink($aLinkInfo);
    }

    //------------------------------------------------------------- helpers

    /**
     * Show the list of pages of one kind.
     */
    function _browse($sKind)
    {
        $sKind = $sKind == 'band' ? 'band' : 'business';

        $sUnits = '';
        $aPages = $this->_oDb->getPages($sKind);
        if ($sKind == 'business') {
            $aPages = array_values(array_filter($aPages, function($aPage) {
                return is_brand_account((int)$aPage['Owner']);
            }));
        }
        foreach ($aPages as $aPage)
            $sUnits .= $this->_unitHtml($aPage);

        if (!$sUnits)
            $sUnits = MsgBox(_t('_bx_pages_empty'));

        $sAdd = '';
        if (isLogged()) {
            if ($sKind == 'band')
                $sAdd = '<a class="bx-btn bx-btn-small bx-def-margin-sec-bottom" href="' . $this->_addUrl('band') . '">' . _t('_bx_pages_add_band') . '</a>';
            elseif (is_brand_account(getLoggedId()))
                $sAdd = '<a class="bx-btn bx-btn-small bx-def-margin-sec-bottom" href="' . $this->_addUrl('business') . '">' . _t('_bx_pages_add') . '</a>';
            else
                $sAdd = '<div class="bx-def-font-small bx-def-font-grayed bx-def-margin-sec-bottom">' . _t('_bx_pages_brand_only') . ' <a href="' . BX_DOL_URL_ROOT . 'modules/?r=membership/index">' . _t('_bx_pages_renew_brand_pro') . '</a></div>';
        }

        $sTitle = _t($sKind == 'band' ? '_bx_pages_all_bands' : '_bx_pages_all_business');
        $sContent = $this->_oTemplate->parseHtmlByName('list.html', array(
            'add' => $sAdd,
            'units' => $sUnits,
        ));

        $this->_oTemplate->addCss('pages.css');
        $this->_oTemplate->defaultPage($sTitle, DesignBoxContent($sTitle, $sContent));
    }

    /**
     * Build the Follow button and the number of followers of one page.
     */
    function _followHtml($aPage, &$oSubscription)
    {
        $aButton = $oSubscription->getButton(getLoggedId(), 'bx_pages', '', (int)$aPage['ID']);
        $bFollow = strpos($aButton['script'], '.unsubscribe(') === false;
        $sIcon = $bFollow ? 'plus' : 'check';
        $sLabel = $bFollow ? _t('_bx_pages_follow') : _t('_bx_pages_unfollow');

        $sFollow = '<a class="bx-btn bx-btn-small bx-pages-follow" href="javascript:void(0);" onclick="javascript:' . bx_html_attribute($aButton['script']) . '; return false;"><i class="sys-icon ' . $sIcon . '"></i>' . $sLabel . '</a>';

        $iFollowers = $this->_oDb->getFollowersCount((int)$aPage['ID']);
        return $sFollow . '<span class="bx-pages-followers bx-def-font-small">' . _t('_bx_pages_followers', $iFollowers) . '</span>';
    }

    /**
     * Build the timeline of one page: the post form and the list of posts.
     */
    function _timelineHtml($aPage)
    {
        $sForm = '';
        if (isLogged() && ($this->_isOwner($aPage) || isAdmin()))
            $sForm = $this->_postFormHtml($aPage);

        $sPosts = '';
        $aPosts = $this->_oDb->getPosts((int)$aPage['ID']);
        foreach ($aPosts as $aPost) {
            $sPosts .= '<div class="bx-pages-post">'
                . '<div class="bx-pages-post-meta bx-def-font-small">'
                . '<a href="' . bx_html_attribute(getProfileLink((int)$aPost['Author'])) . '">' . htmlspecialchars_adv(getNickName((int)$aPost['Author'])) . '</a>' . getBrandBadge((int)$aPost['Author'])
                . '<span class="sys-bullet"></span>' . defineTimeInterval((int)$aPost['Date'])
                . '</div>'
                . '<div class="bx-pages-post-text">' . wrap_responsive_iframes(process_html_output($aPost['Content'])) . '</div>'
                . '</div>';
        }

        if (!$sPosts)
            $sPosts = '<div class="bx-pages-post-empty bx-def-font-grayed">' . _t('_bx_pages_timeline_empty') . '</div>';

        return $sForm . '<div class="bx-pages-timeline-list">' . $sPosts . '</div>';
    }

    /**
     * Build the TinyMCE form to add a post to the timeline of one page.
     */
    function _postFormHtml($aPage)
    {
        bx_import('BxTemplFormView');

        $aForm = array(
            'form_attrs' => array(
                'id' => 'bx_pages_post_form',
                'name' => 'bx_pages_post_form',
                'action' => $this->_baseUrl() . 'post/' . (int)$aPage['ID'],
                'method' => 'post',
                'enctype' => 'multipart/form-data',
            ),
            'params' => array(),
            'inputs' => array(
                'Text' => array(
                    'type' => 'textarea',
                    'name' => 'Text',
                    'caption' => _t('_bx_pages_timeline_write'),
                    'value' => '',
                    'html' => 2,
                ),
                'save' => array(
                    'type' => 'submit',
                    'name' => 'save',
                    'value' => _t('_bx_pages_timeline_post'),
                ),
            ),
        );

        $oForm = new BxTemplFormView($aForm);
        return '<script>window.bxPostPhotoOwner = ' . (int)$aPage['Owner'] . ';</script>' . $oForm->getCode();
    }

    /**
     * Build the small block of one page for a list.
     */
    function _unitHtml($aPage)
    {
        return $this->_oTemplate->parseHtmlByName('unit.html', array(
            'logo' => $this->_logoHtml($aPage, 64),
            'url' => $this->_viewUrl($aPage['ID']),
            'title' => htmlspecialchars_adv($aPage['Title']),
            'kind' => _t($aPage['Kind'] == 'band' ? '_bx_pages_kind_band' : '_bx_pages_kind_business'),
            'category' => htmlspecialchars_adv($aPage['Category']),
            'owner' => htmlspecialchars_adv(getUsername((int)$aPage['Owner'])),
        ));
    }

    /**
     * Build the logo picture, or a plain box when the page has no logo.
     */
    function _logoHtml($aPage, $iSize)
    {
        $iSize = (int)$iSize;

        $sUrl = $this->_avatarUrl($aPage);
        if ($sUrl)
            return '<img src="' . $sUrl . '" width="' . $iSize . '" alt="" />';

        return '<div class="bx-pages-no-logo" style="width:' . $iSize . 'px;height:' . $iSize . 'px;"><i class="sys-icon flag"></i></div>';
    }

    /**
     * Web address of the profile picture of a page.
     * Old pages have a logo only. The avatar wins when both are set.
     * A page without a picture shows the default picture of its kind.
     * @return string empty string when there is no picture at all
     */
    function _avatarUrl($aPage)
    {
        foreach (array('Avatar', 'Logo') as $sColumn) {
            if (!empty($aPage[$sColumn]) && file_exists(BX_DIRECTORY_PATH_ROOT . $aPage[$sColumn]))
                return BX_DOL_URL_ROOT . $aPage[$sColumn];
        }

        return $this->_defaultImageUrl($aPage['Kind'], 'avatar');
    }

    /**
     * Web address of the default picture of a kind of page.
     * The pictures are in templates/dolphin-8/images/.
     * @param string $sKind  business or band
     * @param string $sType  avatar or cover
     * @return string empty string when the file is missing
     */
    function _defaultImageUrl($sKind, $sType)
    {
        $aFiles = array(
            'business' => array(
                'avatar' => 'default-business-profile.jpeg',
                'cover' => 'default-business-page-cover.jpeg',
            ),
            'band' => array(
                'avatar' => 'default-band-profile.jpg',
                'cover' => 'default-band-page-cover.jpeg',
            ),
        );

        $sKind = $sKind == 'band' ? 'band' : 'business';
        $sFile = 'images/' . $aFiles[$sKind][$sType];

        //--- The theme folder first, then the shared Dolphin 8 image folder.
        $aDirs = array();
        $sTemplate = getParam('template');
        if ($sTemplate)
            $aDirs[] = 'templates/tmpl_' . $sTemplate . '/';
        $aDirs[] = 'templates/dolphin-8/';

        foreach ($aDirs as $sDir) {
            if (file_exists(BX_DIRECTORY_PATH_ROOT . $sDir . $sFile))
                return BX_DOL_URL_ROOT . $sDir . $sFile;
        }

        return '';
    }

    /**
     * Profile picture of a page for the page header.
     */
    function _avatarHtml($aPage)
    {
        $sUrl = $this->_avatarUrl($aPage);
        if ($sUrl)
            return '<img src="' . $sUrl . '" alt="" />';

        return '<div class="bx-pages-no-logo bx-pages-avatar-empty"><i class="sys-icon flag"></i></div>';
    }

    /**
     * Cover photo of a page for the page header.
     */
    function _coverHtml($aPage)
    {
        $sUrl = '';
        if (!empty($aPage['Cover']) && file_exists(BX_DIRECTORY_PATH_ROOT . $aPage['Cover']))
            $sUrl = BX_DOL_URL_ROOT . $aPage['Cover'];
        else
            $sUrl = $this->_defaultImageUrl($aPage['Kind'], 'cover');

        if (!$sUrl)
            return '<div class="bx-pages-view-cover bx-pages-view-cover-empty"></div>';

        return '<div class="bx-pages-view-cover" style="background-image:url(\'' . bx_html_attribute($sUrl) . '\');"></div>';
    }

    /**
     * Show the page through the Page Builder, so admin blocks appear.
     * When the page has no built blocks, show the page as it is.
     */
    function _viewPageCode($aPage, $sContent)
    {
        require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolPageView.php');
        require_once(dirname(__FILE__) . '/BxPagesPageView.php');

        $sPageName = $aPage['Kind'] == 'band' ? 'bx_pages_band_view' : 'bx_pages_business_view';

        $oPageView = new BxPagesPageView($sPageName, $sContent);

        $sCode = $oPageView->isLoaded() ? $oPageView->getCode() : '';

        return $sCode ? $sCode : $sContent;
    }

    /**
     * Button that opens the membership page to renew Brand Pro.
     */
    function _renewBrandProHtml()
    {
        return '<div class="bx-def-margin-sec-top"><a class="bx-btn bx-btn-small" href="' . BX_DOL_URL_ROOT . 'modules/?r=membership/index">' . _t('_bx_pages_renew_brand_pro') . '</a></div>';
    }

    /**
     * Find the ID of a membership action by its name.
     * @return int action ID, or 0 when the action is missing
     */
    function _getActionId($sName)
    {
        return (int)$this->_oDb->getOne("SELECT `ID` FROM `sys_acl_actions` WHERE `Name` = ? LIMIT 1", array($sName));
    }

    /**
     * True when the member is a Brand account and the membership
     * level has the given brand-only action.
     */
    function _isBrandPermissionAllowed($iOwner, $sActionName)
    {
        $iOwner = (int)$iOwner;
        if ($iOwner <= 0 || !is_brand_account($iOwner))
            return false;

        $iActionId = $this->_getActionId($sActionName);
        if (!$iActionId)
            return false;

        require_once(BX_DIRECTORY_PATH_INC . 'membership_levels.inc.php');
        $aCheck = checkAction($iOwner, $iActionId);
        return $aCheck[CHECK_ACTION_RESULT] == CHECK_ACTION_RESULT_ALLOWED;
    }

    /**
     * True when the logged in member owns the page.
     */
    function _isOwner($aPage)
    {
        return isLogged() && getLoggedId() == (int)$aPage['Owner'];
    }

    /**
     * Check one uploaded picture before the page is saved.
     * @return string error text, or empty string when all is well
     */
    function _checkImage($sField)
    {
        if (empty($_FILES[$sField]) || !is_array($_FILES[$sField]))
            return '';

        if ((int)$_FILES[$sField]['error'] === UPLOAD_ERR_NO_FILE)
            return '';

        $sErrorKey = '_bx_pages_' . strtolower($sField) . '_err';

        if ((int)$_FILES[$sField]['error'] !== 0 || (int)$_FILES[$sField]['size'] > 3145728)
            return _t($sErrorKey);

        $aSize = @getimagesize($_FILES[$sField]['tmp_name']);
        if (!$aSize || !in_array((int)$aSize[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF)))
            return _t($sErrorKey);

        return '';
    }

    /**
     * Save one uploaded picture of a page. The picture goes to media/images/pages/.
     * @param string $sField  name of the form field
     * @param int    $iId     page id
     * @param string $sColumn name of the table column
     * @param int    $iWidth  width of the saved picture
     * @param int    $iHeight height of the saved picture
     * @param bool   $bSquare true for a square picture
     */
    function _saveImage($sField, $iId, $sColumn, $iWidth, $iHeight, $bSquare = false)
    {
        if (empty($_FILES[$sField]) || !is_array($_FILES[$sField]) || (int)$_FILES[$sField]['error'] !== 0)
            return;

        $sDir = BX_DIRECTORY_PATH_ROOT . 'media/images/pages/';
        if (!is_dir($sDir))
            @mkdir($sDir, 0755, true);

        if (!is_dir($sDir) || !is_writable($sDir))
            return;

        $sName = 'page_' . (int)$iId . '_' . strtolower($sColumn) . '_' . time() . '.jpg';
        if (imageResize($_FILES[$sField]['tmp_name'], $sDir . $sName, (int)$iWidth, (int)$iHeight, true, (bool)$bSquare))
            return;

        @chmod($sDir . $sName, 0644);

        $aPage = $this->_oDb->getPage($iId);
        if (!empty($aPage[$sColumn]) && $aPage[$sColumn] != 'media/images/pages/' . $sName)
            @unlink(BX_DIRECTORY_PATH_ROOT . $aPage[$sColumn]);

        $this->_oDb->setMedia($iId, $sColumn, 'media/images/pages/' . $sName);
    }

    /**
     * Full web address of the module.
     */
    function _baseUrl()
    {
        return BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri();
    }

    function _viewUrl($iId)
    {
        return $this->_baseUrl() . 'view/' . (int)$iId;
    }

    function _editUrl($iId)
    {
        return $this->_baseUrl() . 'edit/' . (int)$iId;
    }

    function _deleteUrl($iId)
    {
        return $this->_baseUrl() . 'delete/' . (int)$iId;
    }

    function _addUrl($sKind = 'business')
    {
        return $this->_baseUrl() . 'edit/?kind=' . ($sKind == 'band' ? 'band' : 'business');
    }

    function _analyticsUrl()
    {
        return $this->_baseUrl() . 'analytics';
    }
}
