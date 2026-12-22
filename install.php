<?php
declare(strict_types=1);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: 'diplomatic_results';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");

        $sql = file_get_contents(__DIR__ . '/database/schema.sql');
        $pdo->exec($sql);
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $stmt->execute([$adminPassword]);
        $message = 'Database installed successfully. You can now log in.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install - Diplomatic Result Sheet</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
<main class="login-card">
    <div class="brand-mark">DR</div>
    <h1>Database Setup</h1>
    <p class="muted">Create the MySQL database and default administrator account.</p>
    <?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="setup-summary">
        <p><strong>Database:</strong> <?= htmlspecialchars($name) ?></p>
        <p><strong>Host:</strong> <?= htmlspecialchars($host . ':' . $port) ?></p>
        <p><strong>Default admin:</strong> admin</p>
        <p><strong>Default password:</strong> admin123</p>
    </div>
    <form method="post">
        <button class="btn primary full" type="submit">Install Database</button>
    </form>
    <?php if ($message): ?><a class="btn outline full" href="login.php">Go to Login</a><?php endif; ?>
</main>
</body>
</html>
