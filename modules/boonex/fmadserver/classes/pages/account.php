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
    'SELECT id, display_name, email, profile_id, role, status, website_url,
            registration_ip, created_at, auto_reload_enabled, auto_reload_amount_cents,
            stripe_customer_id, stripe_payment_method_id,
            stripe_payment_method_brand, stripe_payment_method_last4
     FROM `bx_fmadserver_users`
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute(array('id' => $userId));
$account = $stmt->fetch();

if (!$account)
    fmads_abort(404, 'Account not found', 'Account not found.', $user);

$profileError    = '';
$passwordError   = '';
$linkError       = '';
$autoReloadError = '';
$notice          = '';

$displayName = (string)$account['display_name'];
$websiteUrl  = (string)($account['website_url'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = (string)($_POST['form'] ?? '');

    if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
        if ($form === 'password')
            $passwordError = 'Please reload the page and try again.';
        elseif (in_array($form, array('link_profile', 'unlink_profile'), true))
            $linkError = 'Please reload the page and try again.';
        elseif (in_array($form, array('auto_reload_save', 'auto_reload_setup'), true))
            $autoReloadError = 'Please reload the page and try again.';
        else
            $profileError = 'Please reload the page and try again.';
    } elseif ($form === 'link_profile') {
        $siteProfileId = (int)getLoggedId();
        if ($siteProfileId <= 0) {
            $linkError = 'Sign in to the main site, then try again.';
        } else {
            $siteProfile = fmads_site_profile($pdo, $siteProfileId);
            if (!$siteProfile || strcasecmp((string)($siteProfile['Status'] ?? ''), 'Active') !== 0) {
                $linkError = 'Your site profile is not active.';
            } else {
                $check = $pdo->prepare(
                    'SELECT id FROM `bx_fmadserver_users`
                     WHERE profile_id = :profile_id AND id <> :id LIMIT 1'
                );
                $check->execute(array('profile_id' => $siteProfileId, 'id' => $userId));
                if ($check->fetchColumn()) {
                    $linkError = 'This site profile is already linked to another ad server account.';
                } else {
                    $update = $pdo->prepare(
                        'UPDATE `bx_fmadserver_users` SET profile_id = :profile_id WHERE id = :id'
                    );
                    $update->execute(array('profile_id' => $siteProfileId, 'id' => $userId));
                    $account['profile_id'] = $siteProfileId;
                    $notice = 'Your site profile is linked to this ad server account.';
                }
            }
        }
    } elseif ($form === 'unlink_profile') {
        $linkedProfileId = (int)($account['profile_id'] ?? 0);
        $siteProfileId = (int)getLoggedId();
        if ($linkedProfileId <= 0) {
            $notice = 'No site profile is linked.';
        } elseif ($siteProfileId !== $linkedProfileId) {
            $linkError = 'Sign in as the linked site profile to unlink it.';
        } else {
            $update = $pdo->prepare(
                'UPDATE `bx_fmadserver_users` SET profile_id = NULL WHERE id = :id'
            );
            $update->execute(array('id' => $userId));
            $account['profile_id'] = null;
            $notice = 'Your site profile is unlinked.';
        }
    } elseif ($form === 'auto_reload_save') {
        $amount = filter_input(INPUT_POST, 'amount_cents', FILTER_VALIDATE_INT);
        $enabled = !empty($_POST['auto_reload_enabled']) ? 1 : 0;

        if (!$amount || !in_array($amount, ADS_TOPUP_PRESETS_CENTS, true)) {
            $autoReloadError = 'Choose a valid automatic top-up amount.';
        } elseif ($enabled && trim((string)($account['stripe_payment_method_id'] ?? '')) === '') {
            $autoReloadError = 'Save a card before you turn on automatic top-up.';
        } else {
            $update = $pdo->prepare(
                'UPDATE `bx_fmadserver_users`
                 SET auto_reload_enabled = :enabled, auto_reload_amount_cents = :amount
                 WHERE id = :id'
            );
            $update->execute(array(
                'enabled' => $enabled,
                'amount' => (int)$amount,
                'id' => $userId,
            ));
            $account['auto_reload_enabled'] = $enabled;
            $account['auto_reload_amount_cents'] = (int)$amount;
            $notice = 'Automatic top-up settings saved.';
        }
    } elseif ($form === 'auto_reload_setup') {
        $amount = filter_input(INPUT_POST, 'amount_cents', FILTER_VALIDATE_INT);

        if (!fmads_stripe_configured($pdo)) {
            $autoReloadError = 'Online payments are not configured yet. Contact the site owner.';
        } elseif (!$amount || !in_array($amount, ADS_TOPUP_PRESETS_CENTS, true)) {
            $autoReloadError = 'Choose a valid automatic top-up amount.';
        } else {
            try {
                $customerId = trim((string)($account['stripe_customer_id'] ?? ''));
                if ($customerId === '') {
                    $customer = fmads_stripe_request($pdo, 'POST', 'customers', array(
                        'email' => (string)$account['email'],
                        'name' => (string)$account['display_name'],
                        'metadata[user_id]' => (string)$userId,
                    ));
                    $customerId = (string)($customer['id'] ?? '');
                    if ($customerId === '')
                        throw new RuntimeException('Stripe did not return a customer.');
                    $update = $pdo->prepare(
                        'UPDATE `bx_fmadserver_users` SET stripe_customer_id = :customer WHERE id = :id'
                    );
                    $update->execute(array('customer' => $customerId, 'id' => $userId));
                    $account['stripe_customer_id'] = $customerId;
                }

                $session = fmads_stripe_request($pdo, 'POST', 'checkout/sessions', array(
                    'mode' => 'setup',
                    'customer' => $customerId,
                    'payment_method_types[0]' => 'card',
                    'success_url' => fmads_url('account') . '&auto_reload=setup',
                    'cancel_url' => fmads_url('account') . '&auto_reload=canceled',
                    'metadata[user_id]' => (string)$userId,
                    'metadata[auto_reload_amount_cents]' => (string)$amount,
                ));
                $setupUrl = (string)($session['url'] ?? '');
                if ($setupUrl === '')
                    throw new RuntimeException('Stripe did not return a card setup page.');

                header('Location: ' . $setupUrl, true, 303);
                exit;
            } catch (Throwable $e) {
                error_log('Automatic top-up card setup failed: ' . $e->getMessage());
                $autoReloadError = 'Could not start card setup. Please try again later.';
            }
        }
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
$pricing      = fmads_pricing($pdo);
$isBrandPro   = fmads_is_brand_pro_user($pdo, $account);
$brandProText = fmads_brand_pro_benefit_text($pricing, $isBrandPro);

$siteProfileId  = (int)getLoggedId();
$siteProfile    = $siteProfileId > 0 ? fmads_site_profile($pdo, $siteProfileId) : false;
$linkedProfileId = (int)($account['profile_id'] ?? 0);
$linkedProfile   = $linkedProfileId > 0 ? fmads_site_profile($pdo, $linkedProfileId) : false;

$lowWalletCents    = max(0, (int)($pricing['wallet_low_alert_cents'] ?? 500));
$autoReloadEnabled = !empty($account['auto_reload_enabled']);
$autoReloadAmount  = (int)($account['auto_reload_amount_cents'] ?? 0);
$savedCardBrand    = trim((string)($account['stripe_payment_method_brand'] ?? ''));
$savedCardLast4    = trim((string)($account['stripe_payment_method_last4'] ?? ''));
$hasSavedCard      = trim((string)($account['stripe_payment_method_id'] ?? '')) !== '';
$stripeConfigured  = fmads_stripe_configured($pdo);
$autoReloadDefault = in_array($autoReloadAmount, ADS_TOPUP_PRESETS_CENTS, true) ? $autoReloadAmount : 2500;

if (($_GET['auto_reload'] ?? '') === 'canceled' && $autoReloadError === '')
    $autoReloadError = 'Card setup was canceled. No card was saved.';
elseif (($_GET['auto_reload'] ?? '') === 'setup' && $notice === '')
    $notice = 'Card setup is complete. Refresh this page in a moment if the card is not shown yet.';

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

            <dt id="brand-pro">Brand Pro profile</dt>
            <dd>
                <?php if ($linkedProfileId > 0): ?>
                    Linked to
                    <strong><?= fmads_h($linkedProfile['NickName'] ?? ('Profile #' . $linkedProfileId)) ?></strong>
                    <?php if ($linkedProfile): ?>
                        (<?= fmads_h($linkedProfile['Email']) ?>)
                        <?php if (!empty($linkedProfile['brand_pro_active'])): ?>
                            <span class="badge badge-active">Brand Pro active</span>
                        <?php else: ?>
                            <span class="badge badge-suspended">Brand Pro not active</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="note">The linked site profile was not found.</span>
                    <?php endif; ?>

                    <?php if ($siteProfileId === $linkedProfileId): ?>
                        <form method="post" style="margin-top:0.5rem;">
                            <input type="hidden" name="form" value="unlink_profile">
                            <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
                            <button type="submit">Unlink profile</button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="note">Not linked yet. Until you link, the ad server tries to find Brand Pro by the account email.</span>
                    <?php if ($siteProfile): ?>
                        <form method="post" style="margin-top:0.5rem;">
                            <input type="hidden" name="form" value="link_profile">
                            <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
                            <button type="submit">Link site profile: <?= fmads_h($siteProfile['NickName']) ?></button>
                        </form>
                    <?php elseif ($siteProfileId > 0): ?>
                        <span class="note">Your site profile could not be loaded.</span>
                    <?php else: ?>
                        <span class="note">Sign in to the main site with your Brand Pro account, then open this page to link it.</span>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($linkError !== ''): ?>
                    <p class="err"><?= fmads_h($linkError) ?></p>
                <?php endif; ?>
            </dd>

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

    <h2>Automatic top-up</h2>

    <?php if ($autoReloadError !== ''): ?>
        <p class="err"><?= fmads_h($autoReloadError) ?></p>
    <?php endif; ?>

    <div class="card">
        <p>
            Status:
            <?php if ($autoReloadEnabled): ?>
                <span class="badge badge-active">On</span>
                $<?= fmads_h(fmads_dollars($autoReloadAmount)) ?> when the balance is at or below
                $<?= fmads_h(fmads_dollars($lowWalletCents)) ?>.
            <?php else: ?>
                <span class="badge">Off</span>
            <?php endif; ?>
        </p>
        <p>
            Saved card:
            <?php if ($hasSavedCard): ?>
                <strong><?= fmads_h($savedCardBrand !== '' ? ucfirst($savedCardBrand) : 'Card') ?>
                <?= $savedCardLast4 !== '' ? ' ending in ' . fmads_h($savedCardLast4) : '' ?></strong>
            <?php else: ?>
                <span class="note">No saved card</span>
            <?php endif; ?>
        </p>

        <?php if (!$stripeConfigured && !$hasSavedCard): ?>
            <p class="note">Online payments are not enabled yet. The site owner needs to add
                Stripe keys in the FM Ad Server settings page in the Admin Dashboard.</p>
        <?php elseif ($hasSavedCard): ?>
            <form method="post">
                <input type="hidden" name="form" value="auto_reload_save">
                <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

                <label>
                    <input type="checkbox" name="auto_reload_enabled" value="1"
                        <?= $autoReloadEnabled ? 'checked' : '' ?>>
                    Turn on automatic top-up
                </label>

                <label for="auto_reload_amount_save">Top-up amount</label>
                <select id="auto_reload_amount_save" name="amount_cents" required>
                    <?php foreach (ADS_TOPUP_PRESETS_CENTS as $cents): ?>
                        <option value="<?= (int)$cents ?>" <?= (int)$cents === $autoReloadDefault ? 'selected' : '' ?>>
                            $<?= fmads_h(fmads_dollars($cents)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Save automatic top-up</button>
            </form>

            <?php if ($stripeConfigured): ?>
                <form method="post" style="margin-top:0.75rem;">
                    <input type="hidden" name="form" value="auto_reload_setup">
                    <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
                    <input type="hidden" name="amount_cents" value="<?= (int)$autoReloadDefault ?>">
                    <button type="submit">Replace saved card</button>
                    <span class="note" style="display:block;margin-top:6px;">Uses the same top-up amount.</span>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <p class="note">Save a card in Stripe to turn on automatic top-up. The card is
                charged only when the wallet balance is low.</p>
            <form method="post">
                <input type="hidden" name="form" value="auto_reload_setup">
                <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

                <label for="auto_reload_amount_setup">Top-up amount</label>
                <select id="auto_reload_amount_setup" name="amount_cents" required>
                    <?php foreach (ADS_TOPUP_PRESETS_CENTS as $cents): ?>
                        <option value="<?= (int)$cents ?>" <?= (int)$cents === 2500 ? 'selected' : '' ?>>
                            $<?= fmads_h(fmads_dollars($cents)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Save card and turn on automatic top-up</button>
            </form>
        <?php endif; ?>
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
