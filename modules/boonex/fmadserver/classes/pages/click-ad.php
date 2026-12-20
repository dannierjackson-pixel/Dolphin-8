<?php
/**
 * Family Market CMS - Client Ad Server
 * Record a click and redirect to the ad destination URL.
 *
 * Usage: modules/?r=fmadserver/clickAd&id=123
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();

$adId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$adId || $adId < 1) {
    http_response_code(404);
    exit('Ad not found.');
}

$stmt = $pdo->prepare(
    "SELECT a.destination_url, a.owner_user_id, a.ad_type
     FROM `bx_fmadserver_ads` AS a
     JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
     WHERE a.id = :id AND a.status = 'active' AND u.status = 'active'
     LIMIT 1"
);
$stmt->execute(array('id' => $adId));
$ad = $stmt->fetch();

if (!$ad) {
    http_response_code(404);
    exit('Ad not found.');
}

$destination = (string)$ad['destination_url'];

if (!fmads_is_http_url($destination)) {
    http_response_code(400);
    exit('Invalid destination.');
}

try {
    $event = $pdo->prepare(
        "INSERT INTO `bx_fmadserver_ad_events` (ad_id, event_type)
         VALUES (:ad_id, 'click')"
    );
    $event->execute(array('ad_id' => $adId));
} catch (Throwable $e) {
    error_log('Ad click tracking failed: ' . $e->getMessage());
}

$pricing  = fmads_pricing($pdo);
$rates    = fmads_ad_rates($pricing, (string)($ad['ad_type'] ?? 'image'));
$cpcCents = (int)$rates['cpc_cents'];

if ($cpcCents > 0) {
    try {
        fmads_charge_wallet(
            $pdo,
            (int)$ad['owner_user_id'],
            $cpcCents,
            ((string)($ad['ad_type'] ?? 'image') === 'video' ? 'Video: ' : '')
                . 'Click on ad #' . $adId
        );
    } catch (Throwable $e) {
        error_log('Click charge failed: ' . $e->getMessage());
    }
}

header('Location: ' . $destination, true, 302);
exit;
