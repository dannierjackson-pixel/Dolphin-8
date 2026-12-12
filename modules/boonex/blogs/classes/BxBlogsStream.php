<?php

/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Live stream helper for the Blogs module.
 *
 * A blog post can hold one live stream link. The link is either the player
 * page of the streaming server (shown in an iframe) or an HLS playlist
 * (.m3u8, played by hls.js). RTMP links are not accepted, because browsers
 * cannot play RTMP. The streaming server must turn RTMP into HLS or into a
 * player page first.
 */
class BxBlogsStream
{
    /**
     * Allowed hosts from the site setting `bx_blogs_stream_hosts`.
     * An empty list means that any host is allowed.
     */
    static function getHosts()
    {
        $sHosts = trim((string)getParam('bx_blogs_stream_hosts'));
        if ('' === $sHosts)
            return array();

        $aHosts = preg_split('~[\s,;]+~', $sHosts);
        $aResult = array();
        foreach ($aHosts as $sHost) {
            $sHost = strtolower(trim($sHost));
            $sHost = preg_replace('~^https?://~i', '', $sHost);
            $sHost = rtrim($sHost, '/');
            if ('' !== $sHost)
                $aResult[] = $sHost;
        }

        return $aResult;
    }

    /**
     * An empty link is valid (no live stream). A link with a bad format or
     * with a host that is not on the list is not valid.
     */
    static function isUrlAllowed($sUrl)
    {
        $sUrl = trim((string)$sUrl);
        if ('' === $sUrl)
            return true;

        if (!preg_match('~^https?://[^\s"\'<>]+$~i', $sUrl))
            return false;

        $aUrl = parse_url($sUrl);
        if (!$aUrl || empty($aUrl['host']))
            return false;

        $aHosts = self::getHosts();
        if (!$aHosts)
            return true;

        return in_array(strtolower($aUrl['host']), $aHosts);
    }

    /**
     * Pattern for the form checker. The empty value is valid.
     */
    static function getCheckerPattern()
    {
        $aHosts = self::getHosts();
        if ($aHosts) {
            $aQuoted = array();
            foreach ($aHosts as $sHost)
                $aQuoted[] = preg_quote($sHost, '~');
            $sHostPattern = '(?:' . implode('|', $aQuoted) . ')';
        } else {
            $sHostPattern = '[^\s"\'<>/]+';
        }

        return '~^(|https?://' . $sHostPattern . '(?::\d+)?(?:[/?#][^\s"\'<>]*)?)$~i';
    }

    /**
     * Return the player HTML for the full post page.
     */
    static function getPlayerCode($sUrl, &$oTemplate)
    {
        $sUrl = trim((string)$sUrl);
        if ('' === $sUrl || !self::isUrlAllowed($sUrl))
            return '';

        $sUrlAttr = bx_html_attribute($sUrl);

        if (preg_match('~\.m3u8($|\?)~i', $sUrl)) {
            $oTemplate->addJs('plugins/hls/|hls.light.min.js');
            $oTemplate->addJs('live_stream.js');

            return '<div class="bx-blog-live-stream">'
                . '<video class="bx-blog-live-video" controls playsinline preload="none" data-hls-url="' . $sUrlAttr . '"></video>'
                . '</div>';
        }

        return '<div class="bx-blog-live-stream">'
            . '<iframe class="bx-blog-live-frame" src="' . $sUrlAttr . '" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen loading="lazy" referrerpolicy="no-referrer" title="Live stream"></iframe>'
            . '</div>';
    }
}
