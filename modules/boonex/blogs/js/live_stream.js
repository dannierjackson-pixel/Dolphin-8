/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

/**
 * Start the HLS players of the blog post.
 * Safari and iOS play HLS directly. Other browsers use hls.js.
 */
(function () {
    function bxBlogStartStreams() {
        var aVideos = document.querySelectorAll('video[data-hls-url]');

        for (var i = 0; i < aVideos.length; i++) {
            (function (oVideo) {
                if (oVideo.getAttribute('data-hls-started') === '1')
                    return;
                oVideo.setAttribute('data-hls-started', '1');

                var sUrl = oVideo.getAttribute('data-hls-url');
                if (!sUrl)
                    return;

                if (window.Hls && window.Hls.isSupported()) {
                    var oHls = new window.Hls({lowLatencyMode: true});
                    oHls.loadSource(sUrl);
                    oHls.attachMedia(oVideo);
                } else if (oVideo.canPlayType('application/vnd.apple.mpegurl')) {
                    oVideo.src = sUrl;
                }
            })(aVideos[i]);
        }
    }

    if (document.readyState === 'loading')
        document.addEventListener('DOMContentLoaded', bxBlogStartStreams);
    else
        bxBlogStartStreams();
})();
