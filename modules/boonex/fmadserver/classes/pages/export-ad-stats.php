<?php
/**
 * Family Market CMS - Client Ad Server
 * Download the daily impression and click counts of one ad as a CSV file.
 * The ad owner or an admin can do this.
 *
 * Usage: modules/?r=fmadserver/exportAdStats&id=123
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user    = fmads_require_login($pdo);
$isAdmin = ($user['role'] ?? '') === 'admin';

$adId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$adId || $adId < 1) {
    http_response_code(404);
    exit('Ad not found.');
}

$stmt = $pdo->prepare(
    'SELECT id, owner_user_id FROM `bx_fmadserver_ads` WHERE id = :id LIMIT 1'
);
$stmt->execute(array('id' => $adId));
$ad = $stmt->fetch();

if (!$ad || (!$isAdmin && (int)$ad['owner_user_id'] !== (int)$user['id'])) {
    http_response_code(404);
    exit('Ad not found.');
}

$dailyStmt = $pdo->prepare(
    'SELECT stat_date, impressions, clicks
     FROM `bx_fmadserver_ad_daily_stats`
     WHERE ad_id = :id
     ORDER BY stat_date ASC'
);
$dailyStmt->execute(array('id' => $adId));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="ad-' . (int)$adId . '-daily-stats.csv"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');
fputcsv($out, array('date', 'impressions', 'clicks'));
foreach ($dailyStmt->fetchAll() as $row) {
    fputcsv($out, array(
        (string)$row['stat_date'],
        (int)$row['impressions'],
        (int)$row['clicks'],
    ));
}
fclose($out);
exit;
