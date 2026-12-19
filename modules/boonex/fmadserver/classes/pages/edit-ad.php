<?php
/**
 * Family Market CMS - Client Ad Server
 * Advertiser changes one of their ads: name, zone, destination, alt text and,
 * if they choose, the image. The ad keeps its stats but goes back for review.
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
    'SELECT id, owner_user_id, zone, name, destination_url, image_path, alt_text, status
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

$error          = '';
$name           = (string)$ad['name'];
$zone           = (string)$ad['zone'];
$destinationUrl = (string)$ad['destination_url'];
$altText        = (string)$ad['alt_text'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = trim((string)($_POST['name'] ?? ''));
    $zone           = (string)($_POST['zone'] ?? '');
    $destinationUrl = trim((string)($_POST['destination_url'] ?? ''));
    $altText        = trim((string)($_POST['alt_text'] ?? ''));

    $file         = $_FILES['image'] ?? array();
    $fileError    = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    $fileSent     = $fileError !== UPLOAD_ERR_NO_FILE;
    $newImagePath = null;

    if (!fmads_verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Please reload the page and try again.';
    } elseif ($name === '' || strlen($name) > 160) {
        $error = 'Enter an ad name of 1–160 characters.';
    } elseif (!in_array($zone, $allowedZones, true)) {
        $error = 'Choose a valid ad zone.';
    } elseif (!fmads_is_http_url($destinationUrl)) {
        $error = 'Enter a valid http or https destination URL (up to 2048 characters).';
    } elseif (strlen($altText) > 255) {
        $error = 'Alt text must be 255 characters or fewer.';
    } elseif ($fileSent) {
        $newImagePath = fmads_store_upload($file, $error);
    }

    if ($error === '') {
        try {
            $sql = "UPDATE `bx_fmadserver_ads`
                    SET name = :name,
                        zone = :zone,
                        destination_url = :destination_url,
                        alt_text = :alt_text,
                        status = 'pending'";

            $params = array(
                'name'            => $name,
                'zone'            => $zone,
                'destination_url' => $destinationUrl,
                'alt_text'        => $altText,
                'id'              => $adId,
                'owner'           => (int)$user['id'],
            );

            if ($newImagePath !== null) {
                $sql .= ', image_path = :image_path';
                $params['image_path'] = $newImagePath;
            }

            $sql .= ' WHERE id = :id AND owner_user_id = :owner';

            $update = $pdo->prepare($sql);
            $update->execute($params);

            if ($newImagePath !== null)
                fmads_delete_image((string)$ad['image_path']);

            header('Location: ' . fmads_url('ad', array('id' => $adId, 'saved' => 1)));
            exit;
        } catch (Throwable $e) {
            if ($newImagePath !== null)
                fmads_delete_image($newImagePath);
            error_log('Ad update failed: ' . $e->getMessage());
            $error = 'The ad could not be saved. Please try again.';
        }
    }
}

$currentImageUrl = fmads_image_url($ad['image_path']);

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

    <h2>Current image</h2>
    <p>
        <a href="<?= fmads_h($currentImageUrl) ?>" target="_blank" rel="noopener noreferrer">
            <img class="ad-preview ad-preview-sm" src="<?= fmads_h($currentImageUrl) ?>"
                 alt="<?= fmads_h($ad['alt_text']) ?>">
        </a>
    </p>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int)ADS_MAX_UPLOAD_BYTES ?>">

        <label for="name">Ad name</label>
        <input id="name" type="text" name="name" maxlength="160" required
               value="<?= fmads_h($name) ?>">

        <label for="zone">Zone</label>
        <select id="zone" name="zone" required>
            <?php foreach ($allowedZones as $option): ?>
                <option value="<?= fmads_h($option) ?>"<?= $zone === $option ? ' selected' : '' ?>>
                    <?= fmads_h($option) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="destination_url">Destination URL</label>
        <input id="destination_url" type="url" name="destination_url" maxlength="2048"
               placeholder="https://example.com/" required
               value="<?= fmads_h($destinationUrl) ?>">

        <label for="image">Replace the image (optional)</label>
        <input id="image" type="file" name="image"
               accept="image/jpeg,image/png,image/gif,image/webp">
        <p class="note">Leave this empty to keep the current image. JPEG, PNG, GIF or WebP.
            Maximum 2 MB.</p>

        <label for="alt_text">Image alt text</label>
        <input id="alt_text" type="text" name="alt_text" maxlength="255"
               value="<?= fmads_h($altText) ?>">

        <button type="submit">Save changes and send for review</button>
    </form>

    <p><a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">Cancel and go back to the ad</a></p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
