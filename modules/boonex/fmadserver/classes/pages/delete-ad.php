<?php
/**
 * Family Market CMS - Client Ad Server
 * Delete one ad: the ad row, its impression / click history and the image file.
 * The ad owner or an admin can do this.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user    = fmads_require_login($pdo);
$isAdmin = ($user['role'] ?? '') === 'admin';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Use the delete button on the ad page.');
}

if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Invalid request token.');
}

$adId = filter_input(INPUT_POST, 'ad_id', FILTER_VALIDATE_INT);

if (!$adId || $adId < 1) {
    http_response_code(400);
    exit('Invalid request.');
}

$stmt = $pdo->prepare(
    'SELECT id, owner_user_id, image_path, video_path FROM `bx_fmadserver_ads` WHERE id = :id LIMIT 1'
);
$stmt->execute(array('id' => $adId));
$ad = $stmt->fetch();

if (!$ad) {
    http_response_code(404);
    exit('Ad not found.');
}

if (!$isAdmin && (int)$ad['owner_user_id'] !== (int)$user['id']) {
    http_response_code(403);
    exit('You can only delete your own ads.');
}

try {
    $pdo->beginTransaction();

    $alerts = $pdo->prepare('DELETE FROM `bx_fmadserver_ad_alerts` WHERE ad_id = :id');
    $alerts->execute(array('id' => $adId));

    $events = $pdo->prepare('DELETE FROM `bx_fmadserver_ad_events` WHERE ad_id = :id');
    $events->execute(array('id' => $adId));

    $daily = $pdo->prepare('DELETE FROM `bx_fmadserver_ad_daily_stats` WHERE ad_id = :id');
    $daily->execute(array('id' => $adId));

    $delete = $pdo->prepare('DELETE FROM `bx_fmadserver_ads` WHERE id = :id');
    $delete->execute(array('id' => $adId));

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction())
        $pdo->rollBack();
    error_log('Ad delete failed: ' . $e->getMessage());
    http_response_code(500);
    exit('The ad could not be deleted.');
}

fmads_delete_image((string)$ad['image_path']);
fmads_delete_image((string)$ad['video_path']);

header('Location: ' . fmads_url('ads', array('deleted' => 1)));
exit;
