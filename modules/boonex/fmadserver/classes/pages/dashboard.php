<?php
/**
 * Family Market CMS - Client Ad Server
 * Advertiser dashboard: own ads, stats summary, wallet balance.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user = fmads_require_login($pdo);

$stmt = $pdo->prepare(
    "SELECT
         a.id,
         a.name,
         a.ad_type,
         a.zone,
         a.status,
         a.created_at,
         COALESCE(SUM(CASE WHEN e.event_type = 'impression' THEN 1 ELSE 0 END), 0)
             AS impressions,
         COALESCE(SUM(CASE WHEN e.event_type = 'click' THEN 1 ELSE 0 END), 0)
             AS clicks
     FROM `bx_fmadserver_ads` AS a
     LEFT JOIN `bx_fmadserver_ad_events` AS e ON e.ad_id = a.id
     WHERE a.owner_user_id = :owner_id
     GROUP BY a.id, a.name, a.ad_type, a.zone, a.status, a.created_at
     ORDER BY a.created_at DESC"
);
$stmt->execute(array('owner_id' => $user['id']));
$ads = $stmt->fetchAll();

$totalImpressions = 0;
$totalClicks = 0;

foreach ($ads as $ad) {
    $totalImpressions += (int)$ad['impressions'];
    $totalClicks += (int)$ad['clicks'];
}

$isAdmin = ($user['role'] ?? '') === 'admin';
$balance = fmads_wallet_balance($pdo, (int)$user['id']);
$pricing = fmads_pricing($pdo);
$isBrandPro = fmads_is_brand_pro_user($pdo, $user);
$brandProText = fmads_brand_pro_benefit_text($pricing, $isBrandPro);

$pageTitle  = 'Advertiser dashboard';
$activePage = 'dashboard.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1>Advertiser dashboard</h1>
    <p>Signed in as <?= fmads_h((string)$user['email']) ?>
        <?php if ($isAdmin): ?>
            <span>(admin)</span>
        <?php endif; ?>
    </p>

    <div class="summary">
        <p>Wallet balance: <strong>$<?= fmads_h(fmads_dollars($balance)) ?></strong>
            <?= fmads_h(ADS_CURRENCY) ?></p>
        <p>Total impressions: <strong><?= $totalImpressions ?></strong></p>
        <p>Total clicks: <strong><?= $totalClicks ?></strong></p>
    </div>

    <?php if ($brandProText !== '' && $isBrandPro): ?>
        <div class="ok brand-pro-card">
            <p><strong>Brand Pro member</strong> · <?= fmads_h($brandProText) ?></p>
        </div>
    <?php elseif ($brandProText !== ''): ?>
        <div class="card brand-pro-card">
            <p><strong>Brand Pro benefit</strong> · <?= fmads_h($brandProText) ?></p>
            <p class="note"><a href="<?= fmads_h(fmads_brand_pro_link()) ?>">See Brand Pro membership</a>.
                Use the same email on your ad server account and your Brand Pro account.</p>
        </div>
    <?php endif; ?>

    <h2>Your ads</h2>
    <p class="note"><a href="<?= fmads_h(fmads_url('ads')) ?>">Search your ads, open one full size, or change it</a></p>
    <p class="note"><?= fmads_h(fmads_pricing_summary($pricing, $isBrandPro)) ?></p>

    <?php if (!$ads): ?>
        <p>You haven’t created any ads yet. <a href="<?= fmads_h(fmads_url('createAd')) ?>">Create your first ad</a>.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Zone</th>
                    <th>Status</th>
                    <th>Impressions</th>
                    <th>Clicks</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ads as $ad): ?>
                    <tr>
                        <td><?= fmads_h($ad['name']) ?></td>
                        <td><?= ($ad['ad_type'] ?? 'image') === 'video' ? 'Video' : 'Image' ?></td>
                        <td><?= fmads_h($ad['zone']) ?></td>
                        <td class="status-<?= fmads_h($ad['status']) ?>">
                            <?= fmads_h($ad['status']) ?>
                        </td>
                        <td><?= (int)$ad['impressions'] ?></td>
                        <td class="num"><?= (int)$ad['clicks'] ?></td>
                        <td class="note"><?= fmads_h($ad['created_at']) ?></td>
                        <td>
                            <div class="row-actions">
                                <a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">View</a>
                                <a href="<?= fmads_h(fmads_url('editAd', array('id' => (int)$ad['id']))) ?>">Edit</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
