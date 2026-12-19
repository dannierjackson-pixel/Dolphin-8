<?php
/**
 * Family Market CMS - Client Ad Server
 * Create advertiser account.
 *
 * Developer: Dannie Jackson  Copyright 2026 All Rights Reserved
 * Dolphin 8 module integration. Authorized for Dolphin 8.
 */

$pdo = fmads_pdo();

$error = '';
$displayName = '';
$email = '';
$websiteUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $displayName = trim((string)($_POST['display_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $websiteUrl = trim((string)($_POST['website_url'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $token = $_POST['csrf'] ?? null;

    if (!fmads_verify_csrf($token)) {
        $error = 'Please reload the page and try again.';
    } elseif ($displayName === '' || mb_strlen($displayName) > 100) {
        $error = 'Enter a name of up to 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif ($websiteUrl !== '' && filter_var($websiteUrl, FILTER_VALIDATE_URL) === false) {
        $error = 'Enter a valid website URL, including https://.';
    } elseif (strlen($password) < 12) {
        $error = 'Use a password with at least 12 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The passwords do not match.';
    } else {
        $registrationIp = $_SERVER['REMOTE_ADDR'] ?? null;

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO `bx_fmadserver_users`
                    (display_name, email, password_hash, role, website_url, registration_ip)
                 VALUES
                    (:display_name, :email, :password_hash, 'advertiser', :website_url, :registration_ip)"
            );

            $stmt->execute(array(
                'display_name' => $displayName,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'website_url' => $websiteUrl !== '' ? $websiteUrl : null,
                'registration_ip' => $registrationIp,
            ));

            session_regenerate_id(true);
            $_SESSION['fmads_user_id'] = (int)$pdo->lastInsertId();
            unset($_SESSION['fmads_csrf']);

            header('Location: ' . fmads_url('dashboard'));
            exit;
        } catch (PDOException $e) {
            error_log('Registration failed: ' . $e->getMessage());
            $error = 'That account could not be created. The email may already be registered.';
        }
    }
}

$pageTitle  = 'Create account';
$activePage = 'register.php';
$pageUser   = null;
fmads_page_start();
?>
    <h1>Create advertiser account</h1>

    <?php if ($error !== ''): ?>
        <p class="err"><?= fmads_h($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= fmads_h(fmads_csrf_token()) ?>">

        <label>
            Name
            <input type="text" name="display_name" required maxlength="100"
                   autocomplete="name" value="<?= fmads_h($displayName) ?>">
        </label>

        <label>
            Email
            <input type="email" name="email" required autocomplete="email"
                   value="<?= fmads_h($email) ?>">
        </label>

        <label>
            Website URL
            <input type="url" name="website_url" maxlength="2048"
                   placeholder="https://example.com" autocomplete="url"
                   value="<?= fmads_h($websiteUrl) ?>">
        </label>

        <label>
            Password (at least 12 characters)
            <input type="password" name="password" required minlength="12"
                   autocomplete="new-password">
        </label>

        <label>
            Confirm password
            <input type="password" name="confirm_password" required minlength="12"
                   autocomplete="new-password">
        </label>

        <button type="submit">Create account</button>
    </form>

    <p><a href="<?= fmads_h(fmads_url('login')) ?>">Already have an account? Sign in</a></p>
<?php
fmads_page_finish($pageTitle, $activePage, $pageUser);
