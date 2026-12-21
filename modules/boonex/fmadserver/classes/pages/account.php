<?php
/**
 * Family Market CMS - Client Ad Server
 * Advertiser account: review account details, update the website / display name,
 * and change the password.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user = fmads_require_login($pdo);
$userId = (int)$user['id'];

$stmt = $pdo->prepare(
    'SELECT id, display_name, email, role, status, website_url,
            registration_ip, created_at
     FROM `bx_fmadserver_users`
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute(array('id' => $userId));
$account = $stmt->fetch();

if (!$account)
    fmads_abort(404, 'Account not found', 'Account not found.', $user);

$profileError  = '';
$passwordError = '';
$notice        = '';

$displayName = (string)$account['display_name'];
$websiteUrl  = (string)($account['website_url'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = (string)($_POST['form'] ?? '');

    if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
        if ($form === 'password')
            $passwordError = 'Please reload the page and try again.';
        else
            $profileError = 'Please reload the page and try again.';
    } elseif ($form === 'profile') {
        $displayName = trim((string)($_POST['display_name'] ?? ''));
        $websiteUrl  = trim((string)($_POST['website_url'] ?? ''));

        if ($displayName === '' || mb_strlen($displayName) > 100) {
            $profileError = 'Enter a name of 1–100 characters.';
        } elseif ($websiteUrl !== '' && !fmads_is_http_url($websiteUrl)) {
            $profileError = 'Enter a website URL starting with http:// or https://, or leave it blank.';
        } else {
            $update = $pdo->prepare(
                'UPDATE `bx_fmadserver_users`
                 SET display_name = :name, website_url = :website
                 WHERE id = :id'
            );
            $update->execute(array(
                'name'    => $displayName,
                'website' => $websiteUrl !== '' ? $websiteUrl : null,
                'id'      => $userId,
            ));

            $account['display_name'] = $displayName;
            $account['website_url']  = $websiteUrl !== '' ? $websiteUrl : null;
            $notice = 'Your account details were saved.';
        }
    } elseif ($form === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $hashStmt = $pdo->prepare(
            'SELECT password_hash FROM `bx_fmadserver_users` WHERE id = :id LIMIT 1'
        );
        $hashStmt->execute(array('id' => $userId));
        $hashRow = $hashStmt->fetch();
        $hash    = (string)($hashRow['password_hash'] ?? '');

        if ($hash === '' || !password_verify($current, $hash)) {
            $passwordError = 'Your current password is not correct.';
        } elseif (strlen($new) < 12) {
            $passwordError = 'Use a new password with at least 12 characters.';
        } elseif ($new !== $confirm) {
            $passwordError = 'The new passwords do not match.';
        } elseif ($new === $current) {
            $passwordError = 'Choose a password that differs from your current one.';
        } else {
            $update = $pdo->prepare(
                'UPDATE `bx_fmadserver_users` SET password_hash = :hash WHERE id = :id'
            );
            $update->execute(array(
                'hash' => password_hash($new, PASSWORD_DEFAULT),
                'id'   => $userId,
            ));

            session_regenerate_id(true);
            $notice = 'Your password was changed.';
        }
    } else {
        $profileError = 'Unknown form submission. Please reload the page.';
    }
}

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

$balanceCents = (int)($wallet['balance_cents'] ?? 0);
$topupCents   = (int)($wallet['topup_cents'] ?? 0);
$lastTopupAt  = (string)($wallet['last_topup_at'] ?? '');
$isActive     = $account['status'] === 'active';
$website      = (string)($account['website_url'] ?? '');
$signupIp     = (string)($account['registration_ip'] ?? '');
$isBrandPro   = fmads_is_brand_pro_user($pdo, $account);
$brandProText = fmads_brand_pro_benefit_text(fmads_pricing($pdo), $isBrandPro);

$pageTitle  = 'My account';
$activePage = 'account.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1>My account</h1>
    <p class="note">Review the details we hold for you, update your website, or change
        your password.</p>

    <?php if ($notice !== ''): ?>
        <p class="ok"><?= fmads_h($notice) ?></p>
    <?php endif; ?>

    <h2>Account details</h2>
    <div class="card">
        <dl>
            <dt>Display name</dt>
            <dd><?= fmads_h($account['display_name']) ?></dd>

            <dt>Email (sign-in)</dt>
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

            <dt>Account type</dt>
            <dd><?= $account['role'] === 'admin' ? 'Administrator' : 'Advertiser' ?></dd>

            <dt>Brand Pro ad benefit</dt>
            <dd>
                <?php if ($brandProText === ''): ?>
                    <span class="note">Turned off</span>
                <?php elseif ($isBrandPro): ?>
                    <span class="badge badge-active">Active</span>
                    <?= fmads_h($brandProText) ?>
                <?php else: ?>
                    <span class="note">Not active. <?= fmads_h($brandProText) ?></span>
                <?php endif; ?>
            </dd>

            <dt>Status</dt>
            <dd>
                <span class="badge <?= $isActive ? 'badge-active' : 'badge-suspended' ?>">
                    <?= $isActive ? 'Active' : 'Suspended' ?>
                </span>
            </dd>

            <dt>Signed up</dt>
            <dd><?= fmads_h($account['created_at']) ?></dd>

            <dt>Signup IP</dt>
            <dd><?= $signupIp !== '' ? fmads_h($signupIp) : '<span class="note">Not recorded</span>' ?></dd>

            <dt>Wallet balance</dt>
            <dd><strong>$<?= fmads_h(fmads_dollars($balanceCents)) ?></strong>
                <?= fmads_h(ADS_CURRENCY) ?></dd>

            <dt>Total topped up</dt>
            <dd>$<?= fmads_h(fmads_dollars($topupCents)) ?> <?= fmads_h(ADS_CURRENCY) ?></dd>

            <dt>Last top-up</dt>
            <dd>
                <?= $lastTopupAt !== '' ? fmads_h($lastTopupAt) : '<span class="note">No top-ups yet</span>' ?>
            </dd>
        </dl>
    </div>

    <h2>Update details</h2>

    <?php if ($profileError !== ''): ?>
        <p class="err"><?= fmads_h($profileError) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="form" value="profile">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

        <label for="display_name">Display name</label>
        <input id="display_name" type="text" name="display_name" maxlength="100"
               required autocomplete="name" value="<?= fmads_h($displayName) ?>">

        <label for="website_url">Website URL</label>
        <input id="website_url" type="url" name="website_url" maxlength="2048"
               placeholder="https://example.com" autocomplete="url"
               value="<?= fmads_h($websiteUrl) ?>">

        <button type="submit">Save details</button>
    </form>

    <h2>Change password</h2>

    <?php if ($passwordError !== ''): ?>
        <p class="err"><?= fmads_h($passwordError) ?></p>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <input type="hidden" name="form" value="password">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

        <label for="current_password">Current password</label>
        <input id="current_password" type="password" name="current_password"
               required autocomplete="current-password">

        <label for="new_password">New password (at least 12 characters)</label>
        <input id="new_password" type="password" name="new_password"
               required minlength="12" autocomplete="new-password">

        <label for="confirm_password">Confirm new password</label>
        <input id="confirm_password" type="password" name="confirm_password"
               required minlength="12" autocomplete="new-password">

        <button type="submit">Change password</button>
    </form>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
