<?php
require_once __DIR__ . '/config.php';

if (isset($pdo) && currentUser()) {
    header('Location: ' . (currentUser()['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($pdo)) {
        header('Location: install.php');
        exit;
    }
    requireCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT id, role, username, password, student_id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'role' => $user['role'],
            'username' => $user['username'],
            'student_id' => $user['student_id'] !== null ? (int) $user['student_id'] : null,
        ];
        header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
        exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Diplomatic Result Sheet - Login</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
<main class="login-card">
    <div class="brand-mark">DR</div>
    <h1>Diplomatic Result Sheet</h1>
    <p class="muted">Sign in to your result portal</p>
    <?php if ($error): ?><div class="alert danger"><?= esc($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
        <input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
        <label>Username
            <input type="text" name="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn primary full" type="submit">Sign In</button>
    </form>
    <p class="login-help">Use your assigned username and password.</p>
</main>
</body>
</html>
