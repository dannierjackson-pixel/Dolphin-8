<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

bx_import('BxDolEditor');

/**
 * TinyMCE editor representation.
 * @see BxDolEditor
 */
class BxBaseEditorTinyMCE extends BxDolEditor
{
    /**
     * Common initialization params
     */
    protected static $CONF_COMMON = <<<'BXCONF'
                    (function () {
                        if (!window.bxTinymceReinit) {
                            window.bxTinymceReinit = function (sId) {
                                if (!window.tinymce)
                                    return;
                                var el = document.getElementById(sId);
                                var oOld = tinymce.get(sId);
                                if (oOld)
                                    oOld.remove();
                                if (!el)
                                    return;
                                var oConf = el.bxTinymceConf || window.bxTinymceLastConf;
                                if (!oConf)
                                    return;
                                var oNew = {};
                                for (var sKey in oConf) {
                                    if (Object.prototype.hasOwnProperty.call(oConf, sKey))
                                        oNew[sKey] = oConf[sKey];
                                }
                                oNew.selector = '#' + sId;
                                tinymce.init(oNew);
                            };
                        }
                        var oConf = {
                            selector: '{bx_var_selector}',
                            {bx_var_custom_init}
                            {bx_var_custom_conf}
                            license_key: 'gpl',
                            promotion: false,
                            branding: false,
                            base_url: '{bx_url_tinymce_base}',
                            suffix: '.min',
                            cache_suffix: '?v=8.12.0',
                            document_base_url: '{bx_url_root}',
                            skin: 'oxide',
                            {bx_var_lang_conf}
                            content_css: '{bx_var_css_path}',
                            entity_encoding: 'raw',
                            browser_spellcheck: true,
                            content_style: 'img{max-width:100%;height:auto}',
                            sandbox_iframes_exclusions: ['youtube.com', 'youtu.be', 'vimeo.com', 'player.vimeo.com'],
                            file_picker_callback: function (cb, value, meta) {
                                var oEditor = window.tinymce ? (tinymce.activeEditor || this) : this;

                                //--- A picture is uploaded from the computer, not only linked.
                                if (meta.filetype != 'image') {
                                    var sUrl = window.prompt('Enter the web address (URL) of the file:', value || '');
                                    if (sUrl)
                                        cb(sUrl, {});
                                    return;
                                }

                                var sStamp = new Date().getTime();
                                var sInputId = 'bx-photo-file-' + sStamp;
                                var sMsgId = 'bx-photo-msg-' + sStamp;

                                oEditor.windowManager.open({
                                    title: 'Upload a picture',
                                    body: {
                                        type: 'panel',
                                        items: [{
                                            type: 'htmlpanel',
                                            html: '<input type="file" id="' + sInputId + '" accept="image/*" style="margin-bottom:8px" />'
                                                + '<div id="' + sMsgId + '" style="color:#c00"></div>'
                                        }]
                                    },
                                    buttons: [
                                        {type: 'cancel', text: 'Cancel'},
                                        {type: 'submit', text: 'Upload', buttonType: 'primary'}
                                    ],
                                    onSubmit: function (api) {
                                        var elInput = document.getElementById(sInputId);
                                        var elMsg = document.getElementById(sMsgId);
                                        if (!elInput || !elInput.files || !elInput.files.length) {
                                            if (elMsg)
                                                elMsg.innerHTML = 'Choose a picture first.';
                                            return;
                                        }

                                        var oFile = elInput.files[0];
                                        var oData = new FormData();
                                        oData.append('file', oFile);

                                        var oXhr = new XMLHttpRequest();
                                        var sOwner = window.bxPostPhotoOwner ? ('?owner=' + encodeURIComponent(window.bxPostPhotoOwner)) : '';
                                        oXhr.open('POST', '{bx_url_root}post_photo_upload.php' + sOwner, true);
                                        oXhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                                        if (elMsg)
                                            elMsg.innerHTML = 'Uploading...';

                                        oXhr.onload = function () {
                                            var aAnswer = null;
                                            try { aAnswer = JSON.parse(oXhr.responseText); } catch (e) { aAnswer = null; }

                                            if (aAnswer && aAnswer.location) {
                                                try { api.close(); } catch (e) {}
                                                var sName = aAnswer.title || oFile.name;
                                                cb(aAnswer.location, {alt: sName, title: sName});
                                            } else if (elMsg) {
                                                elMsg.innerHTML = (aAnswer && aAnswer.error) ? aAnswer.error : 'The picture was not saved.';
                                            }
                                        };
                                        oXhr.onerror = function () {
                                            if (elMsg)
                                                elMsg.innerHTML = 'The picture was not saved.';
                                        };

                                        oXhr.send(oData);
                                    }
                                });
                            }
                        };
                        window.bxTinymceLastConf = oConf;
                        if (window.jQuery)
                            jQuery('{bx_var_selector}').each(function () { this.bxTinymceConf = oConf; });
                        tinymce.init(oConf);
                    })();
BXCONF;

