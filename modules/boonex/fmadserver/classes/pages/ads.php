<?php
/**
 * Family Market CMS - Client Ad Server
 * Ads list with search. An advertiser sees their own ads; an admin sees every ad
 * and can narrow the list to one advertiser with ?user=ID.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$user     = fmads_require_login($pdo);
$isAdmin  = ($user['role'] ?? '') === 'admin';
$viewerId = (int)$user['id'];

$message = '';

if (($_GET['deleted'] ?? '') === '1')
    $message = 'The ad, its image and its impression / click history were deleted.';

$q      = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$statuses = array('pending', 'active', 'paused', 'rejected');

if (!in_array($status, $statuses, true))
    $status = '';

$ownerFilter = 0;
if ($isAdmin) {
    $ownerFilter = (int)(filter_input(INPUT_GET, 'user', FILTER_VALIDATE_INT) ?: 0);
    if ($ownerFilter < 1)
        $ownerFilter = 0;
}

$ownerRow = null;
if ($ownerFilter > 0) {
    $ownerStmt = $pdo->prepare(
        'SELECT id, display_name, email, status FROM `bx_fmadserver_users` WHERE id = :id LIMIT 1'
    );
    $ownerStmt->execute(array('id' => $ownerFilter));
    $ownerRow = $ownerStmt->fetch();

    if (!$ownerRow)
        fmads_abort(404, 'Account not found', 'Account not found.', $user);
}

$where  = array();
$params = array();

if ($isAdmin) {
    if ($ownerFilter > 0) {
        $where[] = 'a.owner_user_id = :owner';
        $params['owner'] = $ownerFilter;
    }
} else {
    $where[] = 'a.owner_user_id = :me';
    $params['me'] = $viewerId;
}

if ($status !== '') {
    $where[] = 'a.status = :status';
    $params['status'] = $status;
}

if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(a.name LIKE :q_name
                 OR a.destination_url LIKE :q_destination
                 OR u.display_name LIKE :q_owner_name
                 OR u.email LIKE :q_owner_email)';

    $params['q_name']        = $like;
    $params['q_destination'] = $like;
    $params['q_owner_name']  = $like;
    $params['q_owner_email'] = $like;
}

$sqlWhere = $where !== array() ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT a.id,
               a.name,
               a.zone,
               a.status,
               a.pause_reason,
               a.ad_type,
               a.image_path,
               a.video_path,
               a.duration_seconds,
               a.alt_text,
               a.created_at,
               a.updated_at,
               u.id AS owner_id,
               u.display_name,
               u.email,
               COALESCE(SUM(CASE WHEN e.event_type = 'impression' THEN 1 ELSE 0 END), 0)
                   AS impressions,
               COALESCE(SUM(CASE WHEN e.event_type = 'click' THEN 1 ELSE 0 END), 0)
                   AS clicks
        FROM `bx_fmadserver_ads` AS a
        JOIN `bx_fmadserver_users` AS u ON u.id = a.owner_user_id
        LEFT JOIN `bx_fmadserver_ad_events` AS e ON e.ad_id = a.id
        {$sqlWhere}
        GROUP BY a.id, a.name, a.zone, a.status, a.pause_reason, a.ad_type, a.image_path,
                 a.video_path, a.duration_seconds, a.alt_text,
                 a.created_at, a.updated_at, u.id, u.display_name, u.email
        ORDER BY a.created_at DESC, a.id DESC
        LIMIT 200";

$adsStmt = $pdo->prepare($sql);
$adsStmt->execute($params);
$ads = $adsStmt->fetchAll();

$pageTitle  = $isAdmin ? ($ownerRow ? 'Ads: ' . (string)$ownerRow['display_name'] : 'All ads') : 'My ads';
$activePage = 'ads.php';
$pageUser   = $user;
fmads_page_start();
?>
    <h1><?= fmads_h($pageTitle) ?></h1>
    <p class="note">
        <?php if ($ownerRow): ?>
            <?= fmads_h($ownerRow['email']) ?>
            · <a href="<?= fmads_h(fmads_url('adminUser', array('id' => (int)$ownerRow['id']))) ?>">Account details</a>
        <?php else: ?>
            <?= $isAdmin
                ? 'Every ad from every advertiser. Open an ad to see it full size.'
                : 'Open an ad to see it full size, change it, or delete it.' ?>
        <?php endif; ?>
    </p>

    <?php if ($message !== ''): ?>
        <p class="ok"><?= fmads_h($message) ?></p>
    <?php endif; ?>

    <form class="search" method="get" action="<?= fmads_h(BX_DOL_URL_ROOT . 'modules/') ?>">
        <input type="hidden" name="r" value="fmadserver/ads">
        <?php if ($ownerFilter > 0): ?>
            <input type="hidden" name="user" value="<?= $ownerFilter ?>">
        <?php endif; ?>

        <label for="q" class="note">Search</label>
        <input id="q" type="search" name="q" value="<?= fmads_h($q) ?>"
               placeholder="<?= $isAdmin ? 'Ad name, advertiser, email, or URL' : 'Ad name or URL' ?>">

        <label for="status" class="note">Status</label>
        <select id="status" name="status">
            <option value="">Any status</option>
            <?php foreach ($statuses as $option): ?>
                <option value="<?= fmads_h($option) ?>"<?= $status === $option ? ' selected' : '' ?>>
                    <?= fmads_h(ucfirst($option)) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>

        <?php if ($q !== '' || $status !== ''): ?>
            <div style="flex-basis:100%;margin-top:6px;"><a class="note" href="<?= fmads_h(fmads_url('ads', $ownerFilter > 0 ? array('user' => $ownerFilter) : array())) ?>">Clear search</a></div>
        <?php endif; ?>
    </form>

    <p class="note">
        <?= count($ads) ?> ad<?= count($ads) === 1 ? '' : 's' ?>
        <?php if ($q !== ''): ?> matching “<?= fmads_h($q) ?>”<?php endif; ?>
        <?php if ($status !== ''): ?> with status <?= fmads_h($status) ?><?php endif; ?>
        <?php if (count($ads) === 200): ?> (the first 200 — search to narrow it)<?php endif; ?>
    </p>

    <?php if (!$ads): ?>
        <p>
            <?php if ($q !== '' || $status !== ''): ?>
                No ads match that search.
            <?php elseif ($isAdmin): ?>
                No ads have been submitted yet.
            <?php else: ?>
                You haven’t created any ads yet. <a href="<?= fmads_h(fmads_url('createAd')) ?>">Create your first ad</a>.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Media</th>
                    <th>Ad</th>
                    <th>Zone</th>
                    <?php if ($isAdmin && $ownerFilter < 1): ?>
                        <th>Advertiser</th>
                    <?php endif; ?>
                    <th>Status</th>
                    <th>Impressions</th>
                    <th>Clicks</th>
                    <th>Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ads as $ad): ?>
                    <tr>
                        <td class="thumb-cell">
                            <a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">
                                <?php if (($ad['ad_type'] ?? 'image') === 'video'): ?>
                                    <video class="ad-thumb" muted playsinline preload="metadata"
                                           src="<?= fmads_h(fmads_upload_url_for($ad['video_path'])) ?>"></video>
                                <?php else: ?>
                                    <img class="ad-thumb"
                                         src="<?= fmads_h(fmads_image_url($ad['image_path'])) ?>"
                                         alt="<?= fmads_h($ad['alt_text']) ?>">
                                <?php endif; ?>
                            </a>
                        </td>
                        <td>
                            <a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">
                                <?= fmads_h($ad['name']) ?>
                            </a>
                            <?php if (($ad['ad_type'] ?? 'image') === 'video'): ?>
                                <div class="note">Video, <?= (int)$ad['duration_seconds'] ?>s</div>
                            <?php endif; ?>
                        </td>
                        <td><?= fmads_h($ad['zone']) ?></td>
                        <?php if ($isAdmin && $ownerFilter < 1): ?>
                            <td>
                                <a href="<?= fmads_h(fmads_url('adminUser', array('id' => (int)$ad['owner_id']))) ?>">
                                    <?= fmads_h($ad['display_name'] ?: $ad['email']) ?>
                                </a>
                                <div class="note"><?= fmads_h($ad['email']) ?></div>
                            </td>
                        <?php endif; ?>
                        <td class="status-<?= fmads_h($ad['status']) ?>">
                            <?= fmads_h(ucfirst($ad['status'])) ?>
                            <?php if ($ad['status'] === 'paused' && (string)$ad['pause_reason'] !== ''): ?>
                                <div class="note"><?= fmads_h(fmads_pause_reason_short($ad['pause_reason'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= (int)$ad['impressions'] ?></td>
                        <td class="num"><?= (int)$ad['clicks'] ?></td>
                        <td class="note"><?= fmads_h($ad['updated_at']) ?></td>
                        <td>
                            <div class="row-actions">
                                <a href="<?= fmads_h(fmads_url('ad', array('id' => (int)$ad['id']))) ?>">View</a>
                                <?php if ((int)$ad['owner_id'] === $viewerId): ?>
                                    <a href="<?= fmads_h(fmads_url('editAd', array('id' => (int)$ad['id']))) ?>">Edit</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
