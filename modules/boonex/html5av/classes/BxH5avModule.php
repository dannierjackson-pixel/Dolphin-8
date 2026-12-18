<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolModule');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/videos/classes/BxVideosMedia.php');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/sounds/classes/BxSoundsMedia.php');
require_once(BX_DIRECTORY_PATH_MODULES . 'boonex/html5av/classes/BxVideoCommentsMedia.php');

define('BX_H5AV_FALLBACK', false);

define('BX_H5AV_VIDEO_EMBED_HEIGHT', 315);
define('BX_H5AV_VIDEO_EMBED_WIDTH', 560);

define('BX_H5AV_AUDIO_EMBED_HEIGHT', 54);
define('BX_H5AV_AUDIO_EMBED_WIDTH', 560);
if (!defined('STATUS_APPROVED')) define('STATUS_APPROVED', 'approved');
if (!defined('STATUS_DISAPPROVED')) define('STATUS_DISAPPROVED', 'disapproved');
if (!defined('STATUS_PENDING')) define('STATUS_PENDING', 'pending');
if (!defined('STATUS_PROCESSING')) define('STATUS_PROCESSING', 'processing');
if (!defined('STATUS_FAILED')) define('STATUS_FAILED', 'failed');

class BxH5avModule extends BxDolModule
{

    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    function actionVideoEmbed ($iFileId = 0)
    {
        list($sPlayer, $sMessage) = $this->getVideoPlayer ($iFileId, false, false, 'height:' . BX_H5AV_VIDEO_EMBED_HEIGHT . 'px;');
        echo $this->_oTemplate->parseHtmlByName('embed.html', array(
            'body' => $sPlayer,
            'bx_if:message' => array(
                'condition' => !(bool)$sPlayer,
                'content' => array('message' => $sMessage),
            )
        ));
    }

    function actionAudioEmbed ($iFileId = 0)
    {
        list($sPlayer, $sMessage) = $this->getAudioPlayer ($iFileId, false, 'height:' . BX_H5AV_AUDIO_EMBED_HEIGHT . 'px;');
        echo $this->_oTemplate->parseHtmlByName('embed.html', array(
            'body' => $sPlayer,
            'bx_if:message' => array(
                'condition' => !(bool)$sPlayer,
                'content' => array('message' => $sMessage),
            )
        ));
    }

    function actionCmtsEmbed ($iFileId = 0)
    {
        list($sPlayer, $sMessage) = $this->getCmtsPlayer ($iFileId);
        echo $this->_oTemplate->parseHtmlByName('embed.html', array(
            'body' => $sPlayer,
            'bx_if:message' => array(
                'condition' => !(bool)$sPlayer,
                'content' => array('message' => $sMessage),
            )
        ));
    }

    function actionCmtsStream ($iFileId = 0)
    {
        $iFileId = (int)$iFileId;
        $sToken = isset($_GET['token']) ? $_GET['token'] : '';
        if (!$iFileId || !BxVideoCommentsMedia::checkToken($iFileId, $sToken)) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Forbidden';
            exit;
        }

        $aFile = $this->_oDb->getRow("SELECT `ID`, `Uri` FROM `RayVideo_commentsFiles` WHERE `ID` = ?", array($iFileId));
        if (!$aFile) {
            header('HTTP/1.1 404 Not Found');
            exit;
        }

        $sExt = isset($_GET['ext']) ? strtolower(preg_replace('/[^a-z0-9]/', '', $_GET['ext'])) : '';
        $sPath = BxVideoCommentsMedia::findFile($iFileId, $sExt);
        if (!$sPath) {
            header('HTTP/1.1 404 Not Found');
            exit;
        }
        if (!$sExt)
            $sExt = strtolower(pathinfo($sPath, PATHINFO_EXTENSION));

