<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModule.php');

class BxCreatorModule extends BxDolModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    function isAdmin()
    {
        return $GLOBALS['logged']['admin'] ? true : false;
    }

    function actionHome()
    {
        $this->actionDashboard();
    }

    function actionDashboard()
    {
        $iProfileId = (int)getLoggedId();
        if (!$iProfileId || !($aProfile = getProfileInfo($iProfileId, true))) {
            $this->_oTemplate->defaultPage(
                _t('_bx_creator_dashboard_title'),
                DesignBoxContent(_t('_bx_creator_dashboard_title'), '<div style="padding:20px;">' . MsgBox(_t('_bx_creator_login_required')) . '</div>', 1)
            );
            return;
        }

        $sMessage = '';
        $aKit = $this->_oDb->getMediaKit($iProfileId);
        if (isset($_POST['save_kit'])) {
            $bEnabled = isset($_POST['kit_enabled']);
            $sHeadline = isset($_POST['kit_headline']) ? trim((string)$_POST['kit_headline']) : '';
            if ($this->_strLen($sHeadline) > 150)
                $sHeadline = $this->_subStr($sHeadline, 0, 150);
            $sAbout = isset($_POST['kit_about']) ? trim((string)$_POST['kit_about']) : '';
            if ($this->_strLen($sAbout) > 2000)
                $sAbout = $this->_subStr($sAbout, 0, 2000);
            $this->_oDb->saveMediaKit($iProfileId, $bEnabled, $sHeadline, $sAbout);
            $aKit = $this->_oDb->getMediaKit($iProfileId);
            $sMessage = _t('_bx_creator_media_kit_saved');
        }

        $this->snapshotProfile($iProfileId);
        $aStats = $this->_getStats($iProfileId);

        $sHtml = $this->_renderDashboard($aProfile, $aStats, $aKit, $sMessage);
        $this->_oTemplate->defaultPage(
            _t('_bx_creator_dashboard_title'),
            DesignBoxContent(_t('_bx_creator_dashboard_title'), '<div style="padding:20px;">' . $this->_css() . $sHtml . '</div>', 1)
        );
    }

    function actionMediaKit($sUser = '')
    {
        $aProfile = $this->_resolveProfile($sUser);
        $sTitle = _t('_bx_creator_media_kit_public_title');

        if (!$aProfile) {
            $this->_oTemplate->defaultPage(
                $sTitle,
                DesignBoxContent($sTitle, '<div style="padding:20px;">' . MsgBox(_t('_bx_creator_media_kit_not_found')) . '</div>', 1)
            );
            return;
        }

        $iProfileId = (int)$aProfile['ID'];
        $aKit = $this->_oDb->getMediaKit($iProfileId);
        $bGlobal = (string)$this->_oDb->getSetting('media_kit_enabled', '1') === '1';
        if (!$bGlobal || (int)$aKit['enabled'] !== 1) {
            $this->_oTemplate->defaultPage(
                $sTitle,
                DesignBoxContent($sTitle, '<div style="padding:20px;">' . MsgBox(_t('_bx_creator_media_kit_private')) . '</div>', 1)
            );
            return;
        }

        $this->snapshotProfile($iProfileId);
        $aStats = $this->_getStats($iProfileId);
        $sTitle = $aProfile['NickName'] . ' - ' . _t('_bx_creator_media_kit_public_title');
        $sHtml = $this->_renderMediaKit($aProfile, $aStats, $aKit);

        $this->_oTemplate->defaultPage(
            $sTitle,
            DesignBoxContent($sTitle, '<div style="padding:20px;">' . $this->_css() . $sHtml . '</div>', 1)
        );
    }

    function actionAdministration()
    {
        if (!$this->isAdmin()) {
            $this->_oTemplate->displayAccessDenied();
            return;
        }

        $sMessage = '';
        if (isset($_POST['save'])) {
            $bEnabled = isset($_POST['media_kit_enabled']) ? '1' : '0';
            $this->_oDb->saveSetting('media_kit_enabled', $bEnabled);
            $sMessage = _t('_bx_creator_msg_saved');
        }

        $bEnabled = (string)$this->_oDb->getSetting('media_kit_enabled', '1') === '1';
        $this->_oTemplate->pageStart();
        $this->_oTemplate->addCssAdmin('forms_adv.css');

        $sHtml = '';
        if ($sMessage !== '')
            $sHtml .= '<div style="margin-bottom:14px;">' . MsgBox($this->_h($sMessage)) . '</div>';
        $sHtml .= '<form method="post" action="' . $this->_h($_SERVER['REQUEST_URI']) . '">';
        $sHtml .= '<p>' . $this->_h(_t('_bx_creator_admin_help')) . '</p>';
        $sHtml .= '<div style="margin:14px 0;"><label><input type="checkbox" name="media_kit_enabled" value="1"' . ($bEnabled ? ' checked="checked"' : '') . ' /> ' . $this->_h(_t('_bx_creator_admin_media_kit')) . '</label>';
        $sHtml .= '<div style="margin-top:4px;font-size:12px;opacity:0.8;">' . $this->_h(_t('_bx_creator_admin_media_kit_help')) . '</div></div>';
        $sHtml .= '<div class="clearfix" style="margin-top:18px;margin-bottom:40px;"><input type="submit" name="save" value="' . $this->_h(_t('_bx_creator_admin_save')) . '" class="bx-btn bx-btn-primary" /></div>';
        $sHtml .= '</form>';

        $sInfo = '<p><a href="' . $this->_h(BX_DOL_URL_ROOT . 'modules/?r=creator/dashboard/') . '">' . $this->_h(_t('_bx_creator_admin_dashboard_link')) . '</a></p>';

        $sPadStart = '<div style="padding-left:20px;padding-right:20px;">';
        echo $this->_oTemplate->adminBlock($sPadStart . $sHtml . '</div>', _t('_bx_creator_admin_title'));
        echo $this->_oTemplate->adminBlock($sPadStart . $sInfo . '</div>', _t('_bx_creator_admin_links_title'));

        $this->_oTemplate->pageCodeAdmin(_t('_bx_creator_admin_title'));
    }

    function serviceIsMediaKitPublic($iProfileId)
    {
        $iProfileId = (int)$iProfileId;
        if ($iProfileId <= 0)
            return false;
        if ((string)$this->_oDb->getSetting('media_kit_enabled', '1') !== '1')
            return false;
        $aKit = $this->_oDb->getMediaKit($iProfileId);
        return (int)$aKit['enabled'] === 1;
    }

    function serviceGetMediaKitAction($iProfileId)
    {
        $aEmpty = array('evalResultCaption' => '', 'evalResultUrl' => '');
        $iProfileId = (int)$iProfileId;
        if (!$this->serviceIsMediaKitPublic($iProfileId))
            return $aEmpty;
        $sNickName = $this->_oDb->getProfileNickName($iProfileId);
        if (empty($sNickName))
            return $aEmpty;
        return array(
            'evalResultCaption' => _t('_bx_creator_media_kit_button'),
            'evalResultUrl' => 'modules/?r=creator/mediakit/' . rawurlencode($sNickName),
        );
    }

    function snapshotAllProfiles()
    {
        $iCount = 0;
        $aIds = $this->_oDb->getActiveProfileIds();
        if (is_array($aIds)) {
            foreach ($aIds as $iProfileId) {
                $this->snapshotProfile((int)$iProfileId);
                $iCount++;
            }
        }
        return $iCount;
    }

    function snapshotProfile($iProfileId)
    {
        $iProfileId = (int)$iProfileId;
        if ($iProfileId <= 0)
            return;
        $aLive = $this->_getLiveStats($iProfileId);
        $this->_oDb->saveDaily($iProfileId, date('Y-m-d'), $aLive['profile_views'], $aLive['post_views'], $aLive['friends']);
    }

    function _renderDashboard($aProfile, $aStats, $aKit, $sMessage)
    {
        $iProfileId = (int)$aProfile['ID'];
        $sKitUrl = $this->_mediaKitUrl($aProfile);

        $sHtml = '';
        if ($sMessage !== '')
            $sHtml .= '<div style="margin-bottom:14px;">' . MsgBox($this->_h($sMessage)) . '</div>';

        $sHtml .= '<div class="bx-creator-hero">';
        $sHtml .= '<div class="bx-creator-avatar"><img src="' . $this->_h($this->_avatarUrl($aProfile)) . '" alt="" /></div>';
        $sHtml .= '<div><h2>' . $this->_h(getNickName($iProfileId)) . '</h2>';
        $sHtml .= '<div class="bx-creator-muted">' . $this->_h(sprintf(_t('_bx_creator_joined'), date('M Y', strtotime($aProfile['DateReg'])))) . ' - <a href="' . $this->_h(getProfileLink($iProfileId)) . '">' . $this->_h(_t('_bx_creator_media_kit_contact')) . '</a></div></div>';
        $sHtml .= '</div>';

        $sHtml .= '<div class="bx-creator-cards">';
        $sHtml .= $this->_statCard(_t('_bx_creator_profile_views'), $aStats['profile_views'], $this->_deltaHtml($aStats['daily'], 'profile_views'));
        $sHtml .= $this->_statCard(_t('_bx_creator_post_views'), $aStats['post_views'], $this->_deltaHtml($aStats['daily'], 'post_views'));
        $sHtml .= $this->_statCard(_t('_bx_creator_friends'), $aStats['friends'], $this->_deltaHtml($aStats['daily'], 'friends'));
        $sHtml .= '</div>';
        $sHtml .= '<p class="bx-creator-muted">' . $this->_h(_t('_bx_creator_friends_help')) . '</p>';

        $sHtml .= '<div class="bx-creator-section">';
        $sHtml .= '<h3>' . $this->_h(_t('_bx_creator_media_kit_title')) . '</h3>';
        $sHtml .= '<p class="bx-creator-muted">' . $this->_h(_t('_bx_creator_media_kit_help')) . '</p>';
        $sHtml .= '<div class="bx-creator-kit">';
        $sHtml .= '<a class="bx-creator-btn" href="' . $this->_h($sKitUrl) . '" target="_blank">' . $this->_h(_t('_bx_creator_media_kit_link')) . '</a>';
        $sHtml .= '<input class="bx-creator-copy" type="text" readonly="readonly" value="' . $this->_h($sKitUrl) . '" onclick="this.select();" />';
        $sHtml .= '</div>';
        $sHtml .= '<form method="post" action="' . $this->_h($_SERVER['REQUEST_URI']) . '" class="bx-creator-form" style="margin-top:14px;">';
        $sHtml .= '<div class="row"><label><input type="checkbox" name="kit_enabled" value="1"' . ((int)$aKit['enabled'] === 1 ? ' checked="checked"' : '') . ' /> ' . $this->_h(_t('_bx_creator_media_kit_enabled')) . '</label></div>';
        $sHtml .= '<div class="row"><label for="kit_headline">' . $this->_h(_t('_bx_creator_media_kit_headline')) . '</label>';
        $sHtml .= '<input id="kit_headline" type="text" name="kit_headline" maxlength="150" value="' . $this->_h($aKit['headline']) . '" />';
        $sHtml .= '<div class="help">' . $this->_h(_t('_bx_creator_media_kit_headline_help')) . '</div></div>';
        $sHtml .= '<div class="row"><label for="kit_about">' . $this->_h(_t('_bx_creator_media_kit_about')) . '</label>';
        $sHtml .= '<textarea id="kit_about" name="kit_about" rows="5">' . $this->_h($aKit['about']) . '</textarea>';
        $sHtml .= '<div class="help">' . $this->_h(_t('_bx_creator_media_kit_about_help')) . '</div></div>';
        $sHtml .= '<div class="clearfix" style="margin-top:12px;"><input type="submit" name="save_kit" value="' . $this->_h(_t('_bx_creator_media_kit_save')) . '" class="bx-btn bx-btn-primary" /></div>';
        $sHtml .= '</form></div>';

        $sHtml .= '<div class="bx-creator-section"><h3>' . $this->_h(_t('_bx_creator_history_title')) . '</h3>';
        $sHtml .= $this->_renderDailyHistory($aStats['daily']);
        $sHtml .= '</div>';

        $sHtml .= '<div class="bx-creator-section"><h3>' . $this->_h(_t('_bx_creator_top_posts')) . '</h3>';
        $sHtml .= $this->_renderTopPosts($aStats['top_posts']);
        $sHtml .= '</div>';

        return $sHtml;
    }

    function _renderMediaKit($aProfile, $aStats, $aKit)
    {
        $iProfileId = (int)$aProfile['ID'];
        $sHeadline = trim((string)$aKit['headline']);
        if ($sHeadline === '')
            $sHeadline = _t('_bx_creator_media_kit_default_headline');
        $sAbout = trim((string)$aKit['about']);
        if ($sAbout === '')
            $sAbout = trim(strip_tags((string)$aProfile['DescriptionMe']));
        if ($sAbout === '')
            $sAbout = _t('_bx_creator_media_kit_no_about');

        $sKitUrl = $this->_mediaKitUrl($aProfile);

        $sHtml = '<div class="bx-creator-mediakit">';
        $sHtml .= '<div class="bx-creator-hero">';
        $sHtml .= '<div class="bx-creator-avatar"><img src="' . $this->_h($this->_avatarUrl($aProfile)) . '" alt="" /></div>';
        $sHtml .= '<div><h2>' . $this->_h($aProfile['NickName']) . '</h2>';
        $sHtml .= '<div class="bx-creator-muted">' . $this->_h($sHeadline) . '</div></div>';
        $sHtml .= '</div>';

        $sHtml .= '<p class="bx-creator-bio">' . nl2br($this->_h($sAbout)) . '</p>';

        $sHtml .= '<div class="bx-creator-cards">';
        $sHtml .= $this->_statCard(_t('_bx_creator_profile_views'), $aStats['profile_views']);
        $sHtml .= $this->_statCard(_t('_bx_creator_post_views'), $aStats['post_views']);
        $sHtml .= $this->_statCard(_t('_bx_creator_friends'), $aStats['friends']);
        $sHtml .= '</div>';

        $sHtml .= '<div class="bx-creator-kit">';
        $sHtml .= '<a class="bx-creator-btn" href="' . $this->_h(getProfileLink($iProfileId)) . '">' . $this->_h(_t('_bx_creator_media_kit_contact')) . '</a>';
        if ((int)getLoggedId() === $iProfileId)
            $sHtml .= '<a class="bx-creator-btn" style="background:#475467;" href="' . $this->_h(BX_DOL_URL_ROOT . 'modules/?r=creator/dashboard/') . '">' . $this->_h(_t('_bx_creator_edit_dashboard')) . '</a>';
        $sHtml .= '</div>';

        $sHtml .= '<div class="bx-creator-section"><h3>' . $this->_h(_t('_bx_creator_media_kit_share')) . '</h3>';
        $sHtml .= '<input class="bx-creator-copy" style="width:100%;max-width:620px;" type="text" readonly="readonly" value="' . $this->_h($sKitUrl) . '" onclick="this.select();" />';
        $sHtml .= '</div>';

        $sHtml .= '<div class="bx-creator-section"><h3>' . $this->_h(_t('_bx_creator_top_posts')) . '</h3>';
        $sHtml .= $this->_renderTopPosts($aStats['top_posts']);
        $sHtml .= '</div>';

        $sHtml .= '<p class="bx-creator-muted" style="margin-top:18px;">' . $this->_h(sprintf(_t('_bx_creator_joined'), date('M Y', strtotime($aProfile['DateReg'])))) . '</p>';
        $sHtml .= '</div>';

        return $sHtml;
    }

    function _statCard($sLabel, $iValue, $sExtra = '')
    {
        return '<div class="bx-creator-card"><div class="num">' . $this->_h(number_format((int)$iValue)) . '</div>'
            . '<div class="label">' . $this->_h($sLabel) . '</div>' . $sExtra . '</div>';
    }

    function _deltaHtml($aDaily, $sField)
    {
        $iCount = count($aDaily);
        if ($iCount < 2)
            return '';
        $aFirst = $aDaily[0];
        $aLast = $aDaily[$iCount - 1];
        $iDiff = (int)$aLast[$sField] - (int)$aFirst[$sField];
        $sSign = $iDiff > 0 ? '+' : '';
        $sDate = date('M j', strtotime($aFirst['day']));
        return '<div class="bx-creator-delta">' . $this->_h($sSign . number_format($iDiff)) . ' ' . $this->_h(sprintf(_t('_bx_creator_since'), $sDate)) . '</div>';
    }

    function _renderDailyHistory($aDaily)
    {
        $aRows = array();
        $aPrev = null;
        foreach ($aDaily as $aRow) {
            if ($aPrev !== null) {
                $aRows[] = array(
                    'day' => $aRow['day'],
                    'profile_views' => (int)$aRow['profile_views'] - (int)$aPrev['profile_views'],
                    'post_views' => (int)$aRow['post_views'] - (int)$aPrev['post_views'],
                    'friends' => (int)$aRow['friends'] - (int)$aPrev['friends'],
                );
            }
            $aPrev = $aRow;
        }
        if (empty($aRows))
            return '<p class="bx-creator-muted">' . $this->_h(_t('_bx_creator_no_history')) . '</p>';

        $aRows = array_reverse(array_slice($aRows, -14));
        $sHtml = '<table class="bx-creator-table"><thead><tr>';
        $sHtml .= '<th>' . $this->_h(_t('_bx_creator_date')) . '</th>';
        $sHtml .= '<th>' . $this->_h(_t('_bx_creator_profile_views')) . '</th>';
        $sHtml .= '<th>' . $this->_h(_t('_bx_creator_post_views')) . '</th>';
        $sHtml .= '<th>' . $this->_h(_t('_bx_creator_friends')) . '</th>';
        $sHtml .= '</tr></thead><tbody>';
        foreach ($aRows as $aRow) {
            $sHtml .= '<tr><td>' . $this->_h(date('M j, Y', strtotime($aRow['day']))) . '</td>'
                . '<td>' . $this->_h($this->_signed($aRow['profile_views'])) . '</td>'
                . '<td>' . $this->_h($this->_signed($aRow['post_views'])) . '</td>'
                . '<td>' . $this->_h($this->_signed($aRow['friends'])) . '</td></tr>';
        }
        $sHtml .= '</tbody></table>';
        return $sHtml;
    }

    function _renderTopPosts($aPosts)
    {
        if (empty($aPosts))
            return '<p class="bx-creator-muted">' . $this->_h(_t('_bx_creator_no_posts')) . '</p>';

        $sHtml = '<ul class="bx-creator-posts">';
        foreach ($aPosts as $aPost) {
            $sHtml .= '<li><a href="' . $this->_h($aPost['url']) . '">' . $this->_h($aPost['title']) . '</a>';
            $sHtml .= '<span class="meta">' . $this->_h($aPost['label']) . ' - ' . $this->_h(number_format((int)$aPost['views'])) . ' ' . $this->_h(_t('_bx_creator_views')) . '</span></li>';
        }
        $sHtml .= '</ul>';
        return $sHtml;
    }

    function _avatarUrl($aProfile)
    {
        bx_import('BxDolMemberInfo');
        $o = BxDolMemberInfo::getObjectInstance(getParam('sys_member_info_thumb'));
        $sUrl = $o ? $o->get($aProfile) : '';
        if (empty($sUrl))
            $sUrl = BX_DOL_URL_ROOT . 'templates/dolphin-8/images/profile.png';
        return $sUrl;
    }

    function _mediaKitUrl($aProfile)
    {
        return BX_DOL_URL_ROOT . 'modules/?r=creator/mediakit/' . rawurlencode($aProfile['NickName']);
    }

    function _resolveProfile($sUser)
    {
        $sUser = trim((string)$sUser);
        if ($sUser === '') {
            $iLogged = (int)getLoggedId();
            return $iLogged ? getProfileInfo($iLogged, true) : false;
        }
        if (ctype_digit($sUser))
            return getProfileInfo((int)$sUser, true);

        $aRow = $this->_oDb->getProfileByNickName($sUser);
        if (!$aRow)
            return false;
        return getProfileInfo((int)$aRow['ID'], true);
    }

    function _getStats($iProfileId)
    {
        $aStats = $this->_getLiveStats($iProfileId);
        $aStats['daily'] = $this->_oDb->getDaily($iProfileId, 30);
        $aStats['top_posts'] = $this->_getTopPosts($iProfileId, 5);
        return $aStats;
    }

    function _getLiveStats($iProfileId)
    {
        $iProfileId = (int)$iProfileId;
        $iProfileViews = (int)$this->_oDb->getOne(
            "SELECT `Views` FROM `Profiles` WHERE `ID` = ? LIMIT 1",
            array($iProfileId)
        );

        $iPostViews = 0;
        foreach ($this->_contentSources() as $aSrc) {
            if (!$this->_tableExists($aSrc['table']))
                continue;
            $iPostViews += (int)$this->_oDb->getOne(
                "SELECT COALESCE(SUM(`" . $aSrc['views'] . "`), 0) FROM `" . $aSrc['table'] . "` " .
                "WHERE `" . $aSrc['owner'] . "` = ? AND " . $aSrc['where'],
                array((string)$iProfileId)
            );
        }

        $iFriends = function_exists('getFriendNumber')
            ? (int)getFriendNumber($iProfileId, 1)
            : (int)$this->_oDb->getOne(
                "SELECT COUNT(*) FROM `sys_friend_list` WHERE `Check` = 1 AND (`ID` = ? OR `Profile` = ?)",
                array($iProfileId, $iProfileId)
            );

        return array(
            'profile_views' => $iProfileViews,
            'post_views' => $iPostViews,
            'friends' => $iFriends,
        );
    }

    function _getTopPosts($iProfileId, $iLimit = 5)
    {
        $iProfileId = (int)$iProfileId;
        $iLimit = (int)$iLimit;
        if ($iLimit < 1)
            $iLimit = 5;

        $aAll = array();
        foreach ($this->_contentSources() as $aSrc) {
            if (!$this->_tableExists($aSrc['table']))
                continue;
            $aRows = $this->_oDb->getAll(
                "SELECT `" . $aSrc['id'] . "` AS `id`, `" . $aSrc['title'] . "` AS `title`, " .
                "`" . $aSrc['uri'] . "` AS `uri`, `" . $aSrc['views'] . "` AS `views` " .
                "FROM `" . $aSrc['table'] . "` WHERE `" . $aSrc['owner'] . "` = ? AND " . $aSrc['where'] . " " .
                "ORDER BY `views` DESC LIMIT " . $iLimit,
                array((string)$iProfileId)
            );
            if (!is_array($aRows))
                continue;
            foreach ($aRows as $aRow) {
                $sTitle = trim((string)$aRow['title']);
                if ($sTitle === '')
                    $sTitle = '#' . (int)$aRow['id'];
                $aAll[] = array(
                    'title' => $sTitle,
                    'views' => (int)$aRow['views'],
                    'url' => BX_DOL_URL_ROOT . $aSrc['url_prefix'] . rawurlencode((string)$aRow['uri']),
                    'label' => _t($aSrc['label']),
                );
            }
        }

        usort($aAll, array($this, '_sortPosts'));
        return array_slice($aAll, 0, $iLimit);
    }

    function _sortPosts($a, $b)
    {
        if ($a['views'] == $b['views'])
            return strcasecmp($a['title'], $b['title']);
        return $a['views'] < $b['views'] ? 1 : -1;
    }

    function _contentSources()
    {
        return array(
            'blog' => array(
                'table' => 'bx_blogs_posts',
                'owner' => 'OwnerID',
                'id' => 'PostID',
                'title' => 'PostCaption',
                'uri' => 'PostUri',
                'views' => 'Views',
                'where' => "`PostStatus` = 'approval'",
                'label' => '_bx_creator_type_blog',
                'url_prefix' => 'modules/boonex/blogs/blogs.php?action=show_member_post&postUri=',
            ),
            'photo' => array(
                'table' => 'bx_photos_main',
                'owner' => 'Owner',
                'id' => 'ID',
                'title' => 'Title',
                'uri' => 'Uri',
                'views' => 'Views',
                'where' => "`Status` = 'approved'",
                'label' => '_bx_creator_type_photo',
                'url_prefix' => 'modules/?r=photos/view/',
            ),
            'video' => array(
                'table' => 'RayVideoFiles',
                'owner' => 'Owner',
                'id' => 'ID',
                'title' => 'Title',
                'uri' => 'Uri',
                'views' => 'Views',
                'where' => "`Status` = 'approved'",
                'label' => '_bx_creator_type_video',
                'url_prefix' => 'modules/?r=videos/view/',
            ),
            'article' => array(
                'table' => 'bx_arl_entries',
                'owner' => 'author_id',
                'id' => 'id',
                'title' => 'caption',
                'uri' => 'uri',
                'views' => 'view_count',
                'where' => "`status` = 0",
                'label' => '_bx_creator_type_article',
                'url_prefix' => 'modules/?r=articles/view/',
            ),
            'file' => array(
                'table' => 'bx_files_main',
                'owner' => 'Owner',
                'id' => 'ID',
                'title' => 'Title',
                'uri' => 'Uri',
                'views' => 'Views',
                'where' => "`Status` = 'approved'",
                'label' => '_bx_creator_type_file',
                'url_prefix' => 'modules/?r=files/view/',
            ),
            'store' => array(
                'table' => 'bx_store_products',
                'owner' => 'author_id',
                'id' => 'id',
                'title' => 'title',
                'uri' => 'uri',
                'views' => 'views',
                'where' => "`status` = 'approved'",
                'label' => '_bx_creator_type_store',
                'url_prefix' => 'modules/?r=store/view/',
            ),
        );
    }

    function _tableExists($sTable)
    {
        return (bool)$this->_oDb->getOne(
            "SELECT COUNT(*) FROM `information_schema`.`tables` WHERE `table_schema` = DATABASE() AND `table_name` = ?",
            array($sTable)
        );
    }

    function _signed($iValue)
    {
        $iValue = (int)$iValue;
        return ($iValue > 0 ? '+' : '') . number_format($iValue);
    }

    function _strLen($s)
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    }

    function _subStr($s, $iStart, $iLength)
    {
        return function_exists('mb_substr') ? mb_substr($s, $iStart, $iLength, 'UTF-8') : substr($s, $iStart, $iLength);
    }

    function _h($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    function _css()
    {
        return '<style>'
            . '.bx-creator-hero{display:flex;flex-wrap:wrap;align-items:center;gap:18px;margin-bottom:22px;}'
            . '.bx-creator-avatar{width:84px;height:84px;border-radius:14px;overflow:hidden;background:#eef2f7;flex:none;}'
            . '.bx-creator-avatar img{display:block;width:100%;height:100%;object-fit:cover;}'
            . '.bx-creator-hero h2{margin:0 0 4px;font-size:24px;}'
            . '.bx-creator-muted{color:#667085;font-size:13px;}'
            . '.bx-creator-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:16px;}'
            . '.bx-creator-card{border:1px solid #d9e2ec;border-radius:12px;padding:16px;background:#f8fafc;}'
            . '.bx-creator-card .num{font-size:28px;font-weight:700;line-height:1.1;margin-bottom:4px;}'
            . '.bx-creator-card .label{font-weight:700;}'
            . '.bx-creator-delta{color:#1a7f37;font-size:13px;margin-top:4px;}'
            . '.bx-creator-section{margin-top:24px;}'
            . '.bx-creator-section h3{margin:0 0 10px;font-size:18px;}'
            . '.bx-creator-table{width:100%;border-collapse:collapse;font-size:14px;}'
            . '.bx-creator-table th,.bx-creator-table td{padding:7px 8px;border-bottom:1px solid #e6edf3;text-align:left;}'
            . '.bx-creator-table th{background:#f8fafc;font-size:13px;}'
            . '.bx-creator-posts{list-style:none;padding:0;margin:0;}'
            . '.bx-creator-posts li{padding:9px 0;border-bottom:1px solid #e6edf3;}'
            . '.bx-creator-posts a{font-weight:700;}'
            . '.bx-creator-posts .meta{color:#667085;font-size:13px;margin-left:8px;}'
            . '.bx-creator-kit{display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin:10px 0;}'
            . '.bx-creator-kit input[type=text],.bx-creator-form input[type=text],.bx-creator-form textarea,.bx-creator-copy{width:100%;max-width:720px;box-sizing:border-box;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;}'
            . '.bx-creator-form label{display:block;font-weight:700;margin-bottom:4px;}'
            . '.bx-creator-form .row{margin-bottom:14px;}'
            . '.bx-creator-form .help{color:#667085;font-size:12px;margin-top:4px;}'
            . '.bx-creator-btn{display:inline-block;padding:10px 18px;background:#1f6feb;color:#fff !important;border:0;border-radius:8px;font-weight:700;cursor:pointer;text-decoration:none;}'
            . '.bx-creator-copy{flex:1 1 280px;max-width:520px;}'
            . '.bx-creator-mediakit{max-width:820px;}'
            . '.bx-creator-bio{line-height:1.6;margin:12px 0 20px;}'
            . '@media(max-width:720px){.bx-creator-cards{grid-template-columns:1fr;}.bx-creator-table{font-size:13px;}}'
            . '</style>';
    }
}
