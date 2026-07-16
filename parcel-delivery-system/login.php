<?php
require_once __DIR__ . '/config/config.php';

// Already logged in? Skip straight to the right dashboard.
if (isLoggedIn()) {
    redirectTo(currentUserRole() === 'admin' ? 'admin/dashboard.php' : 'rider/dashboard.php');
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST['csrf_token'] ?? '');

    $username = cleanInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errorMessage = 'Please enter both username and password.';
    } else {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errorMessage = 'Invalid username or password.';
            logActivity(null, 'login_failed', 'Failed login attempt for username: ' . $username);
        } elseif ($user['account_status'] !== 'active') {
            $errorMessage = 'This account has been suspended. Contact the administrator.';
        } else {
            // Regenerate the session id on every successful login to prevent fixation.
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            if ($user['role'] === 'rider') {
                $riderStmt = $pdo->prepare('SELECT id FROM riders WHERE user_id = ?');
                $riderStmt->execute([$user['id']]);
                $rider = $riderStmt->fetch();
                $_SESSION['rider_id'] = $rider['id'] ?? null;
            }

            logActivity($user['id'], 'login', 'User logged in');

            redirectTo($user['role'] === 'admin' ? 'admin/dashboard.php' : 'rider/dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In - <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-shell">
    <div class="auth-brand">
        <div class="brand-mark">PT</div>
        <h1><?= e(APP_NAME) ?></h1>
        <p>Parcel &amp; delivery rider control tower.</p>
        <ul class="brand-points">
            <li>Live GPS rider tracking</li>
            <li>Real-time parcel status</li>
            <li>Photo-verified proof of delivery</li>
        </ul>
    </div>

    <div class="auth-card">
        <h2>Sign in to your account</h2>
        <p class="auth-subtitle">Use the credentials issued to you by your administrator.</p>

        <?php if ($errorMessage): ?>
            <div class="alert alert-error"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <p class="auth-hint">Demo accounts &mdash; admin / rider01 / rider02, password: <code>Password123!</code></p>
    </div>
</div>

</body>
</html>
