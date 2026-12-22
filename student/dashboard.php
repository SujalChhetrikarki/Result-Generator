<?php
require_once __DIR__ . '/../config.php';
requireLogin();
if (currentUser()['role'] !== 'student') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$studentId = currentUser()['student_id'];
$stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?');
$stmt->execute([$studentId]);
$student = $stmt->fetch();

$stmt = $pdo->prepare('SELECT DISTINCT t.* FROM result_terms t JOIN results r ON r.term_id=t.id WHERE r.student_id=? ORDER BY t.academic_year DESC, t.name');
$stmt->execute([$studentId]);
$terms = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Student Portal</title><link rel="stylesheet" href="../assets/style.css"></head>
<body class="student-page">
<header class="student-header"><div class="student-brand"><span class="brand-mark small">DR</span><strong>Student Result Portal</strong></div><a class="logout-link" href="../logout.php" aria-label="Log out of the student portal">Logout</a></header>
<main class="student-main">
<section class="student-profile">
<div class="profile-avatar"><?= esc(strtoupper(substr($student['full_name'], 0, 1))) ?></div>
<div><p class="eyebrow">Student</p><h1><?= esc($student['full_name']) ?></h1><p>Admission No: <strong><?= esc($student['admission_number']) ?></strong> &nbsp; Class: <strong><?= esc($student['class_name'] ? $student['class_name'] . ($student['section'] ? ' - ' . $student['section'] : '') : 'Not assigned') ?></strong></p></div>
</section>
<section class="panel"><h2>Available Result Sheets</h2>
<?php if (!$terms): ?><p class="muted">No results have been published yet.</p><?php endif; ?>
<div class="result-list">
<?php foreach ($terms as $term): ?>
<article><div><strong><?= esc($term['name']) ?></strong><p><?= esc($term['academic_year']) ?></p></div><a class="btn primary" href="result.php?term_id=<?= (int) $term['id'] ?>">View Result</a></article>
<?php endforeach; ?>
</div>
</section>
</main></body></html>
