<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'students';
$message = '';

if (($_POST['action'] ?? '') === 'add') {
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 10) {
        $message = 'Student password must be at least 10 characters.';
    } else {
        $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO students (admission_number, full_name, gender, date_of_birth, class_id, parent_name, parent_phone, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            trim($_POST['admission_number']), trim($_POST['full_name']), $_POST['gender'],
            $_POST['date_of_birth'] ?: null, $_POST['class_id'] ?: null,
            trim($_POST['parent_name']), trim($_POST['parent_phone']), trim($_POST['address'])
        ]);
        $studentId = (int) $pdo->lastInsertId();
        $stmt = $pdo->prepare('INSERT INTO users (role, username, password, student_id) VALUES (?, ?, ?, ?)');
        $stmt->execute(['student', trim($_POST['admission_number']), password_hash($password, PASSWORD_DEFAULT), $studentId]);
        $pdo->commit();
        $message = 'Student registered successfully.';
    } catch (Throwable $e) {
        $pdo->rollBack();
        $message = 'Unable to register student. Check that the admission number is unique.';
    }
    }
}
if (($_POST['action'] ?? '') === 'delete') {
    $studentId = (int) $_POST['id'];
    $pdo->prepare('DELETE FROM users WHERE student_id = ?')->execute([$studentId]);
    $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$studentId]);
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY name, section')->fetchAll();
$students = $pdo->query('SELECT s.*, c.name AS class_name, c.section FROM students s LEFT JOIN classes c ON c.id=s.class_id ORDER BY CAST(s.admission_number AS UNSIGNED) ASC, s.admission_number ASC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Students</title><link rel="stylesheet" href="../assets/style.css"></head>
<body><div class="app-shell">
<?php include __DIR__ . '/nav.php'; ?>
<main class="main">
<header class="page-header"><div><p class="eyebrow">Administration</p><h1>Students</h1></div></header>
<?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>
<section class="panel"><h2>Register Student</h2>
<form method="post" class="form-grid">
<input type="hidden" name="action" value="add">
<input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
<label>Admission Number<input name="admission_number" required></label>
<label>Full Name<input name="full_name" required></label>
<label>Gender<select name="gender"><option>Male</option><option>Female</option><option>Other</option></select></label>
<label>Date of Birth<input type="date" name="date_of_birth"></label>
<label>Class<select name="class_id"><option value="">Not assigned</option><?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option><?php endforeach; ?></select></label>
<label>Parent / Guardian<input name="parent_name"></label>
<label>Parent Phone<input name="parent_phone"></label>
<label>Login Password <small>(minimum 10 characters)</small><input type="password" name="password" minlength="10" required></label>
<label class="wide">Address<input name="address"></label>
<button class="btn primary wide" type="submit">Register Student</button>
</form></section>
<section class="panel table-panel"><table><thead><tr><th>Admission No.</th><th>Name</th><th>Class</th><th>Gender</th><th></th></tr></thead><tbody>
<?php foreach ($students as $row): ?><tr><td><?= esc($row['admission_number']) ?></td><td><?= esc($row['full_name']) ?></td><td><?= esc($row['class_name'] ? $row['class_name'] . ($row['section'] ? ' - ' . $row['section'] : '') : '-') ?></td><td><?= esc($row['gender']) ?></td><td><form method="post" onsubmit="return confirm('Delete this student and their login?')"><input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn danger small">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></section>
</main></div></body></html>
