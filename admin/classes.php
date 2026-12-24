<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'classes';
$message = '';

if (($_POST['action'] ?? '') === 'add') {
    $stmt = $pdo->prepare('INSERT INTO classes (name, section) VALUES (?, ?)');
    try {
        $stmt->execute([trim($_POST['name']), trim($_POST['section'])]);
        $message = 'Class added successfully.';
    } catch (PDOException $e) {
        $message = 'The class and section already exist.';
    }
}
if (($_POST['action'] ?? '') === 'delete') {
    $stmt = $pdo->prepare('DELETE FROM classes WHERE id = ?');
    $stmt->execute([(int) $_POST['id']]);
}
$classes = $pdo->query('SELECT * FROM classes ORDER BY name, section')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Classes</title><link rel="stylesheet" href="../assets/style.css"></head>
<body><div class="app-shell">
<?php include __DIR__ . '/nav.php'; ?>
<main class="main">
<header class="page-header"><div><p class="eyebrow">Administration</p><h1>Classes</h1></div></header>
<?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>
<section class="panel">
<h2>Add Class</h2>
<form method="post" class="inline-form">
<input type="hidden" name="action" value="add">
<input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
<label>Class Name<input name="name" placeholder="Grade 10" required></label>
<label>Section<input name="section" placeholder="A"></label>
<button class="btn primary" type="submit">Add Class</button>
</form>
</section>
<section class="panel table-panel">
<table><thead><tr><th>Class</th><th>Section</th><th></th></tr></thead><tbody>
<?php foreach ($classes as $row): ?>
<tr><td><?= esc($row['name']) ?></td><td><?= esc($row['section'] ?: '-') ?></td><td>
<form method="post" onsubmit="return confirm('Delete this class?')"><input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn danger small">Delete</button></form>
</td></tr>
<?php endforeach; ?>
</tbody></table>
</section>
</main></div></body></html>
