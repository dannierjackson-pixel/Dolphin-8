<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 */

$sLangCategory = 'ZIP Code Search';

$aLangContent = array(
    '_sys_module_zipcodesearch' => 'ZIP Search',
    '_bx_zip_administration' => 'ZIP Search',
    '_bx_zip_admin_menu' => 'ZIP Search',
    '_bx_zip' => 'ZIP Code Search',
    '_bx_zip_help' => 'Help',
    '_bx_zip_help_text' => '
<p>
The zip code is found with <b>OpenStreetMap</b>, the free map service. It needs no key and no account.
The distance search then uses the profile points that the <b>World Map</b> module keeps, so that module must stay installed.
</p>
<hr />
<p>
To enable search by ZIP code in profiles\' search forms go to: <br />
<b>Dolphin admin panel -> Builders -> Profile Fields -> Search Profiles</b>.<br />
You need to drag "Country" and "Location" fields, at least. Please remove any other location related blocks like "zip code" and/or "city".
</p>
',
    '_bx_zip_err_no_wmap' => 'The World Map module must be installed for the ZIP code search.',
);
