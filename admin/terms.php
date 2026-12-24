<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'terms';
$message = '';

if (($_POST['action'] ?? '') === 'add') {
    $stmt = $pdo->prepare('INSERT INTO result_terms (name, academic_year) VALUES (?, ?)');
    try {
        $stmt->execute([trim($_POST['name']), trim($_POST['academic_year'])]);
        $message = 'Term added successfully.';
    } catch (PDOException $e) {
        $message = 'This term and academic year already exist.';
    }
}
if (($_POST['action'] ?? '') === 'delete') {
    $pdo->prepare('DELETE FROM result_terms WHERE id = ?')->execute([(int) $_POST['id']]);
}
$terms = $pdo->query('SELECT * FROM result_terms ORDER BY academic_year DESC, name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Terms</title><link rel="stylesheet" href="../assets/style.css"></head>
<body><div class="app-shell">
<?php include __DIR__ . '/nav.php'; ?>
<main class="main">
<header class="page-header"><div><p class="eyebrow">Administration</p><h1>Examination Terms</h1></div></header>
<?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>
<section class="panel"><h2>Add Term</h2><form method="post" class="inline-form">
<input type="hidden" name="action" value="add">
<input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
<label>Term Name<input name="name" placeholder="First Term" required></label>
<label>Academic Year<input name="academic_year" placeholder="2026/2027" required></label>
<button class="btn primary" type="submit">Add Term</button>
</form></section>
<section class="panel table-panel"><table><thead><tr><th>Term</th><th>Academic Year</th><th></th></tr></thead><tbody>
<?php foreach ($terms as $row): ?><tr><td><?= esc($row['name']) ?></td><td><?= esc($row['academic_year']) ?></td><td><form method="post" onsubmit="return confirm('Delete this term?')"><input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn danger small">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></section>
</main></div></body></html>
