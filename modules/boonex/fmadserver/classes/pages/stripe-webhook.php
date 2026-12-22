<?php
/**
 * Family Market CMS - Client Ad Server
 * Stripe webhook endpoint. Marks checkouts paid, credits the wallet ledger,
 * saves cards for automatic top-up, and records automatic reload payments.
 *
 * Configure this URL in the Stripe Dashboard:
 *   /modules/?r=fmadserver/stripeWebhook
 * Events to send: checkout.session.completed, payment_intent.succeeded
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();

$payload = file_get_contents('php://input');
if ($payload === false || $payload === '') {
    http_response_code(400);
    exit('Empty payload');
}

$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    $event = fmads_stripe_verify_webhook(
        $payload,
        $sigHeader,
        fmads_stripe_webhook_secret($pdo)
    );
} catch (Throwable $e) {
    error_log('Stripe webhook verify failed: ' . $e->getMessage());
    http_response_code(400);
    exit('Invalid signature');
}

$type = (string)($event['type'] ?? '');

if ($type === 'payment_intent.succeeded') {
    $pi = $event['data']['object'] ?? null;
    if (!is_array($pi)) {
        http_response_code(400);
        exit('Missing payment intent');
    }

    $meta = isset($pi['metadata']) && is_array($pi['metadata']) ? $pi['metadata'] : array();
    if ((string)($meta['auto_reload'] ?? '') !== '1') {
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(array('received' => true, 'ignored' => $type));
        exit;
    }

    try {
        $attemptKey = (string)($meta['attempt_key'] ?? '');
        $userId = (int)($meta['user_id'] ?? 0);
        $piId = (string)($pi['id'] ?? '');
        $amount = (int)($pi['amount_received'] ?? $pi['amount'] ?? 0);
        $currency = strtoupper((string)($pi['currency'] ?? ADS_CURRENCY));

        if ($attemptKey !== '' && $userId > 0 && $piId !== '' && $amount > 0)
            fmads_auto_reload_complete($pdo, $attemptKey, $userId, $amount, $currency, $piId);
    } catch (Throwable $e) {
        error_log('Stripe auto-reload webhook failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Processing error');
    }

    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(array('received' => true));
    exit;
}

if ($type !== 'checkout.session.completed') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(array('received' => true, 'ignored' => $type));
    exit;
}

$session = $event['data']['object'] ?? null;
if (!is_array($session)) {
    http_response_code(400);
    exit('Missing session');
}

$sessionId = (string)($session['id'] ?? '');
$mode = (string)($session['mode'] ?? 'payment');

// Checkout in setup mode saves a card for automatic top-up.
if ($mode === 'setup') {
    $userId = (int)($session['metadata']['user_id'] ?? 0);
    $status = (string)($session['status'] ?? '');

    if ($userId <= 0 || $sessionId === '' || ($status !== '' && $status !== 'complete')) {
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(array('received' => true, 'note' => 'setup not complete'));
        exit;
    }

    try {
        $setupIntentId = (string)($session['setup_intent'] ?? '');
        if ($setupIntentId === '')
            throw new RuntimeException('Missing setup intent.');

        $si = fmads_stripe_request($pdo, 'GET', 'setup_intents/' . rawurlencode($setupIntentId));
        $paymentMethodId = (string)($si['payment_method'] ?? '');
        $customerId = (string)($si['customer'] ?? ($session['customer'] ?? ''));
        if ($paymentMethodId === '')
            throw new RuntimeException('The setup did not return a payment method.');

        $brand = '';
        $last4 = '';
        try {
            $pm = fmads_stripe_request($pdo, 'GET', 'payment_methods/' . rawurlencode($paymentMethodId));
            $brand = (string)($pm['card']['brand'] ?? '');
            $last4 = (string)($pm['card']['last4'] ?? '');
        } catch (Throwable $e) {
            error_log('Stripe payment method lookup failed: ' . $e->getMessage());
        }

        $amount = (int)($session['metadata']['auto_reload_amount_cents'] ?? 0);
        $amountValid = in_array($amount, ADS_TOPUP_PRESETS_CENTS, true);

        if ($customerId !== '') {
            $upd = $pdo->prepare(
                'UPDATE `bx_fmadserver_users`
                 SET stripe_customer_id = :customer,
                     stripe_payment_method_id = :pm,
                     stripe_payment_method_brand = :brand,
                     stripe_payment_method_last4 = :last4
                 WHERE id = :id'
            );
            $upd->execute(array(
                'customer' => $customerId,
                'pm' => $paymentMethodId,
                'brand' => mb_substr($brand, 0, 32),
                'last4' => mb_substr($last4, 0, 4),
                'id' => $userId,
            ));
        } else {
            $upd = $pdo->prepare(
                'UPDATE `bx_fmadserver_users`
                 SET stripe_payment_method_id = :pm,
                     stripe_payment_method_brand = :brand,
                     stripe_payment_method_last4 = :last4
                 WHERE id = :id'
            );
            $upd->execute(array(
                'pm' => $paymentMethodId,
                'brand' => mb_substr($brand, 0, 32),
                'last4' => mb_substr($last4, 0, 4),
                'id' => $userId,
            ));
        }

        if ($amountValid) {
            $upd = $pdo->prepare(
                'UPDATE `bx_fmadserver_users`
                 SET auto_reload_amount_cents = :amount, auto_reload_enabled = 1
                 WHERE id = :id'
            );
            $upd->execute(array('amount' => $amount, 'id' => $userId));
        }
    } catch (Throwable $e) {
        error_log('Stripe setup webhook failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Processing error');
    }

    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(array('received' => true));
    exit;
}

$paymentStatus = (string)($session['payment_status'] ?? '');
$checkoutIdMeta = (string)($session['metadata']['checkout_id'] ?? $session['client_reference_id'] ?? '');
$amountTotal = (int)($session['amount_total'] ?? 0);
$currency = strtoupper((string)($session['currency'] ?? ADS_CURRENCY));

if ($sessionId === '' || $paymentStatus !== 'paid') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(array('received' => true, 'note' => 'not paid yet'));
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT id, user_id, amount_cents, status
         FROM `bx_fmadserver_payment_checkouts`
         WHERE provider_session_id = :session_id
         LIMIT 1
         FOR UPDATE"
    );
    $stmt->execute(array('session_id' => $sessionId));
    $checkout = $stmt->fetch();

    if (!$checkout && $checkoutIdMeta !== '' && ctype_digit($checkoutIdMeta)) {
        $stmt = $pdo->prepare(
            "SELECT id, user_id, amount_cents, status
             FROM `bx_fmadserver_payment_checkouts`
             WHERE id = :id
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->execute(array('id' => (int)$checkoutIdMeta));
        $checkout = $stmt->fetch();
    }

    if (!$checkout) {
        $pdo->rollBack();
        error_log('Stripe webhook: unknown checkout session ' . $sessionId);
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(array('received' => true, 'note' => 'unknown checkout'));
        exit;
    }

    if ($checkout['status'] === 'paid') {
        $pdo->commit();
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(array('received' => true, 'note' => 'already paid'));
        exit;
    }

    $creditCents = (int)$checkout['amount_cents'];
    if ($creditCents <= 0 && $amountTotal > 0)
        $creditCents = $amountTotal;

    $upd = $pdo->prepare(
        "UPDATE `bx_fmadserver_payment_checkouts`
         SET status = 'paid',
             paid_at = NOW(),
             provider_session_id = :session_id
         WHERE id = :id AND status = 'pending'"
    );
    $upd->execute(array(
        'session_id' => $sessionId,
        'id' => $checkout['id'],
    ));

    if ($upd->rowCount() === 1 && $creditCents > 0) {
        $ledger = $pdo->prepare(
            "INSERT INTO `bx_fmadserver_wallet_transactions`
                (user_id, amount_cents, currency, transaction_type,
                 provider_reference, description)
             VALUES
                (:user_id, :amount_cents, :currency, 'top_up',
                 :provider_reference, :description)"
        );
        $ledger->execute(array(
            'user_id' => $checkout['user_id'],
            'amount_cents' => $creditCents,
            'currency' => $currency !== '' ? $currency : ADS_CURRENCY,
            'provider_reference' => $sessionId,
            'description' => 'Stripe top-up',
        ));
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction())
        $pdo->rollBack();
    error_log('Stripe webhook processing failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Processing error');
}

http_response_code(200);
header('Content-Type: application/json');
echo json_encode(array('received' => true));