        $sFilename = (!empty($aFile['Uri']) ? $aFile['Uri'] : ('video_comment_' . $iFileId)) . '.' . $sExt;
        BxVideoCommentsMedia::readFile($sPath, BxVideoCommentsMedia::getMime($sExt), $sFilename, false);
        exit;
    }
    
    /**
     * Audio Embed
     */ 
    function serviceResponseAudioEmbed ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        $oAlert->aExtras['override'] = '<iframe width="' . BX_H5AV_AUDIO_EMBED_WIDTH . '" height="' . BX_H5AV_AUDIO_EMBED_HEIGHT . '" src="' . BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'audio_embed/' . $iFileId . '" frameborder="0" allowfullscreen></iframe>';

        return true;
    }
    
    /**
     * Video Embed
     */ 
    function serviceResponseVideoEmbed ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        if (!($aFile = $this->_oDb->getRow("SELECT * FROM `RayVideoFiles` WHERE `ID` = ?", [$iFileId])))
            return false;

        if ("" == $aFile['Source']) {
            $oAlert->aExtras['override'] = '<iframe width="' . BX_H5AV_VIDEO_EMBED_WIDTH . '" height="' . BX_H5AV_VIDEO_EMBED_HEIGHT . '" src="' . BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'video_embed/' . $iFileId . '" frameborder="0" allowfullscreen></iframe>';
        }

        return true;
    }

    /**
     * Video Player
     */
    function serviceResponseVideoPlayer ($oAlert)
    {
        if(!empty($oAlert->aExtras['extra']['ext']))
            return true;

        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        list($sPlayer, $sMessage) = $this->getVideoPlayer ($iFileId);

        if ($sPlayer || $sMessage)
            $oAlert->aExtras['override'] = ($sPlayer ? $sPlayer : $this->_oTemplate->addCss(array('default.css', 'common.css', 'general.css'), true) . MsgBox($sMessage));

        return true;
    }

    function getVideoPlayer ($iFileId, $bEnableAutoplay = true, $bSetMaxHeight = true, $sCustomStyles = '')
    {
        if (!($aFile = $this->_oDb->getRow("SELECT * FROM `RayVideoFiles` WHERE `ID` = ?", [$iFileId])))
            return array(false, _t('_sys_media_not_found'));

        BxVideosMedia::getConfig();
        $aRet = array(false, false);
        switch($aFile['Status']) {
            case STATUS_PENDING:
            case STATUS_PROCESSING:
                $aRet = array(false, _t('_sys_media_processing'));
                break;
            case STATUS_DISAPPROVED:
                if (!isAdmin()) {
                    $aRet = array(false, _t('_sys_media_disapproved'));
                    break;            
                }    
            case STATUS_APPROVED:
                $sVideoExt = BxVideosMedia::getStoredExt($iFileId);
                if ($sVideoExt) {
                    $sToken = BxVideosMedia::getToken($iFileId);
                    $sSourceWebm = '';
                    $sSourceMain = '<source type="' . BxVideosMedia::getMime($sVideoExt) . '" src="' . BX_DOL_URL_ROOT . 'm/videos/stream/' . $iFileId . '?token=' . rawurlencode($sToken) . '&ext=' . rawurlencode($sVideoExt) . '" />';

                    $sWebmPath = BxVideosMedia::getDir(false) . $iFileId . '.webm';
                    if ('webm' != $sVideoExt && is_file($sWebmPath)) {
                        $sSourceWebm = '<source type=\'video/webm; codecs="vp8, vorbis"\' src="' . BX_DOL_URL_ROOT . 'm/videos/stream/' . $iFileId . '?token=' . rawurlencode($sToken) . '&ext=webm" />';
                    }

                    $sId = 'bx-media-' . genRndPwd(8, false);
                    $sJs = $sSourceWebm ? '' : '
                            var eMedia = document.createElement("video");
                            if (eMedia.canPlayType && !eMedia.canPlayType("video/x-m4v")) {
                                var sReplace = "' . bx_js_string('<b>Your browser doesn\'t support this media playback.</b>', BX_ESCAPE_STR_QUOTE) . '";
                                $("#' . $sId . '").replaceWith(sReplace);
                            }';
                    $sJs .= $aFile['Time'] ? '' : '
                            eFile.on("canplay", function (e) {
                                $.post("' . BX_DOL_URL_ROOT . 'm/videos/update_file_time/", {
                                    id: ' . $iFileId . ',
                                    time: parseInt(this.duration * 1000)
                                });
                            });';

                    $sAutoPlay = $bEnableAutoplay && BxVideosMedia::getSetting('autoPlay') && class_exists('BxVideosPageView') ? 'autoplay' : '';
                    $sPosterUrl = BxVideosMedia::getPosterUrl($iFileId);
                    $sPoster = $sPosterUrl ? ' poster="' . $sPosterUrl . '" ' : '';
                    $sStyleMaxHeight = $bSetMaxHeight ? 'max-height:' . BxVideosMedia::getSetting('player_height') . 'px;' : '';

                    $sPlayer = '
                        <video controls preload="metadata" autobuffer ' . $sAutoPlay . $sPoster . ' style="width:100%;' . $sStyleMaxHeight . $sCustomStyles . '" id="' . $sId . '">
                            ' . $sSourceWebm . '
                            ' . $sSourceMain . '
                            <b>Can not playback media - your browser doesn\'t support HTML5 audio/video tag.</b>
                        </video>
                        <script>
                            var eFile = $("#' . $sId . '");
                            eFile.on("play", function () {
                                var ePlaying = this;
                                $("video").each(function () {
                                    if (this != ePlaying)
                                        this.pause();
                                });
                            });
                            ' . $sJs . '
                        </script>';
                    $aRet = array($sPlayer, '');
                break;
                }
            case STATUS_FAILED:
            default:
                $aRet = array(false, _t('_sys_media_not_found'));
                break;
        }

        return $aRet;
    }

    /**
     * Video Convert
     */
    function serviceResponseVideoConvert ($oAlert)
    {

        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        if (!$oAlert->aExtras['result'])
            return true;

        $sFfmpegPath = $oAlert->aExtras['ffmpeg'];
        $sTempFile = $oAlert->aExtras['tmp_file'];
        $iBitrate = $oAlert->aExtras['bitrate'];
        $sSize = $oAlert->aExtras['size'];
        $sPlayFile = $sTempFile . '.webm';

        if (!file_exists($sTempFile))
            $sTempFile .= '.flv';

        $sCommand = $sFfmpegPath . " -y -i " . $sTempFile . " -acodec libvorbis -b:a 128k -ar 44100 -b:v {$iBitrate}k -s {$sSize} " . $sPlayFile;
        popen($sCommand, "r");

        return true;
    }

    /**
     * Video Delete
     */
    function serviceResponseVideoDelete ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        BxVideosMedia::deleteVideoFiles($iFileId);

        return true;
    }

    /**
     * Audio Player
     */
    function serviceResponseAudioPlayer ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        list($sPlayer, $sMessage) = $this->getAudioPlayer ($iFileId);

        if ($sPlayer || $sMessage)
            $oAlert->aExtras['override'] = ($sPlayer ? $sPlayer : $this->_oTemplate->addCss(array('default.css', 'common.css', 'general.css'), true) . MsgBox($sMessage));

        return true;
    }

    function getAudioPlayer ($iFileId, $bEnableAutoplay = true, $sCustomStyles = '')
    {
        if (!($aFile = $this->_oDb->getRow("SELECT * FROM `RayMp3Files` WHERE `ID` = ?", [$iFileId])))
            return array(false, _t('_sys_media_not_found'));

        BxSoundsMedia::getConfig();
        $aRet = array(false, false);
        switch($aFile['Status']) {
            case STATUS_PENDING:
            case STATUS_PROCESSING:
                $aRet = array(false, _t('_sys_media_processing'));
                break;
            case STATUS_DISAPPROVED:
                if (!isAdmin()) {
                    $aRet = array(false, _t('_sys_media_disapproved'));
                    break;
                }                
            case STATUS_APPROVED:
                $sAudioExt = BxSoundsMedia::getStoredExt($iFileId);
                if ($sAudioExt) {
                    $sToken = BxSoundsMedia::getToken($iFileId);
                    $sSourceOgg = '';
                    $sSourceMain = '<source type="' . BxSoundsMedia::getMime($sAudioExt) . '" src="' . BX_DOL_URL_ROOT . 'm/sounds/stream/' . $iFileId . '?token=' . rawurlencode($sToken) . '&ext=' . rawurlencode($sAudioExt) . '" />';

                    if ('ogg' != $sAudioExt && BxSoundsMedia::findFile($iFileId, 'ogg'))
                        $sSourceOgg = '<source type=\'audio/ogg; codecs="vorbis"\' src="' . BX_DOL_URL_ROOT . 'm/sounds/stream/' . $iFileId . '?token=' . rawurlencode($sToken) . '&ext=ogg" />';

                    $sId = 'bx-media-' . genRndPwd(8, false);
                    $sJs = ($sSourceOgg || 'mp3' != $sAudioExt) ? '' : '
                            var eMedia = document.createElement("audio");
                            if (eMedia.canPlayType && !eMedia.canPlayType("audio/mpeg")) {
                                var sReplace = "' . bx_js_string('<b>Your browser doesn\'t support this media playback.</b>', BX_ESCAPE_STR_QUOTE) . '";
                                $("#' . $sId . '").replaceWith(sReplace);
                            }';
                    $sJs .= $aFile['Time'] ? '' : '
                            eFile.on("canplay", function (e) {
                                $.post("' . BX_DOL_URL_ROOT . 'm/sounds/update_file_time/", {
                                    id: ' . $iFileId . ',
                                    time: parseInt(this.duration * 1000)
                                });
                            });';
                    $sAutoPlay = $bEnableAutoplay && BxSoundsMedia::getSetting('autoPlay') && class_exists('BxSoundsPageView') ? 'autoplay' : '';
                    $sPlayer = '
                        <audio controls ' . $sAutoPlay . ' preload="metadata" autobuffer style="width:100%; ' . $sCustomStyles . '" id="' . $sId . '">
                            ' . $sSourceMain . '
                            ' . $sSourceOgg . '
                            <b>Can not playback media - your browser doesn\'t support HTML5 audio/video tag.</b>
                        </audio>
                        <script>
                            var eFile = $("#' . $sId . '");
                            eFile.on("play", function () {
                                var ePlaying = this;
                                $("audio").each(function () {
                                    if (this != ePlaying)
                                        this.pause();
                                });
                            });
                            ' . $sJs . '
                        </script>';
                    $aRet = array($sPlayer, '');
                    break;
                }
            case STATUS_FAILED:
            default:
                $aRet = array(false, _t('_sys_media_not_found'));
                break;
        }

        return $aRet;
    }
    
    /**
     * Audio Convert
     */
    function serviceResponseAudioConvert ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        if (!$oAlert->aExtras['result'])
            return true;

        $sFfmpegPath = $oAlert->aExtras['ffmpeg'];
        $sTempFile = $oAlert->aExtras['tmp_file'];
        $iBitrate = $oAlert->aExtras['bitrate'];
        $sPlayFile = $sTempFile . '.ogg';

        $sCommand = $sFfmpegPath . " -y -i " . $sTempFile . '.mp3' . " -vn -b:a " . $iBitrate . "k -acodec libvorbis " . $sPlayFile;
        popen($sCommand, "r");

        return true;
    }

    /**
     * Audio Delete
     */
    function serviceResponseAudioDelete ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        BxSoundsMedia::deleteMusicFiles($iFileId);

        return true;
    }

    function getCmtsPlayer ($iFileId)
    {
        $iFileId = (int)$iFileId;
        if (!($aFile = $this->_oDb->getRow("SELECT * FROM `RayVideo_commentsFiles` WHERE `ID` = ?", array($iFileId))))
            return array(false, _t('_sys_media_not_found'));

        switch($aFile['Status']) {
            case STATUS_PENDING:
            case STATUS_PROCESSING:
                return array(false, _t('_sys_media_processing'));
            case STATUS_DISAPPROVED:
                if (!isAdmin())
                    return array(false, _t('_sys_media_disapproved'));
            case STATUS_APPROVED:
                $sExt = BxVideoCommentsMedia::getStoredExt($iFileId);
                if (!$sExt)
                    return array(false, _t('_sys_media_not_found'));

                $sToken = BxVideoCommentsMedia::getToken($iFileId);
                if (!$sToken)
                    return array(false, _t('_sys_media_not_found'));

                $sUrlBase = BX_DOL_URL_ROOT . 'm/h5av/cmts_stream/' . $iFileId . '?token=' . rawurlencode($sToken) . '&ext=';
                $sSourceWebm = '';
                if ('webm' != $sExt && BxVideoCommentsMedia::findFile($iFileId, 'webm'))
                    $sSourceWebm = '<source type=\'video/webm; codecs="vp8, vorbis"\' src="' . $sUrlBase . 'webm" />';

                $sSourceMain = '<source type="' . BxVideoCommentsMedia::getMime($sExt) . '" src="' . $sUrlBase . rawurlencode($sExt) . '" />';
                $sId = 'bx-media-' . genRndPwd(8, false);
                $sPlayer = '
                    <video controls preload="metadata" autobuffer style="width:100%;height:100%;" id="' . $sId . '">
                        ' . $sSourceWebm . '
                        ' . $sSourceMain . '
                        <b>Can not playback media - your browser doesn\'t support HTML5 audio/video tag.</b>
                    </video>
                    <script>
                        var eFile = $("#' . $sId . '");
                        eFile.on("play", function () {
                            var ePlaying = this;
                            $("video").each(function () {
                                if (this != ePlaying)
                                    this.pause();
                            });
                        });
                    </script>';
                return array($sPlayer, '');
            case STATUS_FAILED:
            default:
                return array(false, _t('_sys_media_not_found'));
        }
    }

    /**
     * Cmts Player
     */
    function serviceResponseCmtsPlayer ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        list($sPlayer, $sMessage) = $this->getCmtsPlayer ($iFileId);

        if ($sPlayer || $sMessage)
            $oAlert->aExtras['data'] = ($sPlayer ? $sPlayer : $this->_oTemplate->addCss(array('default.css', 'common.css', 'general.css'), true) . MsgBox($sMessage));

        return true;
    }

    /**
     * Cmts Convert
     */
    function serviceResponseCmtsConvert ($oAlert)
    {

        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        if (!$oAlert->aExtras['result'])
            return true;

        $sFfmpegPath = $oAlert->aExtras['ffmpeg'];
        $sTempFile = $oAlert->aExtras['tmp_file'];
        $iBitrate = $oAlert->aExtras['bitrate'];
        $sSize = $oAlert->aExtras['size'];
        $sPlayFile = $sTempFile . '.webm';

        $sCommand = $sFfmpegPath . " -y -i " . $sTempFile . " -acodec libvorbis -b:a 128k -ar 44100 -b:v {$iBitrate}k -s {$sSize} " . $sPlayFile;
        popen($sCommand, "r");

        return true;
    }

    /**
     * Cmts Delete
     */
    function serviceResponseCmtsDelete ($oAlert)
    {
        if (!($iFileId = (int)$oAlert->iObject))
            return false;

        BxVideoCommentsMedia::deleteCmtsFiles($iFileId);

        return true;
    }
}