    /**
     * Standard view initialization params
     */
    protected static $WIDTH_STANDARD = '100%';
    protected static $MODULES_STANDARD = array (
                            "advlist: '{bx_url_tinymce}plugins/advlist/plugin.min.js'",
                            "autolink: '{bx_url_tinymce}plugins/autolink/plugin.min.js'",
                            "autosave: '{bx_url_tinymce}plugins/autosave/plugin.min.js'",
                            "code: '{bx_url_tinymce}plugins/code/plugin.min.js'",
                            "image: '{bx_url_tinymce}plugins/image/plugin.min.js'",
                            "link: '{bx_url_tinymce}plugins/link/plugin.min.js'",
                            "lists: '{bx_url_tinymce}plugins/lists/plugin.min.js'",
                            "media: '{bx_url_tinymce}plugins/media/plugin.min.js'",
                            "fullscreen: '{bx_url_tinymce}plugins/fullscreen/plugin.min.js'",
    );
    protected static $CONF_STANDARD = "
                        external_plugins: {
                            {modules}
                        },
                        width: '100%',
                        height: '270',
                        toolbar: 'undo redo | styles fontfamily fontsize | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image',
                        statusbar: true,
    ";

    /**
     * Minimal view initialization params
     */
    protected static $WIDTH_MINI = '100%';
    protected static $MODULES_MINI = array (
                            "autolink: '{bx_url_tinymce}plugins/autolink/plugin.min.js'",
                            "image: '{bx_url_tinymce}plugins/image/plugin.min.js'",
                            "link: '{bx_url_tinymce}plugins/link/plugin.min.js'",
                            "lists: '{bx_url_tinymce}plugins/lists/plugin.min.js'",
    );
    protected static $CONF_MINI = "
                        menubar: false,
                        external_plugins: {
                            {modules}
                        },
                        width: '100%',
                        height: '150',
                        toolbar: 'bold italic underline removeformat | bullist numlist | alignleft aligncenter alignright | blockquote | link unlink image',
                        statusbar: false,
    ";

    /**
     * Full view initialization params
     */
    protected static $WIDTH_FULL = '100%';
    protected static $MODULES_FULL = array (
                            "advlist: '{bx_url_tinymce}plugins/advlist/plugin.min.js'",
                            "anchor: '{bx_url_tinymce}plugins/anchor/plugin.min.js'",
                            "autolink: '{bx_url_tinymce}plugins/autolink/plugin.min.js'",
                            "autoresize: '{bx_url_tinymce}plugins/autoresize/plugin.min.js'",
                            "autosave: '{bx_url_tinymce}plugins/autosave/plugin.min.js'",
                            "charmap: '{bx_url_tinymce}plugins/charmap/plugin.min.js'",
                            "code: '{bx_url_tinymce}plugins/code/plugin.min.js'",
                            "emoticons: '{bx_url_tinymce}plugins/emoticons/plugin.min.js'",
                            "image: '{bx_url_tinymce}plugins/image/plugin.min.js'",
                            "link: '{bx_url_tinymce}plugins/link/plugin.min.js'",
                            "lists: '{bx_url_tinymce}plugins/lists/plugin.min.js'",
                            "media: '{bx_url_tinymce}plugins/media/plugin.min.js'",
                            "nonbreaking: '{bx_url_tinymce}plugins/nonbreaking/plugin.min.js'",
                            "pagebreak: '{bx_url_tinymce}plugins/pagebreak/plugin.min.js'",
                            "preview: '{bx_url_tinymce}plugins/preview/plugin.min.js'",
                            "save: '{bx_url_tinymce}plugins/save/plugin.min.js'",
                            "searchreplace: '{bx_url_tinymce}plugins/searchreplace/plugin.min.js'",
                            "table: '{bx_url_tinymce}plugins/table/plugin.min.js'",
                            "visualblocks: '{bx_url_tinymce}plugins/visualblocks/plugin.min.js'",
                            "fullscreen: '{bx_url_tinymce}plugins/fullscreen/plugin.min.js'",
    );
    protected static $CONF_FULL = "
                        external_plugins: {
                            {modules}
                        },
                        width: '100%',
                        height: '320',
                        toolbar: [
                            'undo redo | styles fontfamily fontsize | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image',
                            'forecolor backcolor | preview media | emoticons'
                        ],
                        statusbar: true,
    ";

