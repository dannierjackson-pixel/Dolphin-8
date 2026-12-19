<?php
/**
 * Family Market CMS - Client Ad Server
 * Admin: advertiser accounts. Review registered advertisers (website, signup IP,
 * wallet and top-up status) and suspend or reactivate them.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();
$admin = fmads_require_admin($pdo);

$message     = '';
$actionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!fmads_verify_csrf($_POST['csrf'] ?? null))
        fmads_abort(403, 'Invalid request', 'Invalid request token.', $admin);

    $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $action   = (string)($_POST['action'] ?? '');

    if (!$targetId || $targetId < 1 || !in_array($action, array('suspend', 'activate'), true)) {
        $actionError = 'Invalid request.';
    } elseif ((int)$targetId === (int)$admin['id']) {
        $actionError = 'You cannot change your own account status.';
    } else {
        $targetStmt = $pdo->prepare(
            'SELECT id, role FROM `bx_fmadserver_users` WHERE id = :id LIMIT 1'
        );
        $targetStmt->execute(array('id' => $targetId));
        $target = $targetStmt->fetch();

        if (!$target) {
            $actionError = 'That account could not be found.';
        } elseif ($target['role'] !== 'advertiser') {
            $actionError = 'Only advertiser accounts can be changed from this page.';
        } else {
            $newStatus = $action === 'suspend' ? 'suspended' : 'active';

            $update = $pdo->prepare(
                "UPDATE `bx_fmadserver_users`
                 SET status = :status
                 WHERE id = :id AND role = 'advertiser'"
            );
            $update->execute(array(
                'status' => $newStatus,
                'id'     => $targetId,
            ));

            if ($update->rowCount() === 1) {
                $message = $newStatus === 'suspended'
                    ? 'Account suspended.'
                    : 'Account reactivated.';
            } else {
                $message = 'No change was needed — the account already has that status.';
            }
        }
    }
}

$q      = trim((string)($_GET['q'] ?? ''));
$where  = "u.role = 'advertiser'";
$params = array();

if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where .= ' AND (u.display_name LIKE :q_name
                     OR u.email LIKE :q_email
                     OR u.website_url LIKE :q_site)';

    $params = array(
        'q_name'  => $like,
        'q_email' => $like,
        'q_site'  => $like,
    );
}

$sql = "SELECT u.id,
               u.display_name,
               u.email,
               u.status,
               u.website_url,
               u.registration_ip,
               u.created_at,
               COALESCE(w.balance_cents, 0) AS balance_cents,
               COALESCE(w.topup_cents, 0) AS topup_cents,
               w.last_topup_at,
               COALESCE(a.ads_total, 0) AS ads_total,
               COALESCE(a.ads_active, 0) AS ads_active
        FROM `bx_fmadserver_users` AS u
        LEFT JOIN (
            SELECT user_id,
                   SUM(amount_cents) AS balance_cents,
                   SUM(CASE WHEN transaction_type = 'top_up'
                            THEN amount_cents ELSE 0 END) AS topup_cents,
                   MAX(CASE WHEN transaction_type = 'top_up'
                            THEN created_at END) AS last_topup_at
            FROM `bx_fmadserver_wallet_transactions`
            GROUP BY user_id
        ) AS w ON w.user_id = u.id
        LEFT JOIN (
            SELECT owner_user_id,
                   COUNT(*) AS ads_total,
                   SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS ads_active
            FROM `bx_fmadserver_ads`
            GROUP BY owner_user_id
        ) AS a ON a.owner_user_id = u.id
        WHERE {$where}
        ORDER BY u.created_at DESC, u.id DESC";

$listStmt = $pdo->prepare($sql);
$listStmt->execute($params);
$advertisers = $listStmt->fetchAll();

$suspendedCount = 0;
foreach ($advertisers as $row) {
    if ($row['status'] !== 'active')
        $suspendedCount++;
}

$pageTitle  = 'Advertiser accounts';
$activePage = 'admin-users.php';
$pageUser   = $admin;
fmads_page_start();
?>
    <h1>Advertiser accounts</h1>
    <p class="note">Every registered advertiser, with their signup IP, website and current
        wallet / top-up status. Suspend an account to block sign-in and keep its data.</p>

    <?php if ($message !== ''): ?>
        <p class="ok"><?= fmads_h($message) ?></p>
    <?php endif; ?>

    <?php if ($actionError !== ''): ?>
        <p class="err"><?= fmads_h($actionError) ?></p>
    <?php endif; ?>

    <form class="search" method="get" action="<?= fmads_h(BX_DOL_URL_ROOT . 'modules/') ?>">
        <input type="hidden" name="r" value="fmadserver/adminUsers">
        <label for="q" class="note">Search</label>
        <input id="q" type="search" name="q" value="<?= fmads_h($q) ?>"
               placeholder="Name, email, or website">
        <button type="submit">Search</button>
        <?php if ($q !== ''): ?>
            <a class="note" href="<?= fmads_h(fmads_url('adminUsers')) ?>">Clear</a>
        <?php endif; ?>
    </form>

    <p class="note">
        <?= count($advertisers) ?> advertiser<?= count($advertisers) === 1 ? '' : 's' ?>
        <?= $q !== '' ? 'matching “' . fmads_h($q) . '”' : 'registered' ?>
        · <?= $suspendedCount ?> suspended
    </p>

    <?php if (!$advertisers): ?>
        <p>
            <?php if ($q !== ''): ?>
                No advertisers match that search.
            <?php else: ?>
                No advertisers have registered yet.
            <?php endif; ?>
        </p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Advertiser</th>
                    <th>Website</th>
                    <th>Signup IP</th>
                    <th>Signed up</th>
                    <th>Ads</th>
                    <th>Wallet</th>
                    <th>Top-ups</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($advertisers as $row): ?>
                    <?php
                        $isActive     = $row['status'] === 'active';
                        $website      = (string)($row['website_url'] ?? '');
                        $signupIp     = (string)($row['registration_ip'] ?? '');
                        $balanceCents = (int)($row['balance_cents'] ?? 0);
                        $topupCents   = (int)($row['topup_cents'] ?? 0);
                        $lastTopupAt  = (string)($row['last_topup_at'] ?? '');
                        $adsTotal     = (int)($row['ads_total'] ?? 0);
                        $adsActive    = (int)($row['ads_active'] ?? 0);
                    ?>
                    <tr>
                        <td>
                            <a href="<?= fmads_h(fmads_url('adminUser', array('id' => (int)$row['id']))) ?>">
                                <?= fmads_h($row['display_name']) ?>
                            </a>
                            <div class="note"><?= fmads_h($row['email']) ?></div>
                        </td>
                        <td>
                            <?php if ($website !== ''): ?>
                                <a href="<?= fmads_h($website) ?>" target="_blank"
                                   rel="noopener noreferrer"><?= fmads_h($website) ?></a>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($signupIp !== ''): ?>
                                <?= fmads_h($signupIp) ?>
                            <?php else: ?>
                                <span class="muted">not recorded</span>
                            <?php endif; ?>
                        </td>
                        <td class="note"><?= fmads_h($row['created_at']) ?></td>
                        <td class="num">
                            <?= $adsActive ?> active<br>
                            <span class="note"><?= $adsTotal ?> total</span>
                        </td>
                        <td class="num">
                            $<?= fmads_h(fmads_dollars($balanceCents)) ?>
                        </td>
                        <td class="num">
                            $<?= fmads_h(fmads_dollars($topupCents)) ?><br>
                            <span class="note">
                                <?= $lastTopupAt !== '' ? fmads_h($lastTopupAt) : 'never' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $isActive ? 'badge-active' : 'badge-suspended' ?>">
                                <?= $isActive ? 'Active' : 'Suspended' ?>
                            </span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <a href="<?= fmads_h(fmads_url('adminUser', array('id' => (int)$row['id']))) ?>">Details</a>

                                <form method="post" action="<?= fmads_h(fmads_url('adminUsers')) ?>">
                                    <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$row['id'] ?>">
                                    <?php if ($isActive): ?>
                                        <button type="submit" name="action" value="suspend"
                                            onclick="return confirm('Suspend this advertiser? They will be signed out and unable to sign in.');">
                                            Suspend
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" name="action" value="activate">
                                            Reactivate
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
