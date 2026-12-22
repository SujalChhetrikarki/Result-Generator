<?php
require_once __DIR__ . '/../config.php';
requireLogin();
if (currentUser()['role'] !== 'student') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$studentId = currentUser()['student_id'];
$termId = (int) ($_GET['term_id'] ?? 0);
$stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?');
$stmt->execute([$studentId]);
$student = $stmt->fetch();
$stmt = $pdo->prepare('SELECT * FROM result_terms WHERE id=?');
$stmt->execute([$termId]);
$term = $stmt->fetch();
if (!$student || !$term) {
    http_response_code(404);
    exit('Result not found.');
}
$stmt = $pdo->prepare('SELECT r.*, s.name AS subject_name, s.code, s.max_marks FROM results r JOIN subjects s ON s.id=r.subject_id WHERE r.student_id=? AND r.term_id=? ORDER BY s.name');
$stmt->execute([$studentId, $termId]);
$results = $stmt->fetchAll();

$total = 0.0;
$maximum = 0.0;
foreach ($results as $row) {
    $total += (float) $row['marks'];
    $maximum += (float) $row['max_marks'];
}
$percentage = $maximum > 0 ? ($total / $maximum) * 100 : 0;
function grade(float $percent): string
{
    if ($percent >= 80) return 'A';
    if ($percent >= 70) return 'B';
    if ($percent >= 60) return 'C';
    if ($percent >= 50) return 'D';
    if ($percent >= 40) return 'E';
    return 'F';
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Result Sheet</title><link rel="stylesheet" href="../assets/style.css"></head>
<body class="print-page">
<div class="print-actions"><a class="btn outline" href="dashboard.php">Back</a><button class="btn primary" onclick="window.print()">Print Result</button></div>
<article class="report-sheet">
<header class="school-header"><div class="brand-mark">DR</div><div><h1>DIPLOMATIC SCHOOL</h1><p>Academic Result Sheet</p></div></header>
<section class="student-info">
<div><span>Student Name</span><strong><?= esc($student['full_name']) ?></strong></div>
<div><span>Admission Number</span><strong><?= esc($student['admission_number']) ?></strong></div>
<div><span>Class</span><strong><?= esc($student['class_name'] ? $student['class_name'] . ($student['section'] ? ' - ' . $student['section'] : '') : '-') ?></strong></div>
<div><span>Term / Year</span><strong><?= esc($term['name'] . ' / ' . $term['academic_year']) ?></strong></div>
</section>
<table class="report-table"><thead><tr><th>Subject</th><th>Marks Obtained</th><th>Maximum</th><th>Percentage</th><th>Remark</th></tr></thead><tbody>
<?php foreach ($results as $row):
$subjectPercent = (float) $row['max_marks'] > 0 ? ((float) $row['marks'] / (float) $row['max_marks']) * 100 : 0;
?><tr><td><?= esc($row['subject_name']) ?></td><td><?= number_format((float) $row['marks'], 2) ?></td><td><?= (int) $row['max_marks'] ?></td><td><?= number_format($subjectPercent, 1) ?>%</td><td><?= esc($row['remarks']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<section class="summary-row"><div><span>Total Marks</span><strong><?= number_format($total, 2) ?> / <?= number_format($maximum, 2) ?></strong></div><div><span>Overall Percentage</span><strong><?= number_format($percentage, 2) ?>%</strong></div><div><span>Grade</span><strong><?= grade($percentage) ?></strong></div></section>
<footer class="signatures"><div><span>Class Teacher</span></div><div><span>Principal</span></div></footer>
</article></body></html>
