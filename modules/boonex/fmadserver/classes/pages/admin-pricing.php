<?php
/**
 * Family Market CMS - Client Ad Server
 * Admin: set the ad prices for image ads and video ads.
 *
 * - Price per click.
 * - Price per 1,000 impressions.
 * - Free impressions for each ad (a limit, so free ads do not run forever).
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$admin = fmads_require_admin($pdo);

$pricing = fmads_pricing($pdo);
$error   = '';
$message = ($_GET['saved'] ?? '') === '1' ? 'Prices saved.' : '';

$cpcText      = fmads_dollars($pricing['cpc_cents']);
$cpmText      = fmads_dollars($pricing['cpm_cents']);
$videoCpcText = fmads_dollars($pricing['video_cpc_cents']);
$videoCpmText = fmads_dollars($pricing['video_cpm_cents']);
$freeText     = (string)(int)$pricing['free_impressions'];
$brandDiscountText = (string)(int)$pricing['brand_pro_discount_percent'];
$brandCreditText   = fmads_dollars($pricing['brand_pro_monthly_credit_cents']);
$lowBudgetPercentText = (string)(int)$pricing['low_budget_alert_percent'];
$expiryAlertDaysText  = (string)(int)$pricing['expiry_alert_days'];
$walletLowAlertText   = fmads_dollars($pricing['wallet_low_alert_cents'] ?? 500);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Please reload the page and try again.';
    } else {
        $cpcText      = trim((string)($_POST['cpc'] ?? ''));
        $cpmText      = trim((string)($_POST['cpm'] ?? ''));
        $videoCpcText = trim((string)($_POST['video_cpc'] ?? ''));
        $videoCpmText = trim((string)($_POST['video_cpm'] ?? ''));
        $freeText     = trim((string)($_POST['free_impressions'] ?? ''));
        $brandDiscountText = trim((string)($_POST['brand_pro_discount_percent'] ?? ''));
        $brandCreditText   = trim((string)($_POST['brand_pro_monthly_credit'] ?? ''));
        $lowBudgetPercentText = trim((string)($_POST['low_budget_alert_percent'] ?? ''));
        $expiryAlertDaysText  = trim((string)($_POST['expiry_alert_days'] ?? ''));
        $walletLowAlertText   = trim((string)($_POST['wallet_low_alert'] ?? ''));

        $cpcCents      = fmads_dollars_to_cents($cpcText);
        $cpmCents      = fmads_dollars_to_cents($cpmText);
        $videoCpcCents = fmads_dollars_to_cents($videoCpcText);
        $videoCpmCents = fmads_dollars_to_cents($videoCpmText);
        $freeCount = filter_var(
            $freeText,
            FILTER_VALIDATE_INT,
            array('options' => array('min_range' => 0, 'max_range' => 1000000))
        );
        $brandDiscount = filter_var(
            $brandDiscountText,
            FILTER_VALIDATE_INT,
            array('options' => array('min_range' => 0, 'max_range' => 100))
        );
        $brandCreditCents = fmads_dollars_to_cents($brandCreditText);
        $lowBudgetPercent = filter_var(
            $lowBudgetPercentText,
            FILTER_VALIDATE_INT,
            array('options' => array('min_range' => 0, 'max_range' => 100))
        );
        $expiryAlertDays = filter_var(
            $expiryAlertDaysText,
            FILTER_VALIDATE_INT,
            array('options' => array('min_range' => 0, 'max_range' => 365))
        );
        $walletLowCents = fmads_dollars_to_cents($walletLowAlertText);

        if ($cpcCents === null) {
            $error = 'Enter an image click price from 0.00 to 1000.00.';
        } elseif ($cpmCents === null) {
            $error = 'Enter an image impressions price from 0.00 to 1000.00.';
        } elseif ($videoCpcCents === null) {
            $error = 'Enter a video click price from 0.00 to 1000.00.';
        } elseif ($videoCpmCents === null) {
            $error = 'Enter a video impressions price from 0.00 to 1000.00.';
        } elseif ($freeCount === false) {
            $error = 'Enter a free impression number from 0 to 1000000.';
        } elseif ($brandDiscount === false) {
            $error = 'Enter a Brand Pro discount from 0 to 100.';
        } elseif ($brandCreditCents === null) {
            $error = 'Enter a Brand Pro monthly credit from 0.00 to 1000.00.';
        } elseif ($lowBudgetPercent === false) {
            $error = 'Enter a low budget alert percent from 0 to 100.';
        } elseif ($expiryAlertDays === false) {
            $error = 'Enter an expiry alert days value from 0 to 365.';
        } elseif ($walletLowCents === null) {
            $error = 'Enter a low wallet alert balance from 0.00 to 1000.00.';
        } else {
            try {
                fmads_save_pricing(
                    $pdo,
                    $cpcCents,
                    $cpmCents,
                    (int)$freeCount,
                    $videoCpcCents,
                    $videoCpmCents,
                    (int)$brandDiscount,
                    $brandCreditCents,
                    (int)$lowBudgetPercent,
                    (int)$expiryAlertDays,
                    (int)$walletLowCents
                );

                header('Location: ' . fmads_url('adminPricing', array('saved' => 1)));
                exit;
            } catch (Throwable $e) {
                error_log('Saving ad prices failed: ' . $e->getMessage());
                $error = 'The prices could not be saved. Please try again.';
            }
        }
    }
}

$pageTitle  = 'Ad prices';
$activePage = 'admin-pricing.php';
$pageUser   = $admin;
fmads_page_start();
?>
    <h1>Ad prices</h1>
    <p class="note">
        Set 0.00 to give that part away free. Prices are charged to the advertiser wallet.
        Image ads and video ads have separate prices.
    </p>

    <?php if ($message !== ''): ?>
        <p class="ok"><?= fmads_h($message) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="err"><?= fmads_h($error) ?></p>
    <?php endif; ?>

    <p><strong>Advertisers see this:</strong> <?= fmads_h(fmads_pricing_summary(fmads_pricing($pdo))) ?></p>
    <?php if (fmads_brand_pro_benefit_text(fmads_pricing($pdo)) !== ''): ?>
        <p><strong>Brand Pro:</strong> <?= fmads_h(fmads_brand_pro_benefit_text(fmads_pricing($pdo))) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

        <label for="free_impressions">Free impressions for each ad</label>
        <input id="free_impressions" type="number" name="free_impressions"
               min="0" max="1000000" step="1" required
               value="<?= fmads_h($freeText) ?>">
        <p class="note">After this many views, a paid ad starts to cost money.
            Use a limit so free impressions do not run forever.</p>

        <h2>Image ads</h2>

        <label for="cpm">Price for 1,000 impressions ($)</label>
        <input id="cpm" type="text" name="cpm" inputmode="decimal" required
               value="<?= fmads_h($cpmText) ?>">
        <p class="note">Charged once for every 1,000 views after the free allowance.
            0.00 means impressions are free.</p>

        <label for="cpc">Price for each click ($)</label>
        <input id="cpc" type="text" name="cpc" inputmode="decimal" required
               value="<?= fmads_h($cpcText) ?>">
        <p class="note">0.00 means clicks are free.</p>

        <h2>Video ads</h2>

        <label for="video_cpm">Price for 1,000 impressions ($)</label>
        <input id="video_cpm" type="text" name="video_cpm" inputmode="decimal" required
               value="<?= fmads_h($videoCpmText) ?>">
        <p class="note">Video ads play over 16:9 embedded videos. Their impressions
            can have a different price from image ads.</p>

        <label for="video_cpc">Price for each click ($)</label>
        <input id="video_cpc" type="text" name="video_cpc" inputmode="decimal" required
               value="<?= fmads_h($videoCpcText) ?>">
        <p class="note">0.00 means video clicks are free.</p>

        <h2>Brand Pro benefit</h2>
        <p class="note">Brand Pro members get this benefit on their ad server account.
            The ad server uses the linked site profile first, then falls back to the email on the account.</p>

        <label for="brand_pro_discount_percent">Brand Pro discount (%)</label>
        <input id="brand_pro_discount_percent" type="number" name="brand_pro_discount_percent"
               min="0" max="100" step="1" required
               value="<?= fmads_h($brandDiscountText) ?>">
        <p class="note">Brand Pro members pay this much less for impressions and clicks.
            0 turns off the discount.</p>

        <label for="brand_pro_monthly_credit">Brand Pro monthly free credit ($)</label>
        <input id="brand_pro_monthly_credit" type="text" name="brand_pro_monthly_credit"
               inputmode="decimal" required
               value="<?= fmads_h($brandCreditText) ?>">
        <p class="note">Added to the wallet once each month when the member uses the ad server.
            0.00 turns off the credit.</p>

        <h2>Budget and expiry alerts</h2>
        <p class="note">The ad server checks active ads every 5 minutes. It sends a warning before
            a budget runs out or an end date passes, and then it pauses the ad.</p>

        <label for="low_budget_alert_percent">Low budget alert threshold (%)</label>
        <input id="low_budget_alert_percent" type="number" name="low_budget_alert_percent"
               min="0" max="100" step="1" required
               value="<?= fmads_h($lowBudgetPercentText) ?>">
        <p class="note">Send a low budget warning when less than this percent of the daily
            or total budget is left. 20 means warn at 20% left. 0 turns off low budget alerts.</p>

        <label for="expiry_alert_days">Expiry alert days</label>
        <input id="expiry_alert_days" type="number" name="expiry_alert_days"
               min="0" max="365" step="1" required
               value="<?= fmads_h($expiryAlertDaysText) ?>">
        <p class="note">Send an ending-soon warning this many days before the ad end date.
            0 turns off expiry alerts. Expired ads are still paused.</p>

        <h2>Wallet alerts and automatic top-up</h2>

        <label for="wallet_low_alert">Low wallet balance alert ($)</label>
        <input id="wallet_low_alert" type="text" name="wallet_low_alert" inputmode="decimal" required
               value="<?= fmads_h($walletLowAlertText) ?>">
        <p class="note">Send a warning when a wallet with active ads has this much or less.
            Automatic top-up also runs at this balance. 0.00 turns off low wallet emails;
            automatic top-up then runs only when the balance is $0.00.</p>

        <button type="submit">Save prices</button>
    </form>

    <h2>How the wallet works</h2>
    <p>Each charge is added to the advertiser wallet as a debit. An ad pauses
        when its free impressions are used and the wallet is empty. A top-up or
        automatic reload starts it again.</p>

    <p><a href="<?= fmads_h(fmads_url('adminOverview')) ?>">Back to the admin overview</a></p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
