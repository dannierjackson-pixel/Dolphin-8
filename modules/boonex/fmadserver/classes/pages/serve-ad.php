<?php
/**
 * Family Market CMS - Client Ad Server
 * Select and display one active ad for a zone (intended for use inside an iframe).
 *
 * Usage: modules/?r=fmadserver/serveAd&zone=sidebar
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();

$zone = (string)($_GET['zone'] ?? '');

if (!in_array($zone, fmads_zones(), true)) {
    http_response_code(400);
    exit('Invalid zone.');
}

$pricing   = fmads_pricing($pdo);
$freeLimit = max(0, (int)$pricing['free_impressions']);
$cpmCents  = max(0, (int)$pricing['cpm_cents']);
$hasPrices = ($cpmCents > 0 || (int)$pricing['cpc_cents'] > 0);

$stmt = $pdo->prepare(
    "SELECT a.id, a.owner_user_id, a.image_path, a.alt_text,
            (SELECT COUNT(*) FROM `bx_fmadserver_ad_events` AS e
              WHERE e.ad_id = a.id AND e.event_type = 'impression') AS impression_count,
            COALESCE((SELECT SUM(w.amount_cents) FROM `bx_fmadserver_wallet_transactions` AS w
                       WHERE w.user_id = a.owner_user_id), 0) AS balance_cents
     FROM `bx_fmadserver_ads` AS a
     JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
     WHERE a.zone = :zone
       AND a.status = 'active'
       AND u.status = 'active'"
);
$stmt->execute(array('zone' => $zone));
$rows = $stmt->fetchAll();

$eligible = array();
foreach ($rows as $row) {
    if ($hasPrices
        && (int)$row['impression_count'] >= $freeLimit
        && (int)$row['balance_cents'] <= 0
    ) {
        continue;
    }
    $eligible[] = $row;
}

if ($eligible === array()) {
    http_response_code(204);
    exit;
}

$ad = $eligible[random_int(0, count($eligible) - 1)];

try {
    $event = $pdo->prepare(
        "INSERT INTO `bx_fmadserver_ad_events` (ad_id, event_type)
         VALUES (:ad_id, 'impression')"
    );
    $event->execute(array('ad_id' => $ad['id']));
} catch (Throwable $e) {
    error_log('Ad impression tracking failed: ' . $e->getMessage());
}

if ($cpmCents > 0) {
    $billable = (int)$ad['impression_count'] + 1 - $freeLimit;

    if ($billable > 0 && $billable % 1000 === 0) {
        try {
            fmads_charge_wallet(
                $pdo,
                (int)$ad['owner_user_id'],
                $cpmCents,
                '1,000 impressions on ad #' . (int)$ad['id']
            );
        } catch (Throwable $e) {
            error_log('Impression charge failed: ' . $e->getMessage());
        }
    }
}

$imageUrl = fmads_image_url($ad['image_path']);
$clickUrl = fmads_click_url((int)$ad['id']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Advertisement</title>
    <style>
        html, body { margin: 0; padding: 0; background: transparent; }
        a { display: block; }
        img { display: block; max-width: 100%; height: auto; border: 0; }
    </style>
</head>
<body>
    <a href="<?= fmads_h($clickUrl) ?>"
       target="_blank" rel="noopener noreferrer nofollow">
        <img src="<?= fmads_h($imageUrl) ?>"
             alt="<?= fmads_h($ad['alt_text']) ?>"
             loading="lazy">
    </a>
</body>
</html>
