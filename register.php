<?php
require_once 'auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$old   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'name'     => trim($_POST['name']     ?? ''),
        'username' => trim($_POST['username'] ?? ''),
    ];

    // Password confirmation check
    if (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
        $error = 'Passwords do not match.';
    } else {
        $result = registerUser(
            $_POST['username'] ?? '',
            $_POST['password'] ?? '',
            $_POST['name']     ?? ''
        );

        if ($result === true) {
            header('Location: login.php?registered=1');
            exit();
        } else {
            $error = $result;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Daily Task Planner</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body class="auth-body">

<div class="auth-card">
    <div class="auth-brand">
        <div class="auth-logo">✅</div>
        <h1 class="auth-title">Create Account</h1>
        <p class="auth-sub">Start tracking your daily tasks</p>
    </div>

    <?php if ($error): ?>
        <div class="auth-alert auth-alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php" class="auth-form">
        <div class="auth-field">
            <label class="auth-label" for="name">Full Name</label>
            <input
                class="auth-input"
                type="text"
                id="name"
                name="name"
                placeholder="Your full name"
                value="<?= htmlspecialchars($old['name'] ?? '') ?>"
                required
                autofocus
            >
        </div>
        <div class="auth-field">
            <label class="auth-label" for="username">Username</label>
            <input
                class="auth-input"
                type="text"
                id="username"
                name="username"
                placeholder="Letters, numbers, underscore"
                value="<?= htmlspecialchars($old['username'] ?? '') ?>"
                required
                autocomplete="username"
            >
            <span class="auth-hint">Min. 3 characters. No spaces.</span>
        </div>
        <div class="auth-field">
            <label class="auth-label" for="password">Password</label>
            <input
                class="auth-input"
                type="password"
                id="password"
                name="password"
                placeholder="Min. 6 characters"
                required
                autocomplete="new-password"
            >
        </div>
        <div class="auth-field">
            <label class="auth-label" for="confirm_password">Confirm Password</label>
            <input
                class="auth-input"
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Repeat your password"
                required
                autocomplete="new-password"
            >
        </div>
        <button type="submit" class="auth-btn">Create Account →</button>
    </form>

    <div class="auth-footer">
        Already have an account?
        <a href="login.php" class="auth-link">Sign in</a>
    </div>
</div>

</body>
</html>
