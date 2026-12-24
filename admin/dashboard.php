<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'dashboard';
$message = '';
if (($_POST['action'] ?? '') === 'change_password') {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if (strlen($newPassword) < 10) {
        $message = 'Password must be at least 10 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password=? WHERE id=?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), currentUser()['id']]);
        $message = 'Administrator password changed successfully.';
    }
}
$counts = [
    'Students' => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
    'Classes' => $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn(),
    'Subjects' => $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn(),
    'Terms' => $pdo->query("SELECT COUNT(*) FROM result_terms")->fetchColumn(),
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/nav.php'; ?>
    <main class="main">
        <header class="page-header">
            <div><p class="eyebrow">Administration</p><h1>Dashboard</h1></div>
            <span class="avatar"><?= esc(strtoupper(substr(currentUser()['username'], 0, 1))) ?></span>
        </header>
        <section class="stat-grid">
            <?php foreach ($counts as $label => $count): ?>
            <article class="stat-card"><span><?= esc($label) ?></span><strong><?= (int) $count ?></strong></article>
            <?php endforeach; ?>
        </section>
        <section class="panel">
            <h2>Setup Checklist</h2>
            <ol class="checklist">
                <li><a href="classes.php">Create classes and sections</a></li>
                <li><a href="subjects.php">Add subjects and maximum marks</a></li>
                <li><a href="terms.php">Create an examination term</a></li>
                <li><a href="students.php">Register students</a></li>
                <li><a href="results.php">Enter marks</a></li>
                <li><a href="attendance.php">Enter present and absent days</a></li>
                <li><a href="view-results.php">View and print student report sheets</a></li>
            </ol>
        </section>
        <section class="panel">
            <h2>Change Administrator Password</h2>
            <?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>
            <form method="post" class="inline-form">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
                <label>New Password<input type="password" name="new_password" minlength="10" required></label>
                <label>Confirm Password<input type="password" name="confirm_password" minlength="10" required></label>
                <button class="btn primary" type="submit">Change Password</button>
            </form>
        </section>
    </main>
</div>
</body>
</html>
