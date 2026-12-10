<?php
require_once __DIR__ . '/../includes/content.php';

header('Cache-Control: no-store');
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $username = formText('username');
    $password = $_POST['password'] ?? null;
    if ($username !== '' && strlen($username) <= 50 && is_string($password) && strlen($password) <= 4096) {
        $stmt = getConnection()->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash']) && session_regenerate_id(true)) {
            unset($_SESSION['csrf']);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: dashboard.php', true, 303);
            exit;
        }
    }
    http_response_code(401);
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en" data-default-theme="<?= h(contentSettings()['theme'] ?? 'system') ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | RhaiWeb</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="../assets/theme.js"></script>
    <script src="../assets/lucide.js" defer></script><script src="../assets/site.js" defer></script>
</head>
<body>
<main class="login-wrap">
    <div class="login-box">
        <div class="login-links">
            <a class="brand" href="../"><span class="brand-mark"><i data-lucide="terminal"></i></span>Rhai<span>Web</span></a>
            <button class="icon-btn theme-toggle" type="button" aria-label="Toggle color theme"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
        </div>
        <h1>Admin Login</h1>
        <?php if ($error): ?><p class="alert error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form method="post">
            <?= csrfField() ?>
            <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" autocomplete="username" maxlength="50" required></div>
            <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" autocomplete="current-password" required></div>
            <button class="btn" type="submit">Log In <i data-lucide="arrow-right"></i></button>
        </form>
    </div>
</main>
</body>
</html>
