<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

require_once(BX_DIRECTORY_PATH_CLASSES . 'BxDolModuleDb.php');

define('BX_PAGES_TABLE', 'bx_pages_main');
define('BX_PAGES_POSTS_TABLE', 'bx_pages_posts');
define('BX_PAGES_LEADS_TABLE', 'bx_pages_leads');

/**
 * Pages module data.
 * One table keeps the business pages and the band pages.
 * The Kind column tells the two groups apart.
 */
class BxPagesDb extends BxDolModuleDb
{
    var $_oConfig;

    var $sTable = BX_PAGES_TABLE;

    /**
     * Constructor.
     */
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);

        $this->_oConfig = $oConfig;
    }

    /**
     * Get all pages of one kind.
     */
    function getPages($sKind = 'business', $iOwner = 0)
    {
        $aBindings = array($sKind);

        $sSql = "SELECT * FROM `" . BX_PAGES_TABLE . "` WHERE `Kind` = ?";
        if ($iOwner) {
            $sSql .= " AND `Owner` = ?";
            $aBindings[] = (int)$iOwner;
        }
        $sSql .= " ORDER BY `Date` DESC";

        return $this->getAll($sSql, $aBindings);
    }

    /**
     * Get the pages of one member. Both kinds.
     */
    function getOwnerPages($iOwner)
    {
        return $this->getAll("SELECT * FROM `" . BX_PAGES_TABLE . "` WHERE `Owner` = ? ORDER BY `Date` DESC", array((int)$iOwner));
    }

    /**
     * Get one page of one member of the given kind.
     */
    function getOwnerPage($iOwner, $sKind)
    {
        return $this->getRow("SELECT * FROM `" . BX_PAGES_TABLE . "` WHERE `Owner` = ? AND `Kind` = ? LIMIT 1", array((int)$iOwner, $sKind));
    }

    /**
     * Count the pages of one member of the given kind.
     */
    function getOwnerPagesCount($iOwner, $sKind)
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `" . BX_PAGES_TABLE . "` WHERE `Owner` = ? AND `Kind` = ?", array((int)$iOwner, $sKind));
    }

    /**
     * Get one page by its ID.
     */
    function getPage($iId)
    {
        return $this->getRow("SELECT * FROM `" . BX_PAGES_TABLE . "` WHERE `ID` = ? LIMIT 1", array((int)$iId));
    }

    /**
     * Get every page. The admin list uses this.
     */
    function getAllPages()
    {
        return $this->getAll("SELECT * FROM `" . BX_PAGES_TABLE . "` ORDER BY `Date` DESC");
    }

    /**
     * Add one view to a page.
     */
    function addView($iId)
    {
        return $this->query("UPDATE `" . BX_PAGES_TABLE . "` SET `Views` = `Views` + 1 WHERE `ID` = ?", array((int)$iId));
    }

    /**
     * Save the picture address of a page in one column.
     * @param string $sColumn one of Logo, Avatar, Cover
     */
    function setMedia($iId, $sColumn, $sPath)
    {
        $aColumns = array('Logo', 'Avatar', 'Cover');
        if (!in_array($sColumn, $aColumns))
            return false;

        return $this->query("UPDATE `" . BX_PAGES_TABLE . "` SET `" . $sColumn . "` = ? WHERE `ID` = ?", array($sPath, (int)$iId));
    }

    /**
     * Save the logo address of a page.
     */
    function setLogo($iId, $sLogo)
    {
        return $this->setMedia($iId, 'Logo', $sLogo);
    }

    /**
     * Get the timeline posts of one page. Newest first.
     */
    function getPosts($iPageId)
    {
        return $this->getAll("SELECT * FROM `" . BX_PAGES_POSTS_TABLE . "` WHERE `PageID` = ? ORDER BY `Date` DESC, `ID` DESC", array((int)$iPageId));
    }

    /**
     * Count the timeline posts of one page.
     */
    function getPostsCount($iPageId)
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `" . BX_PAGES_POSTS_TABLE . "` WHERE `PageID` = ?", array((int)$iPageId));
    }

    /**
     * Get the last post of one page.
     */
    function getLatestPost($iPageId)
    {
        return $this->getRow("SELECT * FROM `" . BX_PAGES_POSTS_TABLE . "` WHERE `PageID` = ? ORDER BY `Date` DESC, `ID` DESC LIMIT 1", array((int)$iPageId));
    }

    /**
     * Get one timeline post by its ID.
     */
    function getPost($iId)
    {
        return $this->getRow("SELECT * FROM `" . BX_PAGES_POSTS_TABLE . "` WHERE `ID` = ? LIMIT 1", array((int)$iId));
    }

    /**
     * True when the member follows the page.
     */
    function isFollower($iPageId, $iUserId)
    {
        if (!$iPageId || !$iUserId)
            return false;

        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_sbs_entries` AS `e` INNER JOIN `sys_sbs_types` AS `t` ON `t`.`id` = `e`.`subscription_id` WHERE `t`.`unit` = 'bx_pages' AND `t`.`action` = '' AND `e`.`object_id` = ? AND `e`.`subscriber_id` = ? AND `e`.`subscriber_type` = 1", array((int)$iPageId, (int)$iUserId)) > 0;
    }

    /**
     * Add a post to the timeline of one page.
     */
    function addPost($iPageId, $iAuthor, $sContent)
    {
        $bResult = $this->query("INSERT INTO `" . BX_PAGES_POSTS_TABLE . "` (`PageID`, `Author`, `Content`, `Date`) VALUES (?, ?, ?, ?)", array((int)$iPageId, (int)$iAuthor, $sContent, time()));
        return $bResult ? (int)$this->lastId() : 0;
    }

    /**
     * Delete all timeline posts of one page.
     */
    function deletePosts($iPageId)
    {
        return $this->query("DELETE FROM `" . BX_PAGES_POSTS_TABLE . "` WHERE `PageID` = ?", array((int)$iPageId));
    }

    /**
     * Number of people who follow one page.
     */
    function getFollowersCount($iPageId)
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `sys_sbs_entries` AS `e` INNER JOIN `sys_sbs_types` AS `t` ON `t`.`id` = `e`.`subscription_id` WHERE `t`.`unit` = 'bx_pages' AND `t`.`action` = '' AND `e`.`object_id` = ?", array((int)$iPageId));
    }

    /**
     * Remove the follow subscriptions of one page.
     */
    function deleteFollowers($iPageId)
    {
        return $this->query("DELETE `e` FROM `sys_sbs_entries` AS `e` INNER JOIN `sys_sbs_types` AS `t` ON `t`.`id` = `e`.`subscription_id` WHERE `t`.`unit` = 'bx_pages' AND `t`.`action` = '' AND `e`.`object_id` = ?", array((int)$iPageId));
    }

    /**
     * Add one lead from a business page contact form.
     */
    function addLead($iPageId, $iSenderProfileId, $sName, $sEmail, $sMessage)
    {
        $bResult = $this->query(
            "INSERT INTO `" . BX_PAGES_LEADS_TABLE . "` (`PageID`, `SenderProfileID`, `Name`, `Email`, `Message`, `Date`) VALUES (?, ?, ?, ?, ?, ?)",
            array((int)$iPageId, (int)$iSenderProfileId, (string)$sName, (string)$sEmail, (string)$sMessage, time())
        );
        return $bResult ? (int)$this->lastId() : 0;
    }

    /**
     * Count the leads of one page.
     */
    function getLeadsCount($iPageId)
    {
        return (int)$this->getOne("SELECT COUNT(*) FROM `" . BX_PAGES_LEADS_TABLE . "` WHERE `PageID` = ?", array((int)$iPageId));
    }

    /**
     * Get the latest leads for all pages of one owner.
     */
    function getRecentLeadsByOwner($iOwner, $iLimit = 20)
    {
        $iLimit = max(1, (int)$iLimit);
        return $this->getAll(
            "SELECT l.*, p.`Title` AS `PageTitle`, p.`Kind` AS `PageKind`
             FROM `" . BX_PAGES_LEADS_TABLE . "` AS l
             INNER JOIN `" . BX_PAGES_TABLE . "` AS p ON p.`ID` = l.`PageID`
             WHERE p.`Owner` = ?
             ORDER BY l.`Date` DESC, l.`ID` DESC
             LIMIT " . $iLimit,
            array((int)$iOwner)
        );
    }

    /**
     * Delete all leads of one page.
     */
    function deleteLeads($iPageId)
    {
        return $this->query("DELETE FROM `" . BX_PAGES_LEADS_TABLE . "` WHERE `PageID` = ?", array((int)$iPageId));
    }

    /**
     * Ad impressions, clicks and active ads for the linked FM Ad Server account.
     * Returns available=false when the ad server tables are missing.
     */
    function getFmadserverStatsForProfile($iProfileId, $sEmail = '')
    {
        try {
            if (!$this->getOne("SHOW TABLES LIKE 'bx_fmadserver_users'")
                || !$this->getOne("SHOW TABLES LIKE 'bx_fmadserver_ads'")
                || !$this->getOne("SHOW TABLES LIKE 'bx_fmadserver_ad_events'")
            ) {
                return array('available' => false);
            }

            $iUserId = 0;
            $iProfileId = (int)$iProfileId;
            if ($iProfileId > 0 && $this->getOne("SHOW COLUMNS FROM `bx_fmadserver_users` LIKE 'profile_id'")) {
                $iUserId = (int)$this->getOne(
                    "SELECT `id` FROM `bx_fmadserver_users` WHERE `profile_id` = ? LIMIT 1",
                    array($iProfileId)
                );
            }

            $sEmail = strtolower(trim((string)$sEmail));
            if (!$iUserId && $sEmail !== '') {
                $iUserId = (int)$this->getOne(
                    "SELECT `id` FROM `bx_fmadserver_users` WHERE LOWER(`email`) = ? LIMIT 1",
                    array($sEmail)
                );
            }

            if (!$iUserId)
                return array('available' => true, 'linked' => false);

            $iImpressions = (int)$this->getOne(
                "SELECT COUNT(*) FROM `bx_fmadserver_ad_events` AS e
                 INNER JOIN `bx_fmadserver_ads` AS a ON a.`id` = e.`ad_id`
                 WHERE a.`owner_user_id` = ? AND e.`event_type` = 'impression'",
                array($iUserId)
            );
            $iClicks = (int)$this->getOne(
                "SELECT COUNT(*) FROM `bx_fmadserver_ad_events` AS e
                 INNER JOIN `bx_fmadserver_ads` AS a ON a.`id` = e.`ad_id`
                 WHERE a.`owner_user_id` = ? AND e.`event_type` = 'click'",
                array($iUserId)
            );
            $iActiveAds = (int)$this->getOne(
                "SELECT COUNT(*) FROM `bx_fmadserver_ads` WHERE `owner_user_id` = ? AND `status` = 'active'",
                array($iUserId)
            );

            return array(
                'available' => true,
                'linked' => true,
                'impressions' => $iImpressions,
                'clicks' => $iClicks,
                'active_ads' => $iActiveAds,
            );
        } catch (Throwable $e) {
            return array('available' => false);
        }
    }

    /**
     * Delete a page, its pictures, timeline and leads.
     */
    function deletePage($iId)
    {
        $aPage = $this->getPage($iId);
        if (!$aPage)
            return false;

        foreach (array('Logo', 'Avatar', 'Cover') as $sColumn) {
            if (!empty($aPage[$sColumn]))
                @unlink(BX_DIRECTORY_PATH_ROOT . $aPage[$sColumn]);
        }

        $this->deletePosts($iId);
        $this->deleteLeads($iId);
        $this->deleteFollowers($iId);

        return $this->query("DELETE FROM `" . BX_PAGES_TABLE . "` WHERE `ID` = ? LIMIT 1", array((int)$iId));
    }
}
