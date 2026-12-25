<?php
/**
 * Family Market CMS - Client Ad Server
 * Advertiser submits a new ad (image or video + destination) for review.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user = fmads_require_login($pdo);

$allowedZones = fmads_zones();
$imageZones = array_values(array_filter($allowedZones, function ($z) { return $z !== 'video'; }));
$countries = fmads_countries();
$regions = fmads_region_options();
$pricing = fmads_pricing($pdo);
$isBrandPro = fmads_is_brand_pro_user($pdo, $user);
$brandProText = fmads_brand_pro_benefit_text($pricing, $isBrandPro);

$error = '';
$name = '';
$adType = 'image';
$zone = '';
$destinationUrl = '';
$altText = '';
$dailyBudgetText = '';
$totalBudgetText = '';
$expiresText = '';
$targetCountries = '';
$targetRegions = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $adType = (string)($_POST['ad_type'] ?? 'image');
    $zone = (string)($_POST['zone'] ?? '');
    $destinationUrl = trim((string)($_POST['destination_url'] ?? ''));
    $altText = trim((string)($_POST['alt_text'] ?? ''));
    $targetCountries = fmads_normalize_target_list($_POST['target_countries'] ?? array(), $countries, 500);
    $targetRegions = fmads_normalize_target_list($_POST['target_regions'] ?? array(), $regions, 1000);
    $dailyBudgetText = trim((string)($_POST['daily_budget'] ?? ''));
    $totalBudgetText = trim((string)($_POST['total_budget'] ?? ''));
    $expiresText = trim((string)($_POST['expires_at'] ?? ''));
    $dailyBudgetCents = fmads_budget_to_cents($dailyBudgetText);
    $totalBudgetCents = fmads_budget_to_cents($totalBudgetText);
    $expiresAt = fmads_expires_date_to_db($expiresText);

    if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Please reload the page and try again.';
    } elseif (!in_array($adType, array('image', 'video'), true)) {
        $error = 'Choose an ad type.';
    } elseif ($name === '' || strlen($name) > 160) {
        $error = 'Enter an ad name of 1–160 characters.';
    } elseif (!in_array($zone, $allowedZones, true) || ($adType === 'video') !== ($zone === 'video')) {
        $error = $adType === 'video'
            ? 'Video ads play over embedded videos, so their zone must be video.'
            : 'Choose a valid ad zone.';
    } elseif (!fmads_is_http_url($destinationUrl)) {
        $error = 'Enter a valid http or https destination URL (up to 2048 characters).';
    } elseif (strlen($altText) > 255) {
        $error = 'Alt text must be 255 characters or fewer.';
    } elseif ($dailyBudgetCents === null) {
        $error = 'Enter a daily budget from 0.00 to 1000000.00, or leave it blank.';
    } elseif ($totalBudgetCents === null) {
        $error = 'Enter a total budget from 0.00 to 1000000.00, or leave it blank.';
    } elseif ($expiresAt === null) {
        $error = 'Enter today or a future end date, or leave it blank.';
    } elseif ($adType === 'video') {
        $dbVideoPath = fmads_store_video_upload($_FILES['video'] ?? array(), $error);

        if ($dbVideoPath !== null) {
            $duration = fmads_video_duration_seconds($dbVideoPath, $error);

            if ($duration === null) {
                fmads_delete_image($dbVideoPath);
            } else {
                try {
                    $stmt = $pdo->prepare(
                        "INSERT INTO `bx_fmadserver_ads`
                            (owner_user_id, zone, name, ad_type, destination_url,
                             image_path, video_path, duration_seconds, alt_text,
                             target_countries, target_regions,
                             daily_budget_cents, total_budget_cents, expires_at, status)
                         VALUES
                            (:owner_id, :zone, :name, 'video', :destination_url,
                             '', :video_path, :duration_seconds, :alt_text,
                             :target_countries, :target_regions,
                             :daily_budget, :total_budget, :expires_at, 'pending')"
                    );
                    $stmt->execute(array(
                        'owner_id' => $user['id'],
                        'zone' => $zone,
                        'name' => $name,
                        'destination_url' => $destinationUrl,
                        'video_path' => $dbVideoPath,
                        'duration_seconds' => (int)$duration,
                        'alt_text' => $altText,
                        'target_countries' => $targetCountries,
                        'target_regions' => $targetRegions,
                        'daily_budget' => $dailyBudgetCents,
                        'total_budget' => $totalBudgetCents,
                        'expires_at' => $expiresAt === '' ? null : $expiresAt,
                    ));

                    header('Location: ' . fmads_url('dashboard'));
                    exit;
                } catch (Throwable $e) {
                    fmads_delete_image($dbVideoPath);
                    error_log('Ad creation failed: ' . $e->getMessage());
                    $error = 'The ad could not be saved. Please try again.';
                }
            }
        }
    } else {
        $dbImagePath = fmads_store_upload($_FILES['image'] ?? array(), $error);

        if ($dbImagePath !== null) {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO `bx_fmadserver_ads`
                        (owner_user_id, zone, name, ad_type, destination_url,
                         image_path, video_path, duration_seconds, alt_text,
                         target_countries, target_regions,
                         daily_budget_cents, total_budget_cents, expires_at, status)
                     VALUES
                        (:owner_id, :zone, :name, 'image', :destination_url,
                         :image_path, '', 0, :alt_text,
                         :target_countries, :target_regions,
                         :daily_budget, :total_budget, :expires_at, 'pending')"
                );
                $stmt->execute(array(
                    'owner_id' => $user['id'],
                    'zone' => $zone,
                    'name' => $name,
                    'destination_url' => $destinationUrl,
                    'image_path' => $dbImagePath,
                    'alt_text' => $altText,
                    'target_countries' => $targetCountries,
                    'target_regions' => $targetRegions,
                    'daily_budget' => $dailyBudgetCents,
                    'total_budget' => $totalBudgetCents,
                    'expires_at' => $expiresAt === '' ? null : $expiresAt,
                ));

                header('Location: ' . fmads_url('dashboard'));
                exit;
            } catch (Throwable $e) {
                fmads_delete_image($dbImagePath);
                error_log('Ad creation failed: ' . $e->getMessage());
                $error = 'The ad could not be saved. Please try again.';
            }
        }
    }
}

$aSelectedCountries = $targetCountries === '' ? array() : explode(',', $targetCountries);
$aSelectedRegions = $targetRegions === '' ? array() : explode(',', $targetRegions);

$pageTitle  = 'Create an ad';
$activePage = 'create-ad.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1>Create an ad</h1>
    <p class="note"><?= fmads_h(fmads_pricing_summary($pricing, $isBrandPro)) ?></p>
    <?php if ($brandProText !== '' && !$isBrandPro): ?>
        <p class="note"><?= fmads_h($brandProText) ?>
            <a href="<?= fmads_h(fmads_brand_pro_link()) ?>">See Brand Pro membership</a>.</p>
    <?php elseif ($brandProText !== ''): ?>
        <p class="ok"><?= fmads_h($brandProText) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="err"><?= fmads_h($error) ?></p>
    <?php endif; ?>

    <form id="fm-ad-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

        <fieldset>
            <legend>Ad type</legend>
            <label><input type="radio" name="ad_type" value="image"
                <?= $adType !== 'video' ? 'checked' : '' ?>> Image ad (standard zone ad)</label>
            <label><input type="radio" name="ad_type" value="video"
                <?= $adType === 'video' ? 'checked' : '' ?>> Video ad (plays over 16:9 embedded videos, up to 1 minute)</label>
        </fieldset>

        <label for="name">Ad name</label>
        <input id="name" type="text" name="name" maxlength="160" required
               value="<?= fmads_h($name) ?>">

        <label for="zone">Zone</label>
        <select id="zone" name="zone" required>
            <option value="">Choose a zone</option>
            <?php foreach ($allowedZones as $option): ?>
                <option value="<?= fmads_h($option) ?>"
                    <?= $zone === $option ? 'selected' : '' ?>>
                    <?= fmads_h($option) ?><?= $option === 'video' ? ' (embedded videos)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="destination_url">Destination URL</label>
        <input id="destination_url" type="url" name="destination_url" maxlength="2048"
               placeholder="https://example.com/" required
               value="<?= fmads_h($destinationUrl) ?>">

        <fieldset>
            <legend>Location targeting (optional)</legend>
            <label for="target_countries">Target countries</label>
            <select id="target_countries" name="target_countries[]" multiple size="8">
                <?php foreach ($countries as $sCode => $sName): ?>
                    <option value="<?= fmads_h($sCode) ?>"<?= in_array($sCode, $aSelectedCountries, true) ? ' selected' : '' ?>><?= fmads_h($sName . ' (' . $sCode . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <p class="note">Select one or more countries. Leave this list empty to show the ad in all countries.</p>

            <label for="target_regions">Target regions (optional)</label>
            <select id="target_regions" name="target_regions[]" multiple size="8">
                <?php foreach ($regions as $sKey => $sLabel): ?>
                    <option value="<?= fmads_h($sKey) ?>"<?= in_array($sKey, $aSelectedRegions, true) ? ' selected' : '' ?>><?= fmads_h($sLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="note">Select US states or Canadian provinces. Countries and regions are added together: the ad shows when the visitor matches a selected country or region. Leave both lists empty to show the ad everywhere.</p>
        </fieldset>

        <label for="daily_budget">Daily budget in <?= fmads_h(ADS_CURRENCY) ?> (optional)</label>
        <input id="daily_budget" type="text" name="daily_budget" inputmode="decimal"
               placeholder="No limit" value="<?= fmads_h($dailyBudgetText) ?>">
        <p class="note">The ad stops for the rest of the day when spending reaches this amount.
            Leave it blank for no limit.</p>

        <label for="total_budget">Total budget in <?= fmads_h(ADS_CURRENCY) ?> (optional)</label>
        <input id="total_budget" type="text" name="total_budget" inputmode="decimal"
               placeholder="No limit" value="<?= fmads_h($totalBudgetText) ?>">
        <p class="note">The ad stops when total spending reaches this amount.
            Leave it blank for no limit.</p>

        <label for="expires_at">End date (optional)</label>
        <input id="expires_at" type="date" name="expires_at" min="<?= date('Y-m-d') ?>"
               value="<?= fmads_h($expiresText) ?>">
        <p class="note">The ad pauses after this date. Leave it blank for no end date.</p>

        <div id="fm-type-image"<?= $adType === 'video' ? ' style="display:none"' : '' ?>>
            <label for="image">Image (JPEG, PNG, GIF, or WebP; maximum 2 MB)</label>
            <input id="image" type="file" name="image"
                   accept="image/jpeg,image/png,image/gif,image/webp" required>

            <label for="alt_text">Image alt text</label>
            <input id="alt_text" type="text" name="alt_text" maxlength="255"
                   value="<?= fmads_h($altText) ?>">
        </div>

        <div id="fm-type-video"<?= $adType === 'video' ? '' : ' style="display:none"' ?>>
            <label for="video">Video (MP4 or WebM; maximum 25 MB; 1 to 60 seconds)</label>
            <input id="video" type="file" name="video"
                   accept="video/mp4,video/webm">
            <input id="video_duration" type="hidden" value="">
            <p id="video_note" class="note">Choose a video file. The ad opens with sound off and plays over each 16:9 embedded video.</p>
        </div>

        <button type="submit">Submit ad for review</button>
    </form>

    <p><a href="<?= fmads_h(fmads_url('dashboard')) ?>">Back to dashboard</a></p>

    <script>
    (function () {
        var form = document.getElementById('fm-ad-form');
        var imageBox = document.getElementById('fm-type-image');
        var videoBox = document.getElementById('fm-type-video');
        var imageInput = document.getElementById('image');
        var videoInput = document.getElementById('video');
        var durationInput = document.getElementById('video_duration');
        var note = document.getElementById('video_note');
        var zone = document.getElementById('zone');
        var maxBytes = <?= (int)ADS_MAX_VIDEO_UPLOAD_BYTES ?>;

        function selectedType() {
            var checked = form.querySelector('input[name="ad_type"]:checked');
            return checked ? checked.value : 'image';
        }

        function syncType() {
            var isVideo = selectedType() === 'video';
            imageBox.style.display = isVideo ? 'none' : 'block';
            videoBox.style.display = isVideo ? 'block' : 'none';
            imageInput.required = !isVideo;
            videoInput.required = isVideo;

            for (var i = 0; i < zone.options.length; i++) {
                var opt = zone.options[i];
                if (!opt.value) continue;
                var hide = isVideo ? opt.value !== 'video' : opt.value === 'video';
                opt.hidden = hide;
                opt.disabled = hide;
            }

            if (isVideo)
                zone.value = 'video';
            else if (zone.value === 'video')
                zone.value = '';
        }

        Array.prototype.forEach.call(form.querySelectorAll('input[name="ad_type"]'), function (radio) {
            radio.addEventListener('change', syncType);
        });

        videoInput.addEventListener('change', function () {
            durationInput.value = '';
            note.textContent = '';
            var file = videoInput.files && videoInput.files[0];
            if (!file) return;

            if (file.size > maxBytes) {
                note.textContent = 'The video is larger than 25 MB. Choose a smaller file.';
                videoInput.value = '';
                return;
            }

            note.textContent = 'Reading video length…';
            var probe = document.createElement('video');
            probe.preload = 'metadata';
            var url = URL.createObjectURL(file);

            probe.onloadedmetadata = function () {
                var seconds = probe.duration;
                URL.revokeObjectURL(url);
                if (!isFinite(seconds) || seconds <= 0) {
                    note.textContent = 'Could not read the video length. Try an MP4 file.';
                    videoInput.value = '';
                    durationInput.value = '';
                    return;
                }
                if (seconds > 60.05) {
                    note.textContent = 'The video is ' + Math.round(seconds) + ' seconds long. The limit is 60 seconds.';
                    videoInput.value = '';
                    durationInput.value = '';
                    return;
                }
                durationInput.value = Math.max(1, Math.round(seconds));
                note.textContent = 'Video length: ' + durationInput.value + ' seconds.';
            };

            probe.onerror = function () {
                URL.revokeObjectURL(url);
                note.textContent = 'Could not read this video file. Choose an MP4 or WebM file.';
                videoInput.value = '';
                durationInput.value = '';
            };

            probe.src = url;
        });

        form.addEventListener('submit', function (e) {
            if (selectedType() === 'video' && !durationInput.value) {
                e.preventDefault();
                note.textContent = 'Choose a valid MP4 or WebM video that is 1 to 60 seconds long.';
                return;
            }
        });

        syncType();
    })();
    </script>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
