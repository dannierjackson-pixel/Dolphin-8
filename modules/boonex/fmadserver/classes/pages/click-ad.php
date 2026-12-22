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

$today = date('Y-m-d');
$stmt = $pdo->prepare(
    "SELECT a.destination_url, a.owner_user_id, a.ad_type, u.email AS owner_email,
            u.profile_id AS owner_profile_id,
            a.daily_budget_cents, a.total_budget_cents,
            COALESCE((SELECT SUM(s.spend_cents) FROM `bx_fmadserver_ad_daily_stats` AS s
                       WHERE s.ad_id = a.id), 0) AS total_spent_cents,
            COALESCE((SELECT s.spend_cents FROM `bx_fmadserver_ad_daily_stats` AS s
                       WHERE s.ad_id = a.id AND s.stat_date = :today LIMIT 1), 0) AS today_spent_cents
     FROM `bx_fmadserver_ads` AS a
     JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
     WHERE a.id = :id AND a.status = 'active' AND u.status = 'active'
       AND (a.expires_at IS NULL OR a.expires_at >= :today2)
     LIMIT 1"
);
$stmt->execute(array('id' => $adId, 'today' => $today, 'today2' => $today));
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

// Click protection: count one click per visitor and ad in the time window.
fmads_session_start();
$clickKey = (string)(int)$adId;
$lastClick = isset($_SESSION['fmads_ad_clicks'][$clickKey]) ? (int)$_SESSION['fmads_ad_clicks'][$clickKey] : 0;
$window = defined('ADS_CLICK_DEDUPE_SECONDS') ? ADS_CLICK_DEDUPE_SECONDS : 86400;

if ($lastClick <= 0 || (time() - $lastClick) >= $window) {
    $_SESSION['fmads_ad_clicks'][$clickKey] = time();

    try {
        fmads_record_ad_event($pdo, (int)$adId, 'click');
    } catch (Throwable $e) {
        error_log('Ad click tracking failed: ' . $e->getMessage());
    }

    $pricing  = fmads_pricing($pdo);
    $isBrandPro = fmads_is_brand_pro_user($pdo, array(
        'id' => (int)$ad['owner_user_id'],
        'email' => (string)($ad['owner_email'] ?? ''),
        'profile_id' => (int)($ad['owner_profile_id'] ?? 0),
    ));
    $rates    = fmads_ad_rates($pricing, (string)($ad['ad_type'] ?? 'image'), $isBrandPro);
    $cpcCents = (int)$rates['cpc_cents'];

    $dailyBudget = max(0, (int)($ad['daily_budget_cents'] ?? 0));
    $totalBudget = max(0, (int)($ad['total_budget_cents'] ?? 0));
    $budgetReached = ($dailyBudget > 0 && (int)$ad['today_spent_cents'] >= $dailyBudget)
        || ($totalBudget > 0 && (int)$ad['total_spent_cents'] >= $totalBudget);

    if ($cpcCents > 0 && !$budgetReached) {
        try {
            fmads_charge_ad_wallet(
                $pdo,
                (int)$ad['owner_user_id'],
                (int)$adId,
                $cpcCents,
                ((string)($ad['ad_type'] ?? 'image') === 'video' ? 'Video: ' : '')
                    . 'Click on ad #' . $adId
            );
        } catch (Throwable $e) {
            error_log('Click charge failed: ' . $e->getMessage());
        }
    }
}

header('Location: ' . $destination, true, 302);
exit;
