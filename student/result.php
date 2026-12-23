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
$stmt = $pdo->prepare('SELECT r.*, s.name AS subject_name, s.code, s.max_marks FROM results r JOIN subjects s ON s.id=r.subject_id WHERE r.student_id=? AND r.term_id=? ORDER BY s.name ASC');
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
function gradePoint(string $letter): string
{
    return match ($letter) {
        'A' => '4.0',
        'B' => '3.0',
        'C' => '2.0',
        'D' => '1.0',
        'E' => '0.5',
        default => '0.0',
    };
}

$gradePoints = 0.0;
$subjectCount = 0;
foreach ($results as $row) {
    $subjectPercent = (float) $row['max_marks'] > 0
        ? ((float) $row['marks'] / (float) $row['max_marks']) * 100
        : 0;
    $gradePoints += (float) gradePoint(grade($subjectPercent));
    $subjectCount++;
}
$gpa = $subjectCount > 0 ? $gradePoints / $subjectCount : 0.0;

$birthDate = $student['date_of_birth']
    ? date('d/m/Y', strtotime($student['date_of_birth']))
    : '-';
$issueDate = date('jS F, Y');
$attendanceStmt = $pdo->prepare('SELECT * FROM attendance WHERE student_id=? AND term_id=?');
$attendanceStmt->execute([$studentId, $termId]);
$attendance = $attendanceStmt->fetch();
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Result Sheet</title><link rel="stylesheet" href="../assets/style.css"></head>
<body class="print-page">
<div class="print-actions"><a class="btn outline" href="dashboard.php">Back</a><button class="btn primary" onclick="window.print()">Print Result</button></div>
<article class="report-sheet">
<header class="school-header">
  <p class="school-tagline">"Education for Excellence"</p>
  <h1>DIPLOMATIC OPEN SCHOOL</h1>
  <p class="school-location">ACADEMIC RESULT SHEET</p>
  <h2><?= esc($term['name']) ?> - <?= esc($term['academic_year']) ?></h2>
  <p class="grade-label">GRADE SHEET</p>
</header>

<section class="student-info grade-student-info">
  <div class="student-name"><span>THE STUDENT</span><strong><?= esc(strtoupper($student['full_name'])) ?></strong></div>
  <div><span>DATE OF BIRTH</span><strong><?= esc($birthDate) ?></strong></div>
  <div><span>ROLL NUMBER</span><strong><?= esc(str_pad($student['admission_number'], 2, '0', STR_PAD_LEFT)) ?></strong></div>
</section>

<table class="grade-table">
  <thead>
    <tr>
      <th>Subjects</th>
      <th>Credit<br>Hour</th>
      <th colspan="2">Obtained<br>Grade</th>
      <th>Final<br>Grade</th>
      <th>Grade<br>Point</th>
      <th>Remarks</th>
    </tr>
    <tr class="subhead">
      <th></th><th></th><th>TH</th><th>PR</th><th></th><th></th><th></th>
    </tr>
  </thead>
  <tbody>
<?php
$index = 1;
foreach ($results as $row):
  $subjectPercent = (float) $row['max_marks'] > 0 ? ((float) $row['marks'] / (float) $row['max_marks']) * 100 : 0;
  $letter = grade($subjectPercent);
?>
    <tr>
      <td class="subject-cell"><?= str_pad((string) $index++, 2, '0', STR_PAD_LEFT) ?>.&nbsp; <?= esc(strtoupper($row['subject_name'])) ?></td>
      <td>1</td>
      <td><?= esc($letter) ?></td>
      <td>-</td>
      <td><?= esc(number_format($subjectPercent / 20, 2)) ?></td>
      <td><?= esc(gradePoint($letter)) ?></td>
      <td><?= esc($row['remarks'] ?: '-') ?></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>

<div class="gpa-line">GRADE POINT AVERAGE (GPA): <strong><?= number_format($gpa, 2) ?></strong></div>

<table class="progress-table">
  <thead><tr><th>Progress Report:</th><th>Total Attend<br>Days</th><th>Present Days</th><th>Absent Days</th></tr></thead>
  <tbody><tr><td></td><td><?= $attendance ? (int) $attendance['total_days'] : '-' ?></td><td><?= $attendance ? (int) $attendance['present_days'] : '-' ?></td><td><?= $attendance ? (int) $attendance['absent_days'] : '-' ?></td></tr></tbody>
</table>

<section class="grade-legend">
  <p>1.&nbsp;&nbsp; One Credit Hour equals 32 clock hours.</p>
  <p>2.&nbsp;&nbsp; TH : Theory</p>
  <p>3.&nbsp;&nbsp; PR : Practical</p>
  <p>4.&nbsp;&nbsp; *Abs : Absent</p>
  <p>5.&nbsp;&nbsp; *T : Theory Grade Missing</p>
  <p>6.&nbsp;&nbsp; *P : Practical Grade Missing</p>
</section>

<footer class="grade-footer">
  <div>Date of Issue: <strong><?= esc($issueDate) ?></strong></div>
  <div class="director-sign">Director / Principal:<span>&nbsp;</span></div>
</footer>
</article></body></html>
