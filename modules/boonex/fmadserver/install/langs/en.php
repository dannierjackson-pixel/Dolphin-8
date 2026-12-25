<?php
/**
 * Copyright (c) BoonEx Pty Limited - http://www.boonex.com/
 * CC-BY License - http://creativecommons.org/licenses/by/3.0/
 * Dolphin version 8 by Dannie Ray Jackson 2026. Pineville KY
 * Coding assistant: Freebuff AI
 *
 * Based on FM Client Ad Server (Family Market CMS).
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$aLangContent = array(
    '_sys_module_fmadserver' => 'FM Ad Server',
    '_bx_fmadserver' => 'FM Ad Server',
    '_bx_fmadserver_admin_menu' => 'FM Ad Server',
    '_bx_fmadserver_dashboard_link' => 'FM Ad Server',
    '_bx_fmadserver_menu' => 'FM Ad Server',
    '_bx_fmadserver_credit' => 'FM Client Ad Server. Copyright 2026 Dannie Jackson. All Rights Reserved.',

    //--- navigation
    '_bx_fmadserver_nav_dashboard' => 'Dashboard',
    '_bx_fmadserver_nav_all_ads' => 'All ads',
    '_bx_fmadserver_nav_my_ads' => 'My ads',
    '_bx_fmadserver_nav_create_ad' => 'Create an ad',
    '_bx_fmadserver_nav_top_up' => 'Add funds',
    '_bx_fmadserver_nav_account' => 'My account',
    '_bx_fmadserver_nav_review_ads' => 'Review ads',
    '_bx_fmadserver_nav_advertisers' => 'Advertisers',
    '_bx_fmadserver_nav_admin_overview' => 'Admin overview',
    '_bx_fmadserver_nav_login' => 'Sign in',
    '_bx_fmadserver_nav_register' => 'Create account',
    '_bx_fmadserver_nav_logout' => 'Sign out',

    //--- admin settings
    '_bx_fmadserver_admin_title' => 'FM Ad Server settings',
    '_bx_fmadserver_admin_header' => 'FM Ad Server settings',
    '_bx_fmadserver_admin_account_section' => 'Ad server admin account',
    '_bx_fmadserver_admin_account_desc' => 'Set the username, email and password for the ad server admin account. After saving, use the FM Ad Server button under Quick Links on your member page to sign in.',
    '_bx_fmadserver_admin_username' => 'Admin username',
    '_bx_fmadserver_admin_email' => 'Admin email',
    '_bx_fmadserver_admin_password' => 'Admin password',
    '_bx_fmadserver_admin_password_desc' => 'Use at least 12 characters. Leave this field blank to keep the current password.',
    '_bx_fmadserver_admin_account_exists' => 'An ad server admin account exists: {0}',
    '_bx_fmadserver_admin_account_missing' => 'No ad server admin account exists yet. Enter a username, email and password to create one.',
    '_bx_fmadserver_admin_save' => 'Save settings',
    '_bx_fmadserver_admin_saved' => 'The FM Ad Server settings were saved.',
    '_bx_fmadserver_admin_err_csrf' => 'Please reload the page and try again.',
    '_bx_fmadserver_admin_err_name' => 'Enter an admin username of 1 to 100 characters.',
    '_bx_fmadserver_admin_err_email' => 'Enter a valid admin email address.',
    '_bx_fmadserver_admin_err_password' => 'Use an admin password with at least 12 characters.',
    '_bx_fmadserver_admin_err_email_exists' => 'That email address is already used by another ad server account.',
    '_bx_fmadserver_admin_err_save' => 'The settings could not be saved. Please try again.',

    //--- Stripe settings
    '_bx_fmadserver_stripe_section' => 'Stripe payment settings',
    '_bx_fmadserver_stripe_desc' => 'Enter your Stripe keys for wallet top-ups. Leave a field blank to keep the saved value.',
    '_bx_fmadserver_stripe_secret' => 'Stripe secret key',
    '_bx_fmadserver_stripe_publishable' => 'Stripe publishable key',
    '_bx_fmadserver_stripe_webhook' => 'Stripe webhook signing secret',
    '_bx_fmadserver_stripe_webhook_url' => 'Webhook URL',
    '_bx_fmadserver_stripe_webhook_url_desc' => 'Add this URL in the Stripe Dashboard for the checkout.session.completed and payment_intent.succeeded events.',
    '_bx_fmadserver_stripe_configured' => 'Saved',
    '_bx_fmadserver_stripe_not_configured' => 'Not set',
    '_bx_fmadserver_stripe_secret_desc' => 'Starts with sk_ for live keys or sk_test_ for test keys.',
    '_bx_fmadserver_stripe_publishable_desc' => 'Starts with pk_ for live keys or pk_test_ for test keys.',
    '_bx_fmadserver_stripe_webhook_desc' => 'Starts with whsec_. This is the signing secret for the webhook endpoint above.',

    //--- Articles zone in blog posts
    '_bx_fmadserver_articles_section' => 'Articles zone in blog posts',
    '_bx_fmadserver_articles_desc' => 'Turn on the Articles iframe to show in-blog ads. The iframe is added at the bottom of each blog post.',
    '_bx_fmadserver_articles_enable' => 'Enable the Articles iframe in blog posts',
    '_bx_fmadserver_articles_note' => 'You can turn this off at any time. Blog posts stop showing the Articles iframe when it is off.',

    //--- Geo targeting (GeoIP)
    '_bx_fmadserver_geo_section' => 'Geo targeting (GeoIP)',
    '_bx_fmadserver_geo_desc' => 'Choose where visitor locations come from for geo-targeted ads. Advertisers can target countries and US states or Canadian provinces on each ad.',
    '_bx_fmadserver_geo_source' => 'Location source',
    '_bx_fmadserver_geo_source_traffic' => 'Use the Traffic Stats location source (recommended)',
    '_bx_fmadserver_geo_source_local' => 'Local GeoIP database file (.mmdb)',
    '_bx_fmadserver_geo_file' => 'GeoIP database file path',
    '_bx_fmadserver_geo_file_desc' => 'Use a full server path, or a path relative to the site folder, for example cache/geodb/GeoLite2-City.mmdb. In local mode, if the file is missing or invalid, locations show as Unknown and geo-targeted ads are not served. No visitor IP is sent to another server. Cloudflare and server GeoIP headers are still used first when present.',
    '_bx_fmadserver_geo_err_file' => 'The local GeoIP database file could not be used: {0}',

    //--- ad zone help
    '_bx_fmadserver_iframe_section' => 'Ad zone iframe',
    '_bx_fmadserver_iframe_desc' => 'Use this iframe to show ads in a zone. Change the zone value to main, mobile, articles or sidebar.',
    '_bx_fmadserver_iframe_script_desc' => 'Optional responsive switch script for the main and mobile zones:'
);
