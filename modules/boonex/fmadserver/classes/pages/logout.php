<?php
/**
 * Family Market CMS - Client Ad Server
 * Sign out of the ad server session only.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !fmads_verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid request.');
}

unset($_SESSION['fmads_user_id'], $_SESSION['fmads_csrf']);

header('Location: ' . fmads_url('login'));
exit;
