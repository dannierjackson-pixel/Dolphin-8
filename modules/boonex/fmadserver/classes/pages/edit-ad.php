<?php
/**
 * Family Market CMS - Client Ad Server
 * Advertiser changes one of their ads: name, type, zone, destination, media and
 * alt text. The ad keeps its stats but goes back for review.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user = fmads_require_login($pdo);
$adId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$adId || $adId < 1)
    fmads_abort(400, 'Choose an ad', 'Choose an ad to edit. Open My ads and click Edit next to the ad.', $user);

$stmt = $pdo->prepare(
    'SELECT id, owner_user_id, zone, name, ad_type, destination_url,
            image_path, video_path, duration_seconds, alt_text,
            target_countries, target_regions, status,
            daily_budget_cents, total_budget_cents, expires_at, pause_reason
     FROM `bx_fmadserver_ads`
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute(array('id' => $adId));
$ad = $stmt->fetch();

if (!$ad)
    fmads_abort(404, 'Ad not found', 'Ad not found.', $user);

$isOwner = (int)$ad['owner_user_id'] === (int)$user['id'];

if (!$isOwner) {
    http_response_code(403);
    $pageTitle  = 'Ad cannot be changed';
    $activePage = 'ads.php';
    $pageUser   = $user;
    fmads_page_start();
    ?>
        <h1>Ad cannot be changed</h1>
        <p>Only the owner of this ad can change it. Sign in as that advertiser to edit it.</p>
        <p>You can approve or reject the ad, or delete it.</p>
        <div class="nav">
            <a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">Back to the ad</a>
            <a href="<?= fmads_h(fmads_url('adminAds')) ?>">Review ads</a>
            <a href="<?= fmads_h(fmads_url('ads')) ?>">All ads</a>
        </div>
    <?php
    fmads_page_finish($pageTitle, $activePage, $pageUser);
    exit;
}

$allowedZones = fmads_zones();
$countries  = fmads_countries();
$regions    = fmads_region_options();
$oldType    = in_array((string)$ad['ad_type'], array('image', 'video'), true) ? (string)$ad['ad_type'] : 'image';
$oldImage   = (string)$ad['image_path'];
$oldVideo   = (string)$ad['video_path'];
$oldDuration = max(0, (int)$ad['duration_seconds']);

$error          = '';
$name           = (string)$ad['name'];
$adType         = $oldType;
$zone           = (string)$ad['zone'];
$destinationUrl = (string)$ad['destination_url'];
$altText        = (string)$ad['alt_text'];
$targetCountries = (string)($ad['target_countries'] ?? '');
$targetRegions   = (string)($ad['target_regions'] ?? '');
$dailyBudgetText = (int)$ad['daily_budget_cents'] > 0 ? fmads_dollars($ad['daily_budget_cents']) : '';
$totalBudgetText = (int)$ad['total_budget_cents'] > 0 ? fmads_dollars($ad['total_budget_cents']) : '';
$expiresText = !empty($ad['expires_at']) ? substr((string)$ad['expires_at'], 0, 10) : '';
$hasCurrentImage = ($oldType === 'image' && $oldImage !== '');
$hasCurrentVideo = ($oldType === 'video' && $oldVideo !== '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = trim((string)($_POST['name'] ?? ''));
    $adType         = (string)($_POST['ad_type'] ?? 'image');
    $zone           = (string)($_POST['zone'] ?? '');
    $destinationUrl = trim((string)($_POST['destination_url'] ?? ''));
    $altText        = trim((string)($_POST['alt_text'] ?? ''));
    $targetCountries = fmads_normalize_target_list($_POST['target_countries'] ?? array(), $countries, 500);
    $targetRegions   = fmads_normalize_target_list($_POST['target_regions'] ?? array(), $regions, 1000);
    $dailyBudgetText = trim((string)($_POST['daily_budget'] ?? ''));
    $totalBudgetText = trim((string)($_POST['total_budget'] ?? ''));
    $expiresText = trim((string)($_POST['expires_at'] ?? ''));
    $dailyBudgetCents = fmads_budget_to_cents($dailyBudgetText);
    $totalBudgetCents = fmads_budget_to_cents($totalBudgetText);
    $expiresAt = fmads_expires_date_to_db($expiresText);

    $imageFile  = $_FILES['image'] ?? array();
    $imageSent  = ((int)($imageFile['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_NO_FILE;
    $videoFile  = $_FILES['video'] ?? array();
    $videoSent  = ((int)($videoFile['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_NO_FILE;

    $newImage = null;
    $newVideo = null;
    $newDuration = $oldType === 'video' ? $oldDuration : 0;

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
    } elseif ($adType === 'image') {
        if ($imageSent) {
            $newImage = fmads_store_upload($imageFile, $error);
        } elseif (!$hasCurrentImage) {
            $error = 'Upload a JPEG, PNG, GIF, or WebP image (maximum 2 MB).';
        }
    } else {
        if ($videoSent) {
            $newVideo = fmads_store_video_upload($videoFile, $error);

            if ($newVideo !== null) {
                $duration = fmads_video_duration_seconds($newVideo, $error);

                if ($duration === null) {
                    fmads_delete_image($newVideo);
                    $newVideo = null;
                } else {
                    $newDuration = $duration;
                }
            }
        } elseif (!$hasCurrentVideo) {
            $error = 'Upload an MP4 or WebM video (maximum 25 MB; 1 to 60 seconds).';
        } elseif ($oldType !== 'video') {
            $error = 'Upload an MP4 or WebM video (maximum 25 MB; 1 to 60 seconds).';
        }
    }

    if ($error === '') {
        $finalImage = $adType === 'image'
            ? ($newImage !== null ? $newImage : ($oldType === 'image' ? $oldImage : ''))
            : '';
        $finalVideo = $adType === 'video'
            ? ($newVideo !== null ? $newVideo : ($oldType === 'video' ? $oldVideo : ''))
            : '';
        $finalDuration = $adType === 'video'
            ? ($newVideo !== null ? $newDuration : ($oldType === 'video' ? $oldDuration : 0))
            : 0;

        try {
            $update = $pdo->prepare(
                "UPDATE `bx_fmadserver_ads`
                 SET name = :name,
                     ad_type = :ad_type,
                     zone = :zone,
                     destination_url = :destination_url,
                     image_path = :image_path,
                     video_path = :video_path,
                     duration_seconds = :duration_seconds,
                     alt_text = :alt_text,
                     target_countries = :target_countries,
                     target_regions = :target_regions,
                     daily_budget_cents = :daily_budget,
                     total_budget_cents = :total_budget,
                     expires_at = :expires_at,
                     pause_reason = '',
                     status = 'pending'
                 WHERE id = :id AND owner_user_id = :owner"
            );
            $update->execute(array(
                'name'             => $name,
                'ad_type'          => $adType,
                'zone'             => $zone,
                'destination_url'  => $destinationUrl,
                'image_path'       => $finalImage,
                'video_path'       => $finalVideo,
                'duration_seconds' => $finalDuration,
                'alt_text'         => $altText,
                'target_countries' => $targetCountries,
                'target_regions'   => $targetRegions,
                'daily_budget'     => $dailyBudgetCents,
                'total_budget'     => $totalBudgetCents,
                'expires_at'       => $expiresAt === '' ? null : $expiresAt,
                'id'               => $adId,
                'owner'            => (int)$user['id'],
            ));

            if ($oldImage !== '' && $oldImage !== $finalImage)
                fmads_delete_image($oldImage);
            if ($oldVideo !== '' && $oldVideo !== $finalVideo)
                fmads_delete_image($oldVideo);

            header('Location: ' . fmads_url('ad', array('id' => $adId, 'saved' => 1)));
            exit;
        } catch (Throwable $e) {
            if ($newImage !== null)
                fmads_delete_image($newImage);
            if ($newVideo !== null)
                fmads_delete_image($newVideo);
            error_log('Ad update failed: ' . $e->getMessage());
            $error = 'The ad could not be saved. Please try again.';
        }
    } else {
        if ($newImage !== null)
            fmads_delete_image($newImage);
        if ($newVideo !== null)
            fmads_delete_image($newVideo);
    }
}

$currentImageUrl = $hasCurrentImage ? fmads_image_url($oldImage) : '';
$currentVideoUrl = $hasCurrentVideo ? fmads_upload_url_for($oldVideo) : '';
$formDuration = $oldType === 'video' ? $oldDuration : 0;
$aSelectedCountries = $targetCountries === '' ? array() : explode(',', $targetCountries);
$aSelectedRegions = $targetRegions === '' ? array() : explode(',', $targetRegions);

$pageTitle  = 'Edit ad: ' . (string)$ad['name'];
$activePage = 'ads.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1>Edit ad</h1>
    <p class="note">
        Saving any change sends this ad for review again. It does not show on the site
        until an admin approves it. Its impression and click counts stay the same.
    </p>

    <?php if ($error !== ''): ?>
        <p class="err"><?= fmads_h($error) ?></p>
    <?php endif; ?>

    <h2>Current media</h2>
    <p>
        <?php if ($hasCurrentVideo): ?>
            <video class="ad-preview ad-preview-sm" controls muted playsinline preload="metadata"
                   src="<?= fmads_h($currentVideoUrl) ?>"></video>
            <span class="note">Video, <?= (int)$oldDuration ?> seconds</span>
        <?php elseif ($hasCurrentImage): ?>
            <a href="<?= fmads_h($currentImageUrl) ?>" target="_blank" rel="noopener noreferrer">
                <img class="ad-preview ad-preview-sm" src="<?= fmads_h($currentImageUrl) ?>"
                     alt="<?= fmads_h($ad['alt_text']) ?>">
            </a>
        <?php endif; ?>
    </p>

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
            <?php foreach ($allowedZones as $option): ?>
                <option value="<?= fmads_h($option) ?>"<?= $zone === $option ? ' selected' : '' ?>>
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

        <div id="fm-type-image"<?= $adType === 'video' ? ' style="display:none"' : '' ?>>
            <label for="image"><?= $hasCurrentImage && $oldType === 'image' ? 'Replace the image (optional)' : 'Image (JPEG, PNG, GIF, or WebP; maximum 2 MB)' ?></label>
            <input id="image" type="file" name="image"
                   accept="image/jpeg,image/png,image/gif,image/webp">
            <?php if ($hasCurrentImage && $oldType === 'image'): ?>
                <p class="note">Leave this empty to keep the current image.</p>
            <?php endif; ?>

            <label for="alt_text">Image alt text</label>
            <input id="alt_text" type="text" name="alt_text" maxlength="255"
                   value="<?= fmads_h($altText) ?>">
        </div>

        <div id="fm-type-video"<?= $adType === 'video' ? '' : ' style="display:none"' ?>>
            <label for="video"><?= $hasCurrentVideo && $oldType === 'video' ? 'Replace the video (optional)' : 'Video (MP4 or WebM; maximum 25 MB; 1 to 60 seconds)' ?></label>
            <input id="video" type="file" name="video"
                   accept="video/mp4,video/webm">
            <input id="video_duration" type="hidden" value="<?= $formDuration > 0 ? (int)$formDuration : '' ?>">
            <p id="video_note" class="note">
                <?php if ($hasCurrentVideo && $oldType === 'video'): ?>
                    Current video: <?= (int)$oldDuration ?> seconds. Leave the file empty to keep it, or choose a new file.
                <?php else: ?>
                    Choose a video file. The ad opens with sound off and plays over each 16:9 embedded video.
                <?php endif; ?>
            </p>
        </div>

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

        <button type="submit">Save changes and send for review</button>
    </form>

    <p><a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">Cancel and go back to the ad</a></p>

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
        var hasCurrentImage = <?= ($hasCurrentImage && $oldType === 'image') ? 'true' : 'false' ?>;
        var hasCurrentVideo = <?= ($hasCurrentVideo && $oldType === 'video') ? 'true' : 'false' ?>;
        var existingVideoDuration = <?= (int)$formDuration ?>;

        function selectedType() {
            var checked = form.querySelector('input[name="ad_type"]:checked');
            return checked ? checked.value : 'image';
        }

        function syncType() {
            var isVideo = selectedType() === 'video';
            imageBox.style.display = isVideo ? 'none' : 'block';
            videoBox.style.display = isVideo ? 'block' : 'none';
            imageInput.required = !isVideo && !hasCurrentImage;
            videoInput.required = isVideo && !hasCurrentVideo;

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
            note.textContent = '';
            var file = videoInput.files && videoInput.files[0];

            if (!file) {
                durationInput.value = hasCurrentVideo ? existingVideoDuration : '';
                return;
            }

            durationInput.value = '';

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
                    return;
                }
                if (seconds > 60.05) {
                    note.textContent = 'The video is ' + Math.round(seconds) + ' seconds long. The limit is 60 seconds.';
                    videoInput.value = '';
                    return;
                }
                durationInput.value = Math.max(1, Math.round(seconds));
                note.textContent = 'Video length: ' + durationInput.value + ' seconds.';
            };

            probe.onerror = function () {
                URL.revokeObjectURL(url);
                note.textContent = 'Could not read this video file. Choose an MP4 or WebM file.';
                videoInput.value = '';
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
