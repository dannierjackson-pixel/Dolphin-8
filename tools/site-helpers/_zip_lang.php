<?php
// One-time helper: add or change the ZIP search text, then rebuild the language file.
// Run from the site root, then delete this file.

require_once('inc/header.inc.php');
require_once(BX_DIRECTORY_PATH_INC . 'languages.inc.php');

$sHelp = '<p>The zip code is found with <b>OpenStreetMap</b>, the free map service. It needs no key and no account. '
    . 'The distance search then uses the profile points that the <b>World Map</b> module keeps, so that module must stay installed.</p>'
    . '<hr />'
    . '<p>To enable search by ZIP code in profiles\' search forms go to: <br />'
    . '<b>Dolphin admin panel -&gt; Builders -&gt; Profile Fields -&gt; Search Profiles</b>.<br />'
    . 'You need to drag "Country" and "Location" fields, at least.</p>';

var_dump(addStringToLanguage('_bx_zip_err_no_wmap', 'The World Map module must be installed for the ZIP code search.', 1, 1));
var_dump(updateStringInLanguage('_bx_zip_help_text', $sHelp, 1));

compileLanguage(1);

echo "zip text done\n";
