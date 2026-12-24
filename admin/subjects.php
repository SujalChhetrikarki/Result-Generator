<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'subjects';
$message = '';

if (($_POST['action'] ?? '') === 'add') {
    $stmt = $pdo->prepare('INSERT INTO subjects (name, code, max_marks) VALUES (?, ?, ?)');
    try {
        $stmt->execute([trim($_POST['name']), strtoupper(trim($_POST['code'])), (int) $_POST['max_marks']]);
        $message = 'Subject added successfully.';
    } catch (PDOException $e) {
        $message = 'The subject code already exists.';
    }
}
if (($_POST['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM subjects WHERE id = ?')->execute([(int) $_POST['id']]);
}
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Subjects</title><link rel="stylesheet" href="../assets/style.css"></head>
<body><div class="app-shell">
<?php include __DIR__ . '/nav.php'; ?>
<main class="main">
<header class="page-header"><div><p class="eyebrow">Administration</p><h1>Subjects</h1></div></header>
<?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>
<section class="panel"><h2>Add Subject</h2>
<form method="post" class="inline-form">
<input type="hidden" name="action" value="add">
<input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
<label>Subject Name<input name="name" required></label>
<label>Code<input name="code" maxlength="20" required></label>
<label>Maximum Marks<input type="number" name="max_marks" min="1" max="1000" value="100" required></label>
<button class="btn primary" type="submit">Add Subject</button>
</form></section>
<section class="panel table-panel"><table><thead><tr><th>Subject</th><th>Code</th><th>Max Marks</th><th></th></tr></thead><tbody>
<?php foreach ($subjects as $row): ?><tr><td><?= esc($row['name']) ?></td><td><?= esc($row['code']) ?></td><td><?= (int) $row['max_marks'] ?></td><td><form method="post" onsubmit="return confirm('Delete this subject?')"><input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn danger small">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></section>
</main></div></body></html>
