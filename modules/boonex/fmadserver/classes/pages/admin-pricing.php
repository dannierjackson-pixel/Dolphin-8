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
                    $brandCreditCents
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
            The ad server finds the member by the email on the account.</p>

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

        <button type="submit">Save prices</button>
    </form>

    <h2>How the wallet works</h2>
    <p>Each charge is added to the advertiser wallet as a debit. An ad stops
        showing when its free impressions are used and the wallet is empty.
        A top-up makes it show again.</p>

    <p><a href="<?= fmads_h(fmads_url('adminOverview')) ?>">Back to the admin overview</a></p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
