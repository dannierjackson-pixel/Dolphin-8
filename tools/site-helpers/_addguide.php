<?php
require_once('inc/header.inc.php');

addStringToLanguage('_adm_txt_theme_guide', 'How to make a theme');
addStringToLanguage('_adm_txt_theme_guide_rules', 'A theme zip must hold the theme folder as its first entry. The folder must have scripts/BxTemplName.php and a preview picture in the images folder.');
addStringToLanguage('_adm_txt_theme_guide_open', 'Read the theme guide');
addStringToLanguage('_adm_err_theme_guide_missing', 'The file templates/How to make a theme.txt is missing.');
compileLanguage(1);

echo "keys added\n";
