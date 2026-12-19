<?php
/**
 * Family Market CMS - Client Ad Server
 * Advertiser wallet top-up via Stripe Checkout (hosted; no card data stored here).
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user = fmads_require_login($pdo);
$balance = fmads_wallet_balance($pdo, (int)$user['id']);
$error = '';
$presets = ADS_TOPUP_PRESETS_CENTS;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Please reload the page and try again.';
    } elseif (!fmads_stripe_configured($pdo)) {
        $error = 'Online payments are not configured yet. Contact the site owner.';
    } else {
        $amountCents = filter_input(INPUT_POST, 'amount_cents', FILTER_VALIDATE_INT);
        if (!$amountCents || !in_array($amountCents, $presets, true)) {
            $error = 'Choose a valid top-up amount.';
        } else {
            try {
                $pdo->beginTransaction();

                $insert = $pdo->prepare(
                    "INSERT INTO `bx_fmadserver_payment_checkouts`
                        (user_id, provider_session_id, amount_cents, currency, status)
                     VALUES
                        (:user_id, :session_id, :amount_cents, :currency, 'pending')"
                );

                $placeholder = 'pending_' . bin2hex(random_bytes(16));
                $insert->execute(array(
                    'user_id' => $user['id'],
                    'session_id' => $placeholder,
                    'amount_cents' => $amountCents,
                    'currency' => ADS_CURRENCY,
                ));
                $checkoutId = (int)$pdo->lastInsertId();

                $successUrl = fmads_url('topUpSuccess') . '&session_id={CHECKOUT_SESSION_ID}';
                $cancelUrl  = fmads_url('topUp', array('canceled' => 1));

                $session = fmads_stripe_request($pdo, 'POST', 'checkout/sessions', array(
                    'mode' => 'payment',
                    'success_url' => $successUrl,
                    'cancel_url'  => $cancelUrl,
                    'customer_email' => $user['email'],
                    'client_reference_id' => (string)$checkoutId,
                    'metadata[checkout_id]' => (string)$checkoutId,
                    'metadata[user_id]' => (string)$user['id'],
                    'line_items[0][price_data][currency]' => strtolower(ADS_CURRENCY),
                    'line_items[0][price_data][unit_amount]' => $amountCents,
                    'line_items[0][price_data][product_data][name]' => 'Ad account credit',
                    'line_items[0][quantity]' => 1,
                ));

                $sessionId = (string)($session['id'] ?? '');
                $checkoutUrl = (string)($session['url'] ?? '');

                if ($sessionId === '' || $checkoutUrl === '')
                    throw new RuntimeException('Stripe did not return a checkout session.');

                $update = $pdo->prepare(
                    'UPDATE `bx_fmadserver_payment_checkouts`
                     SET provider_session_id = :session_id
                     WHERE id = :id'
                );
                $update->execute(array(
                    'session_id' => $sessionId,
                    'id' => $checkoutId,
                ));

                $pdo->commit();

                header('Location: ' . $checkoutUrl, true, 303);
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction())
                    $pdo->rollBack();
                error_log('Top-up checkout failed: ' . $e->getMessage());
                $error = 'Could not start checkout. Please try again later.';
            }
        }
    }
}

$pageTitle  = 'Add funds';
$activePage = 'top-up.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1>Add funds</h1>
    <p class="bal">Current balance:
        <strong>$<?= fmads_h(fmads_dollars($balance)) ?></strong>
        <?= fmads_h(ADS_CURRENCY) ?>
    </p>

    <?php if (isset($_GET['canceled'])): ?>
        <p class="note">Checkout was canceled. No charge was made.</p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="err"><?= fmads_h($error) ?></p>
    <?php endif; ?>

    <?php if (!fmads_stripe_configured($pdo)): ?>
        <p class="note">Online payments are not enabled yet. The site owner needs to
            add Stripe keys in the FM Ad Server settings page in the Admin Dashboard.</p>
    <?php else: ?>
        <p class="note">You will complete payment on Stripe’s secure checkout page.
            Card details are never stored on this server.</p>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

            <fieldset>
                <legend>Choose an amount</legend>
                <?php foreach ($presets as $cents): ?>
                    <label>
                        <input type="radio" name="amount_cents" value="<?= (int)$cents ?>"
                            <?= (int)$cents === 2500 ? 'checked' : '' ?> required>
                        $<?= fmads_h(fmads_dollars($cents)) ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <button type="submit">Continue to secure checkout</button>
        </form>
    <?php endif; ?>

    <p><a href="<?= fmads_h(fmads_url('dashboard')) ?>">Back to dashboard</a></p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
