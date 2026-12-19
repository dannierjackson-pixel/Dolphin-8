<?php
/**
 * Family Market CMS - Client Ad Server
 * Sign in to the ad server.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $token = $_POST['csrf'] ?? null;

    if (!fmads_verify_csrf($token)) {
        $error = 'Please reload the page and try again.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, password_hash, status
             FROM `bx_fmadserver_users` WHERE email = :email LIMIT 1'
        );
        $stmt->execute(array('email' => $email));
        $user = $stmt->fetch();

        if (
            $user
            && $user['status'] === 'active'
            && password_verify($password, $user['password_hash'])
        ) {
            session_regenerate_id(true);
            $_SESSION['fmads_user_id'] = (int)$user['id'];
            unset($_SESSION['fmads_csrf']);

            header('Location: ' . fmads_url('dashboard'));
            exit;
        }

        $error = 'Email or password is incorrect.';
    }
}

$pageTitle  = 'Sign in';
$activePage = 'login.php';
$pageUser   = null;
fmads_page_start();
?>
    <h1>Sign in</h1>

    <?php if ($error !== ''): ?>
        <p class="err"><?= fmads_h($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf"
               value="<?= fmads_h(fmads_csrf_token()) ?>">

        <label>
            Email
            <input type="email" name="email" required autocomplete="email"
                   value="<?= fmads_h($email) ?>">
        </label>

        <label>
            Password
            <input type="password" name="password" required autocomplete="current-password">
        </label>

        <button type="submit">Sign in</button>
    </form>

    <p><a href="<?= fmads_h(fmads_url('register')) ?>">Create an account</a></p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
