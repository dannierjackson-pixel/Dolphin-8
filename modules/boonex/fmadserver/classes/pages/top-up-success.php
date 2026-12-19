<?php
/**
 * Family Market CMS - Client Ad Server
 * Landing page after Stripe Checkout success.
 * Wallet credit is applied by the webhook; this page only confirms status.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user = fmads_require_login($pdo);
$sessionId = trim((string)($_GET['session_id'] ?? ''));
$statusNote = 'If you just paid, your balance should update within a few seconds.';
$paid = false;

if ($sessionId !== '') {
    $stmt = $pdo->prepare(
        "SELECT status, amount_cents
         FROM `bx_fmadserver_payment_checkouts`
         WHERE provider_session_id = :session_id
           AND user_id = :user_id
         LIMIT 1"
    );
    $stmt->execute(array(
        'session_id' => $sessionId,
        'user_id' => $user['id'],
    ));
    $row = $stmt->fetch();
    if ($row && $row['status'] === 'paid') {
        $paid = true;
        $statusNote = 'Payment received. $'
            . fmads_dollars($row['amount_cents'])
            . ' was added to your wallet.';
    } elseif ($row) {
        $statusNote = 'Payment is still being confirmed. Refresh this page in a moment, '
            . 'or return to the dashboard shortly.';
    }
}

$balance = fmads_wallet_balance($pdo, (int)$user['id']);

$pageTitle  = 'Top-up status';
$activePage = 'top-up-success.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1>Top-up status</h1>

    <p class="<?= $paid ? 'ok' : 'wait' ?>"><?= fmads_h($statusNote) ?></p>
    <p>Current balance: <strong>$<?= fmads_h(fmads_dollars($balance)) ?></strong>
        <?= fmads_h(ADS_CURRENCY) ?></p>

    <p>
        <a href="<?= fmads_h(fmads_url('dashboard')) ?>">Back to dashboard</a>
        ·
        <a href="<?= fmads_h(fmads_url('topUp')) ?>">Add more funds</a>
    </p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