    protected $_sConfCustom = '';

    /**
     * Available editor languages
     */
    protected static $CONF_LANGS = array(
        'ar' => 1, 'ar-SA' => 1, 'az' => 1, 'be' => 1, 'bg-BG' => 1, 'bn-BD' => 1, 'bs' => 1, 'ca' => 1,
        'cs' => 1, 'cy' => 1, 'da' => 1, 'de' => 1, 'el' => 1, 'eo' => 1, 'es' => 1, 'es-MX' => 1,
        'et' => 1, 'eu' => 1, 'fa' => 1, 'fi' => 1, 'fr-FR' => 1, 'gl' => 1, 'he-IL' => 1, 'hr' => 1,
        'hu-HU' => 1, 'hy' => 1, 'id' => 1, 'is-IS' => 1, 'it' => 1, 'ja' => 1, 'ka-GE' => 1, 'kab' => 1,
        'kk' => 1, 'ko-KR' => 1, 'lt' => 1, 'lv' => 1, 'nb-NO' => 1, 'ne' => 1, 'nl' => 1, 'nl-BE' => 1,
        'oc' => 1, 'pl' => 1, 'pt-BR' => 1, 'pt-PT' => 1, 'ro' => 1, 'ru' => 1, 'sk' => 1, 'sl-SI' => 1,
        'sr' => 1, 'sv-SE' => 1, 'ta' => 1, 'tg' => 1, 'th-TH' => 1, 'tr' => 1, 'ug' => 1, 'uk' => 1,
        'vi' => 1, 'zh-CN' => 1, 'zh-HK' => 1, 'zh-MO' => 1, 'zh-TW' => 1,
    );

    protected $_oTemplate;
    protected $_bJsCssAdded = false;

    public function __construct ($aObject, $oTemplate)
    {
        parent::__construct ($aObject);

        if ($oTemplate)
            $this->_oTemplate = $oTemplate;
        else
            $this->_oTemplate = $GLOBALS['oSysTemplate'];
    }

    /**
     * Get minimal width which is neede for editor for the provided view mode
     */
    public function getWidth ($iViewMode)
    {
        switch ($iViewMode) {
            case BX_EDITOR_MINI:
                return self::$WIDTH_MINI;
            case BX_EDITOR_FULL:
                return self::$WIDTH_FULL;
            break;
            case BX_EDITOR_STANDARD:
            default:
                return self::$WIDTH_STANDARD;
        }
    }

    /**
     * Set custom TinyMCE configuration option
     */
    public function setCustomConf ($s)
    {
        $this->_sConfCustom = $s;
    }

