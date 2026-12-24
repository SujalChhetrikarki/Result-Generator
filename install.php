<?php
declare(strict_types=1);

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Database setup is only accessible from the local server.');
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: 'diplomatic_results';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASSWORD') ?: '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminPassword = $_POST['admin_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if (strlen($adminPassword) < 10) {
        $error = 'Administrator password must be at least 10 characters.';
    } elseif ($adminPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$name}`");

            $pdo->exec("CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                role ENUM('admin','student') NOT NULL,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                student_id INT UNSIGNED NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB");

            $existing = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
            $existing->execute();
            if ($existing->fetch()) {
                $error = 'The application is already installed. Use the login page to change the existing administrator password.';
            } else {
                $sql = file_get_contents(__DIR__ . '/database/schema.sql');
                $pdo->exec($sql);
                $stmt = $pdo->prepare("INSERT INTO users (role, username, password) VALUES ('admin', 'admin', ?) ON DUPLICATE KEY UPDATE password=VALUES(password)");
                $stmt->execute([password_hash($adminPassword, PASSWORD_DEFAULT)]);
                $message = 'Database installed successfully. You can now log in.';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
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
        <p><strong>Administrator username:</strong> admin</p>
    </div>
    <form method="post">
        <label>Administrator Password
            <input type="password" name="admin_password" minlength="10" required>
        </label>
        <label>Confirm Password
            <input type="password" name="confirm_password" minlength="10" required>
        </label>
        <button class="btn primary full" type="submit">Install Database</button>
    </form>
    <?php if ($message): ?><a class="btn outline full" href="login.php">Go to Login</a><?php endif; ?>
</main>
</body>
</html>
