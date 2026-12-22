<?php
/**
 * Family Market CMS - Client Ad Server
 * Admin: one advertiser account in detail — profile, website, signup IP,
 * wallet / top-up history, submitted ads, and suspend / reactivate.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$admin = fmads_require_admin($pdo);

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId < 1)
    fmads_abort(404, 'Account not found', 'Account not found.', $admin);

$message     = '';
$actionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fmads_verify_csrf($_POST['csrf'] ?? null))
        fmads_abort(403, 'Invalid request', 'Invalid request token.', $admin);

    $action = (string)($_POST['action'] ?? '');

    if (!in_array($action, array('suspend', 'activate'), true)) {
        $actionError = 'Invalid request.';
    } elseif ((int)$userId === (int)$admin['id']) {
        $actionError = 'You cannot change your own account status.';
    } else {
        $check = $pdo->prepare(
            'SELECT id, role FROM `bx_fmadserver_users` WHERE id = :id LIMIT 1'
        );
        $check->execute(array('id' => $userId));
        $target = $check->fetch();

        if (!$target)
            fmads_abort(404, 'Account not found', 'Account not found.', $admin);

        if ($target['role'] !== 'advertiser') {
            $actionError = 'Only advertiser accounts can be changed from this page.';
        } else {
            $newStatus = $action === 'suspend' ? 'suspended' : 'active';

            $update = $pdo->prepare(
                "UPDATE `bx_fmadserver_users`
                 SET status = :status
                 WHERE id = :id AND role = 'advertiser'"
            );
            $update->execute(array(
                'status' => $newStatus,
                'id' => $userId,
            ));

            $message = $update->rowCount() === 1
                ? ($newStatus === 'suspended' ? 'Account suspended.' : 'Account reactivated.')
                : 'No change was needed — the account already has that status.';
        }
    }
}

$userStmt = $pdo->prepare(
    'SELECT id, display_name, email, profile_id, role, status, website_url,
            registration_ip, created_at, auto_reload_enabled, auto_reload_amount_cents,
            stripe_payment_method_brand, stripe_payment_method_last4,
            stripe_payment_method_id
     FROM `bx_fmadserver_users`
     WHERE id = :id
     LIMIT 1'
);
$userStmt->execute(array('id' => $userId));
$account = $userStmt->fetch();

if (!$account)
    fmads_abort(404, 'Account not found', 'Account not found.', $admin);

$walletStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount_cents), 0) AS balance_cents,
            COALESCE(SUM(CASE WHEN transaction_type = 'top_up'
                              THEN amount_cents ELSE 0 END), 0) AS topup_cents,
            MAX(CASE WHEN transaction_type = 'top_up'
                     THEN created_at END) AS last_topup_at
     FROM `bx_fmadserver_wallet_transactions`
     WHERE user_id = :id"
);
$walletStmt->execute(array('id' => $userId));
$wallet = $walletStmt->fetch();

$adsStmt = $pdo->prepare(
    "SELECT a.id,
            a.name,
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
     GROUP BY a.id, a.name, a.zone, a.status, a.created_at
     ORDER BY a.created_at DESC"
);
$adsStmt->execute(array('owner_id' => $userId));
$ads = $adsStmt->fetchAll();

$checkoutStmt = $pdo->prepare(
    "SELECT amount_cents, currency, status, created_at, paid_at
     FROM `bx_fmadserver_payment_checkouts`
     WHERE user_id = :id
     ORDER BY created_at DESC
     LIMIT 10"
);
$checkoutStmt->execute(array('id' => $userId));
$checkouts = $checkoutStmt->fetchAll();

$isActive     = $account['status'] === 'active';
$website      = (string)($account['website_url'] ?? '');
$signupIp     = (string)($account['registration_ip'] ?? '');
$balanceCents = (int)($wallet['balance_cents'] ?? 0);
$topupCents   = (int)($wallet['topup_cents'] ?? 0);
$lastTopupAt  = (string)($wallet['last_topup_at'] ?? '');
$isAdvertiser = $account['role'] === 'advertiser';
$linkedProfileId = (int)($account['profile_id'] ?? 0);
$linkedProfile = $linkedProfileId > 0 ? fmads_site_profile($pdo, $linkedProfileId) : false;
$autoReloadEnabled = !empty($account['auto_reload_enabled']);
$autoReloadAmount = (int)($account['auto_reload_amount_cents'] ?? 0);
$savedCardBrand = trim((string)($account['stripe_payment_method_brand'] ?? ''));
$savedCardLast4 = trim((string)($account['stripe_payment_method_last4'] ?? ''));
$hasSavedCard = trim((string)($account['stripe_payment_method_id'] ?? '')) !== '';
$pageTitle  = 'Advertiser: ' . (string)$account['display_name'];
$activePage = 'admin-user.php';
$pageUser   = $admin;
fmads_page_start();
?>
    <h1><?= fmads_h($account['display_name']) ?></h1>
    <p class="note"><?= fmads_h($account['email']) ?></p>

    <?php if ($message !== ''): ?>
        <p class="ok"><?= fmads_h($message) ?></p>
    <?php endif; ?>

    <?php if ($actionError !== ''): ?>
        <p class="err"><?= fmads_h($actionError) ?></p>
    <?php endif; ?>

    <h2>Account</h2>
    <div class="card">
        <dl>
            <dt>Display name</dt>
            <dd><?= fmads_h($account['display_name']) ?></dd>

            <dt>Email</dt>
            <dd><?= fmads_h($account['email']) ?></dd>

            <dt>Website</dt>
            <dd>
                <?php if ($website !== ''): ?>
                    <a href="<?= fmads_h($website) ?>" target="_blank"
                       rel="noopener noreferrer"><?= fmads_h($website) ?></a>
                <?php else: ?>
                    <span class="note">Not set</span>
                <?php endif; ?>
            </dd>

            <dt>Brand Pro profile</dt>
            <dd>
                <?php if ($linkedProfileId > 0): ?>
                    Linked to profile #<?= (int)$linkedProfileId ?>
                    <?php if ($linkedProfile): ?>
                        <strong><?= fmads_h($linkedProfile['NickName']) ?></strong>
                        (<?= fmads_h($linkedProfile['Email']) ?>)
                        <?php if (!empty($linkedProfile['brand_pro_active'])): ?>
                            <span class="badge badge-active">Brand Pro active</span>
                        <?php else: ?>
                            <span class="badge badge-suspended">Brand Pro not active</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="note">Profile not found</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="note">Not linked (email match only)</span>
                <?php endif; ?>
            </dd>

            <dt>Automatic top-up</dt>
            <dd>
                <?php if ($autoReloadEnabled && $autoReloadAmount > 0): ?>
                    <span class="badge badge-active">On</span>
                    $<?= fmads_h(fmads_dollars($autoReloadAmount)) ?>
                    <?php if (!$hasSavedCard): ?><span class="note">(no saved card)</span><?php endif; ?>
                <?php else: ?>
                    <span class="note">Off</span>
                <?php endif; ?>
                <?php if ($hasSavedCard): ?>
                    <div class="note">
                        Card: <?= fmads_h($savedCardBrand !== '' ? ucfirst($savedCardBrand) : 'card') ?>
                        <?= $savedCardLast4 !== '' ? ' ending in ' . fmads_h($savedCardLast4) : '' ?>
                    </div>
                <?php endif; ?>
            </dd>

            <dt>Signup IP</dt>
            <dd><?= $signupIp !== '' ? fmads_h($signupIp) : '<span class="note">Not recorded</span>' ?></dd>

            <dt>Signed up</dt>
            <dd><?= fmads_h($account['created_at']) ?></dd>

            <dt>Account type</dt>
            <dd><?= $isAdvertiser ? 'Advertiser' : 'Administrator' ?></dd>

            <dt>Status</dt>
            <dd>
                <span class="badge <?= $isActive ? 'badge-active' : 'badge-suspended' ?>">
                    <?= $isActive ? 'Active' : 'Suspended' ?>
                </span>
            </dd>
        </dl>

        <?php if ($isAdvertiser): ?>
            <div class="nav" style="margin-bottom:0;">
                <form method="post" action="<?= fmads_h(fmads_url('adminUser', array('id' => (int)$account['id']))) ?>"
                      style="margin:0;">
                    <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
                    <?php if ($isActive): ?>
                        <button type="submit" name="action" value="suspend"
                            onclick="return confirm('Suspend this advertiser? They will be signed out and unable to sign in.');">
                            Suspend account
                        </button>
                    <?php else: ?>
                        <button type="submit" name="action" value="activate">
                            Reactivate account
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <h2>Wallet and top-up status</h2>
    <div class="card">
        <div class="stats">
            <p>Balance: <strong>$<?= fmads_h(fmads_dollars($balanceCents)) ?></strong>
                <?= fmads_h(ADS_CURRENCY) ?></p>
            <p>Total topped up: <strong>$<?= fmads_h(fmads_dollars($topupCents)) ?></strong>
                <?= fmads_h(ADS_CURRENCY) ?></p>
            <p>Last top-up:
                <?= $lastTopupAt !== '' ? fmads_h($lastTopupAt) : '<span class="note">never</span>' ?>
            </p>
        </div>
    </div>

    <?php if ($checkouts): ?>
        <h2>Recent top-up attempts</h2>
        <table>
            <thead>
                <tr>
                    <th>Started</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Paid</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($checkouts as $checkout): ?>
                    <tr>
                        <td class="note"><?= fmads_h($checkout['created_at']) ?></td>
                        <td class="num">$<?= fmads_h(fmads_dollars((int)$checkout['amount_cents'])) ?>
                            <?= fmads_h($checkout['currency']) ?></td>
                        <td><?= fmads_h($checkout['status']) ?></td>
                        <td class="note">
                            <?= $checkout['paid_at'] !== null
                                ? fmads_h($checkout['paid_at'])
                                : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Ads</h2>
    <p class="note">
        <a href="<?= fmads_h(fmads_url('ads', array('user' => (int)$account['id']))) ?>">View and search this advertiser’s ads</a>
        — open one to see it full size or delete it.
    </p>

    <?php if (!$ads): ?>
        <p class="note">This advertiser has not submitted any ads yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Zone</th>
                    <th>Status</th>
                    <th>Impressions</th>
                    <th>Clicks</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ads as $ad): ?>
                    <tr>
                        <td><?= fmads_h($ad['name']) ?></td>
                        <td><?= fmads_h($ad['zone']) ?></td>
                        <td class="status-<?= fmads_h($ad['status']) ?>">
                            <?= fmads_h($ad['status']) ?>
                        </td>
                        <td class="num"><?= (int)$ad['impressions'] ?></td>
                        <td class="num"><?= (int)$ad['clicks'] ?></td>
                        <td class="note"><?= fmads_h($ad['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