    /**
     * Attach editor to HTML element, in most cases - textarea.
     * @param $sSelector - jQuery selector to attach editor to.
     * @param $iViewMode - editor view mode: BX_EDITOR_STANDARD, BX_EDITOR_MINI, BX_EDITOR_FULL
     * @param $bDynamicMode - is AJAX mode or not, the HTML with editor area is loaded dynamically.
     */
    public function attachEditor ($sSelector, $iViewMode = BX_EDITOR_STANDARD, $bDynamicMode = false)
    {
        // set visual mode
        switch ($iViewMode) {
            case BX_EDITOR_MINI:
                $sToolsItems = self::$CONF_MINI;
                $aModules = self::$MODULES_MINI;
                break;
            case BX_EDITOR_FULL:
                $sToolsItems = self::$CONF_FULL;
                $aModules = self::$MODULES_FULL;
            break;
            case BX_EDITOR_STANDARD:
            default:
                $sToolsItems = self::$CONF_STANDARD;
                $aModules = self::$MODULES_STANDARD;
        }

        // detect language
        $aLang = bx_lang_info();
        $sLang = 'en';
        $aFallback = array(
            'ar' => 'ar', 'bg' => 'bg-BG', 'bn' => 'bn-BD', 'fr' => 'fr-FR', 'he' => 'he-IL',
            'hu' => 'hu-HU', 'is' => 'is-IS', 'ko' => 'ko-KR', 'nb' => 'nb-NO', 'pt' => 'pt-PT',
            'sl' => 'sl-SI', 'sv' => 'sv-SE', 'th' => 'th-TH', 'zh' => 'zh-CN',
        );
        $aCandidates = array($aLang['LanguageLocale'], $aLang['Name']);
        foreach ($aCandidates as $sCandidate) {
            if (!$sCandidate)
                continue;
            $sCandidate = str_replace('_', '-', $sCandidate);
            if (isset(self::$CONF_LANGS[$sCandidate])) {
                $sLang = $sCandidate;
                break;
            }
            $aParts = explode('-', $sCandidate);
            if (isset(self::$CONF_LANGS[$aParts[0]])) {
                $sLang = $aParts[0];
                break;
            }
            if (isset($aFallback[$aParts[0]]) && isset(self::$CONF_LANGS[$aFallback[$aParts[0]]])) {
                $sLang = $aFallback[$aParts[0]];
                break;
            }
        }

        $sLangConf = "language: '" . bx_js_string($sLang, BX_ESCAPE_STR_APOS) . "',";
        if ('en' != $sLang) {
            $sLangUrl = BX_DOL_URL_PLUGINS . 'tinymce/langs/' . $sLang . '.js?v=8.12.0';
            $sLangConf .= "\n                            language_url: '" . bx_js_string($sLangUrl, BX_ESCAPE_STR_APOS) . "',";
        }

        $aMarkers = array(
            'bx_var_custom_init' => &$sToolsItems,
            'bx_var_custom_conf' => $this->_sConfCustom,
            'bx_var_plugins_path' => bx_js_string(BX_DOL_URL_PLUGINS, BX_ESCAPE_STR_APOS),
            'bx_var_css_path' => bx_js_string($this->_oTemplate->getCssUrl('editor.css'), BX_ESCAPE_STR_APOS),
            'bx_var_lang_conf' => $sLangConf,
            'bx_var_selector' => bx_js_string($sSelector, BX_ESCAPE_STR_APOS),
            'bx_url_root' => bx_js_string(BX_DOL_URL_ROOT, BX_ESCAPE_STR_APOS),
            'bx_url_tinymce' => bx_js_string(BX_DOL_URL_PLUGINS . 'tinymce/', BX_ESCAPE_STR_APOS),
            'bx_url_tinymce_base' => bx_js_string(rtrim(BX_DOL_URL_PLUGINS . 'tinymce/', '/'), BX_ESCAPE_STR_APOS),
        );

        $o = new BxDolAlerts('system', 'attach_editor', 0, 0, array('markers' => &$aMarkers, 'modules' => &$aModules, 'view_mode' => $iViewMode, 'dynamic_mode' => $bDynamicMode, 'selector' => $sSelector, 'editor' => $this));
        $o->alert();

        $sToolsItems = str_replace('{modules}', join(",\n", $aModules), $sToolsItems);

        // initialize editor
        $sInitEditor = $this->_replaceMarkers(self::$CONF_COMMON, $aMarkers);

        if ($bDynamicMode) {

            $sScript = "<script>
                (function () {
                    var bxRun = function () {
                        window.tinyMCE = window.tinyMCE || window.tinymce;
                        $sInitEditor
                    };
                    if ('undefined' == typeof(tinymce)) {
                        $.getScript('" . bx_js_string(BX_DOL_URL_PLUGINS . 'tinymce/tinymce.min.js?v=8.12.0', BX_ESCAPE_STR_APOS) . "', function(data, textStatus, jqxhr) {
                            bxRun();
                        });
                    } else {
                        setTimeout(bxRun, 10);
                    }
                })();
            </script>";

        } else {

            $sScript = "
            <script>
                $(document).ready(function () {
                    window.tinyMCE = window.tinyMCE || window.tinymce;
                    $sInitEditor
                });
            </script>";

        }

        return $this->_addJsCss($bDynamicMode) . $sScript;
    }

    /**
     * Add css/js files which are needed for editor display and functionality.
     */
    protected function _addJsCss($bDynamicMode = false, $sInitEditor = '')
    {
        if ($bDynamicMode)
            return '';
        if ($this->_bJsCssAdded)
            return '';

        $aJs = array('tinymce/tinymce.min.js');
        $this->_oTemplate->addJs($aJs);

        if (isset($GLOBALS['oAdmTemplate']))
            $GLOBALS['oAdmTemplate']->addJs($aJs);

        $this->_bJsCssAdded = true;
        return '';
    }

}
