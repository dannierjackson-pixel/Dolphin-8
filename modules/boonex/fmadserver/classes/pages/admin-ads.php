<?php
/**
 * Family Market CMS - Client Ad Server
 * Admin: approve or reject pending ads.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$admin = fmads_require_admin($pdo);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fmads_verify_csrf($_POST['csrf'] ?? null))
        fmads_abort(403, 'Invalid request', 'Invalid request token.', $admin);

    $adId = filter_input(INPUT_POST, 'ad_id', FILTER_VALIDATE_INT);
    $action = (string)($_POST['action'] ?? '');

    if (!$adId || !in_array($action, array('approve', 'reject'), true))
        fmads_abort(400, 'Invalid request', 'Invalid request.', $admin);

    $newStatus = $action === 'approve' ? 'active' : 'rejected';

    $stmt = $pdo->prepare(
        "UPDATE `bx_fmadserver_ads`
         SET status = :status, pause_reason = ''
         WHERE id = :id AND status = 'pending'"
    );
    $stmt->execute(array('status' => $newStatus, 'id' => $adId));

    if ($stmt->rowCount() === 1) {
        $message = 'Ad updated.';

        try {
            $ownerStmt = $pdo->prepare(
                "SELECT a.name, u.email, u.display_name, u.status AS owner_status
                 FROM `bx_fmadserver_ads` AS a
                 JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
                 WHERE a.id = :id
                 LIMIT 1"
            );
            $ownerStmt->execute(array('id' => $adId));
            $ownerRow = $ownerStmt->fetch();

            if ($ownerRow
                && (string)$ownerRow['owner_status'] === 'active'
                && trim((string)$ownerRow['email']) !== ''
            ) {
                bx_import('BxDolEmailTemplates');
                $oTemplates = new BxDolEmailTemplates();
                $aKeys = array(
                    'DisplayName' => (string)$ownerRow['display_name'],
                    'AdName' => (string)$ownerRow['name'],
                    'AdLink' => fmads_url('ad', array('id' => $adId)),
                    'EditLink' => fmads_url('editAd', array('id' => $adId)),
                    'DashboardLink' => fmads_url('dashboard'),
                );
                $aKeys = array_map('fmads_h', $aKeys);
                fmads_send_ad_alert_email(
                    $oTemplates,
                    $action === 'approve' ? 'fmads_ad_approved' : 'fmads_ad_rejected',
                    trim((string)$ownerRow['email']),
                    $aKeys
                );
            }
        } catch (Throwable $e) {
            error_log('Ad review email failed: ' . $e->getMessage());
        }
    } else {
        $message = 'That ad was not pending or could not be found.';
    }
}

$stmt = $pdo->query(
    "SELECT a.id, a.name, a.zone, a.ad_type, a.destination_url, a.image_path,
            a.video_path, a.duration_seconds, a.alt_text, a.created_at, a.expires_at,
            u.email, u.display_name
     FROM `bx_fmadserver_ads` AS a
     JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
     WHERE a.status = 'pending'
     ORDER BY a.created_at ASC"
);
$ads = $stmt->fetchAll();

$pageTitle  = 'Pending ads';
$activePage = 'admin-ads.php';
$pageUser   = $admin;
fmads_page_start();
?>
    <h1>Pending ads</h1>

    <?php if ($message !== ''): ?>
        <p class="ok"><?= fmads_h($message) ?></p>
    <?php endif; ?>

    <?php if (!$ads): ?>
        <p>No ads are waiting for review.</p>
    <?php else: ?>
        <?php foreach ($ads as $ad): ?>
            <article>
                <h2><?= fmads_h($ad['name']) ?></h2>
                <p>
                    Advertiser:
                    <?= fmads_h($ad['display_name'] ?: $ad['email']) ?>
                    (<?= fmads_h($ad['email']) ?>)
                </p>
                <p>Type: <?= ($ad['ad_type'] ?? 'image') === 'video'
                    ? 'Video, ' . (int)$ad['duration_seconds'] . ' seconds'
                    : 'Image' ?></p>
                <p>Zone: <?= fmads_h($ad['zone']) ?></p>
                <p>Submitted: <?= fmads_h($ad['created_at']) ?></p>
                <?php if (!empty($ad['expires_at'])): ?>
                    <p>End date: <?= fmads_h($ad['expires_at']) ?></p>
                <?php endif; ?>
                <p>
                    <a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">
                        <?php if (($ad['ad_type'] ?? 'image') === 'video'): ?>
                            <video controls muted playsinline preload="metadata"
                                   src="<?= fmads_h(fmads_upload_url_for($ad['video_path'])) ?>"></video>
                        <?php else: ?>
                            <img src="<?= fmads_h(fmads_image_url($ad['image_path'])) ?>"
                                 alt="<?= fmads_h($ad['alt_text']) ?>">
                        <?php endif; ?>
                    </a>
                </p>
                <p><a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">See this ad full size</a></p>
                <p>
                    Destination:
                    <a href="<?= fmads_h($ad['destination_url']) ?>"
                       target="_blank" rel="noopener noreferrer">
                        <?= fmads_h($ad['destination_url']) ?>
                    </a>
                </p>

                <?php foreach (array('approve', 'reject') as $action): ?>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
                        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                        <button type="submit" name="action" value="<?= fmads_h($action) ?>">
                            <?= $action === 'approve' ? 'Approve' : 'Reject' ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
