<?php
/**
 * Family Market CMS - Client Ad Server
 * One ad in detail: large image preview, destination, stats and actions.
 * The owner can edit or delete it. An admin can delete it.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user     = fmads_require_login($pdo);
$isAdmin  = ($user['role'] ?? '') === 'admin';
$viewerId = (int)$user['id'];

$adId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$adId || $adId < 1)
    fmads_abort(404, 'Ad not found', 'Ad not found.', $user);

$stmt = $pdo->prepare(
    "SELECT a.id, a.owner_user_id, a.zone, a.name, a.ad_type, a.destination_url,
            a.image_path, a.video_path, a.duration_seconds,
            a.daily_budget_cents, a.total_budget_cents, a.expires_at, a.pause_reason,
            a.alt_text, a.target_countries, a.target_regions,
            a.status, a.created_at, a.updated_at,
            u.display_name, u.email, u.profile_id, u.status AS owner_status,
            (SELECT COUNT(*) FROM `bx_fmadserver_ad_events` AS e
              WHERE e.ad_id = a.id AND e.event_type = 'impression') AS impressions,
            (SELECT COUNT(*) FROM `bx_fmadserver_ad_events` AS e
              WHERE e.ad_id = a.id AND e.event_type = 'click') AS clicks
     FROM `bx_fmadserver_ads` AS a
     JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
     WHERE a.id = :id
     LIMIT 1"
);
$stmt->execute(array('id' => $adId));
$ad = $stmt->fetch();

$isOwner = $ad !== false && (int)$ad['owner_user_id'] === $viewerId;

if (!$ad || (!$isAdmin && !$isOwner))
    fmads_abort(404, 'Ad not found', 'Ad not found.', $user);

$message    = '';
$statusNote = '';

if (($_GET['saved'] ?? '') === '1')
    $message = 'Your ad was saved. It is waiting for review and will not show until it is approved.';

if ($ad['status'] === 'pending') {
    $statusNote = 'This ad is waiting for review, so it does not show on the site yet.';
} elseif ($ad['status'] === 'rejected') {
    $statusNote = 'This ad was rejected. Change the ad or the image and send it for review again.';
} elseif ($ad['status'] === 'paused') {
    $statusNote = fmads_pause_reason_text((string)$ad['pause_reason']);
} elseif ($ad['owner_status'] !== 'active') {
    $statusNote = 'The advertiser account is suspended, so this ad does not show on the site.';
}

$adType   = ($ad['ad_type'] ?? 'image') === 'video' ? 'video' : 'image';
$imageUrl = $adType === 'image' ? fmads_image_url($ad['image_path']) : '';
$videoUrl = $adType === 'video' ? fmads_upload_url_for($ad['video_path']) : '';
$dailyStats = fmads_ad_daily_stats($pdo, (int)$ad['id'], 14);

$pricing = fmads_pricing($pdo);
$dailyBudget = max(0, (int)($ad['daily_budget_cents'] ?? 0));
$totalBudget = max(0, (int)($ad['total_budget_cents'] ?? 0));
$todaySpent  = fmads_ad_spend_cents($pdo, (int)$ad['id'], true);
$totalSpent  = fmads_ad_spend_cents($pdo, (int)$ad['id'], false);
list($alertState, $alertItems) = fmads_ad_alert_items($pricing, $ad, $totalSpent, $todaySpent);
$bShowTopUpLink = ($ad['status'] === 'paused' && (string)$ad['pause_reason'] === 'wallet');

if ($statusNote === '' && $ad['status'] === 'active') {
    $ownerBalance  = fmads_wallet_balance($pdo, (int)$ad['owner_user_id']);
    $ownerBrandPro = fmads_is_brand_pro_user($pdo, array(
        'id' => (int)$ad['owner_user_id'],
        'email' => (string)$ad['email'],
        'profile_id' => (int)($ad['profile_id'] ?? 0),
    ));
    $rates = fmads_ad_rates($pricing, $adType, $ownerBrandPro);
    $hasPrices = ($rates['cpm_cents'] > 0 || $rates['cpc_cents'] > 0);

    if ($alertState['expired']) {
        $statusNote = 'This ad passed its end date, so it does not show on the site.';
    } elseif ($alertState['total_reached']) {
        $statusNote = 'This ad reached its total budget, so it does not show on the site.';
    } elseif ($alertState['daily_reached']) {
        $statusNote = 'This ad reached its daily budget today, so it does not show again until tomorrow.';
    } elseif ($hasPrices && (int)$ad['impressions'] >= max(0, (int)$pricing['free_impressions'])
        && $ownerBalance <= 0
    ) {
        $statusNote = 'This ad is not showing because the wallet is empty. Add funds to start it again.';
        $bShowTopUpLink = true;
    }
}

if ($ad['status'] === 'active' || ($ad['status'] === 'paused' && $ad['pause_reason'] === 'daily_budget')) {
    foreach ($alertItems as $item) {
        $statusNote = trim($statusNote . ' ' . $item['message']);
        if (!empty($item['top_up']))
            $bShowTopUpLink = true;
    }
}

$pageTitle  = 'Ad: ' . (string)$ad['name'];
$activePage = 'ads.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1><?= fmads_h($ad['name']) ?></h1>
    <p class="note">
        <?= $isAdmin
            ? fmads_h(($ad['display_name'] ?: $ad['email']) . ' (' . $ad['email'] . ')')
            : 'Your ad' ?>
        · Status:
        <span class="status-<?= fmads_h($ad['status']) ?>"><?= fmads_h(ucfirst($ad['status'])) ?></span>
    </p>

    <?php if ($message !== ''): ?>
        <p class="ok"><?= fmads_h($message) ?></p>
    <?php endif; ?>

    <?php if ($statusNote !== ''): ?>
        <p class="wait"><?= fmads_h($statusNote) ?>
            <?php if ($bShowTopUpLink): ?>
                <a href="<?= fmads_h(fmads_url('topUp')) ?>">Add funds</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <h2>Preview</h2>
    <p>
        <?php if ($adType === 'video'): ?>
            <video class="ad-preview" controls muted playsinline preload="metadata"
                   src="<?= fmads_h($videoUrl) ?>"></video>
        <?php else: ?>
            <a href="<?= fmads_h($imageUrl) ?>" target="_blank" rel="noopener noreferrer">
                <img class="ad-preview" src="<?= fmads_h($imageUrl) ?>"
                     alt="<?= fmads_h($ad['alt_text']) ?>">
            </a>
        <?php endif; ?>
    </p>
    <p class="note">
        <?php if ($adType === 'video'): ?>
            <a href="<?= fmads_h($videoUrl) ?>" target="_blank" rel="noopener noreferrer">Open the video file</a>
        <?php else: ?>
            <a href="<?= fmads_h($imageUrl) ?>" target="_blank" rel="noopener noreferrer">Open the image at full size</a>
        <?php endif; ?>
    </p>

    <h2>Details</h2>
    <div class="card">
        <dl>
            <dt>Ad name</dt>
            <dd><?= fmads_h($ad['name']) ?></dd>

            <dt>Ad type</dt>
            <dd><?= $adType === 'video' ? 'Video' : 'Image' ?></dd>

            <?php if ($adType === 'video'): ?>
                <dt>Video length</dt>
                <dd><?= (int)$ad['duration_seconds'] ?> seconds</dd>
            <?php endif; ?>

            <dt>Zone</dt>
            <dd><?= fmads_h($ad['zone']) ?></dd>

            <dt>Destination URL</dt>
            <dd>
                <a href="<?= fmads_h($ad['destination_url']) ?>" target="_blank"
                   rel="noopener noreferrer"><?= fmads_h($ad['destination_url']) ?></a>
            </dd>

            <dt>Alt text</dt>
            <dd>
                <?= $ad['alt_text'] !== ''
                    ? fmads_h($ad['alt_text'])
                    : '<span class="note">Not set</span>' ?>
            </dd>

            <dt>Location targeting</dt>
            <dd><?= fmads_h(fmads_targeting_text((string)($ad['target_countries'] ?? ''), (string)($ad['target_regions'] ?? ''))) ?></dd>

            <?php if ($isAdmin): ?>
                <dt>Advertiser</dt>
                <dd>
                    <a href="<?= fmads_h(fmads_url('adminUser', array('id' => (int)$ad['owner_user_id']))) ?>">
                        <?= fmads_h($ad['display_name']) ?>
                    </a>
                    <div class="note">
                        <?= fmads_h($ad['email']) ?>
                        · <?= $ad['owner_status'] === 'active' ? 'Active account' : 'Suspended account' ?>
                    </div>
                </dd>
            <?php endif; ?>

            <dt>Impressions</dt>
            <dd><?= (int)$ad['impressions'] ?></dd>

            <dt>Clicks</dt>
            <dd><?= (int)$ad['clicks'] ?></dd>

            <dt>Daily budget</dt>
            <dd>
                <?php if ($dailyBudget > 0): ?>
                    $<?= fmads_h(fmads_dollars($dailyBudget)) ?> <?= fmads_h(ADS_CURRENCY) ?>
                    <span class="note">· spent today: $<?= fmads_h(fmads_dollars($todaySpent)) ?></span>
                <?php else: ?>
                    <span class="note">No limit</span>
                <?php endif; ?>
            </dd>

            <dt>Total budget</dt>
            <dd>
                <?php if ($totalBudget > 0): ?>
                    $<?= fmads_h(fmads_dollars($totalBudget)) ?> <?= fmads_h(ADS_CURRENCY) ?>
                    <span class="note">· spent so far: $<?= fmads_h(fmads_dollars($totalSpent)) ?></span>
                <?php else: ?>
                    <span class="note">No limit</span>
                <?php endif; ?>
            </dd>

            <dt>End date</dt>
            <dd>
                <?php if ($alertState['expires_at'] !== ''): ?>
                    <?= fmads_h($alertState['expires_at']) ?>
                <?php else: ?>
                    <span class="note">No end date</span>
                <?php endif; ?>
            </dd>

            <dt>Created</dt>
            <dd><?= fmads_h($ad['created_at']) ?></dd>

            <dt>Last changed</dt>
            <dd><?= fmads_h($ad['updated_at']) ?></dd>
        </dl>
    </div>

    <h2>Daily stats</h2>
    <p class="note">Impressions and clicks for each of the last 14 days.
        Hover a bar to see the day and the count.</p>
    <?= fmads_daily_chart_html($dailyStats, 'impressions', 'Impressions per day', 'impressions') ?>
    <?= fmads_daily_chart_html($dailyStats, 'clicks', 'Clicks per day', 'clicks') ?>
    <p><a href="<?= fmads_h(fmads_url('exportAdStats', array('id' => (int)$ad['id']))) ?>">Download all daily stats as CSV</a></p>

    <h2>Actions</h2>

    <div class="nav">
        <?php if ($isOwner): ?>
            <a href="<?= fmads_h(fmads_url('editAd', array('id' => (int)$ad['id']))) ?>">Edit this ad</a>
        <?php endif; ?>

        <a href="<?= fmads_h(fmads_url('ads')) ?>">Back to <?= $isAdmin ? 'all ads' : 'my ads' ?></a>
    </div>

    <h2>Delete</h2>
    <p class="note">
        Deleting removes the ad, its media file and its impression / click history.
        This cannot be undone.
    </p>

    <form method="post" action="<?= fmads_h(fmads_url('deleteAd')) ?>">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
        <button type="submit"
            onclick="return confirm('Delete this ad and its media? This cannot be undone.');">
            Delete this ad
        </button>
    </form>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
