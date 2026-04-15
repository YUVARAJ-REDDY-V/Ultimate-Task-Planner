<?php
require_once 'auth.php';

// Already logged in → go to dashboard
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = loginUser($_POST['username'] ?? '', $_POST['password'] ?? '');
    if (is_array($result)) {
        setSession($result);
        header('Location: index.php?success=welcome');
        exit();
    } else {
        $error = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Daily Task Planner</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth.css">
</head>
<body class="auth-body">

<div class="auth-card">
    <div class="auth-brand">
        <div class="auth-logo">✅</div>
        <h1 class="auth-title">Task Planner</h1>
        <p class="auth-sub">Sign in to manage your tasks</p>
    </div>

    <?php if ($error): ?>
        <div class="auth-alert auth-alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
        <div class="auth-alert auth-alert-success">✅ Account created! Please sign in.</div>
    <?php endif; ?>

    <?php if (isset($_GET['logout'])): ?>
        <div class="auth-alert auth-alert-success">👋 You have been logged out.</div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="auth-form">
        <div class="auth-field">
            <label class="auth-label" for="username">Username</label>
            <input
                class="auth-input"
                type="text"
                id="username"
                name="username"
                placeholder="Enter your username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                required
                autocomplete="username"
                autofocus
            >
        </div>
        <div class="auth-field">
            <label class="auth-label" for="password">Password</label>
            <input
                class="auth-input"
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >
        </div>
        <button type="submit" class="auth-btn">Sign In →</button>
    </form>

    <div class="auth-footer">
        Don't have an account?
        <a href="register.php" class="auth-link">Create one</a>
    </div>
</div>

</body>
</html>
