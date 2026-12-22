<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
$active = 'view-results';

$studentId = (int) ($_GET['student_id'] ?? 0);
$termId = (int) ($_GET['term_id'] ?? 0);
$classId = (int) ($_GET['class_id'] ?? 0);

$students = [];
$terms = $pdo->query('SELECT * FROM result_terms ORDER BY academic_year DESC, name')->fetchAll();
$classes = $pdo->query('SELECT * FROM classes ORDER BY name, section')->fetchAll();

if ($classId) {
    $stmt = $pdo->prepare('SELECT s.* FROM students s WHERE s.class_id=? AND s.status="Active" ORDER BY s.full_name');
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll();
} else {
    $students = $pdo->query('SELECT s.* FROM students s WHERE s.status="Active" ORDER BY s.full_name')->fetchAll();
}

$student = null;
$term = null;
$results = [];

if ($studentId) {
    $stmt = $pdo->prepare('SELECT s.*, c.name AS class_name, c.section FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?');
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();
}
if ($termId) {
    $stmt = $pdo->prepare('SELECT * FROM result_terms WHERE id=?');
    $stmt->execute([$termId]);
    $term = $stmt->fetch();
}
if ($student && $term) {
    $stmt = $pdo->prepare('SELECT r.*, s.name AS subject_name, s.code, s.max_marks FROM results r JOIN subjects s ON s.id=r.subject_id WHERE r.student_id=? AND r.term_id=? ORDER BY s.name');
    $stmt->execute([$studentId, $termId]);
    $results = $stmt->fetchAll();
}

function resultGrade(float $percent): string
{
    if ($percent >= 80) return 'A';
    if ($percent >= 70) return 'B';
    if ($percent >= 60) return 'C';
    if ($percent >= 50) return 'D';
    if ($percent >= 40) return 'E';
    return 'F';
}

function resultGradePoint(string $letter): string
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
foreach ($results as $row) {
    $subjectPercent = (float) $row['max_marks'] > 0
        ? ((float) $row['marks'] / (float) $row['max_marks']) * 100
        : 0;
    $gradePoints += (float) resultGradePoint(resultGrade($subjectPercent));
}
$gpa = count($results) > 0 ? $gradePoints / count($results) : 0.0;
$birthDate = $student && $student['date_of_birth']
    ? date('d/m/Y', strtotime($student['date_of_birth']))
    : '-';
$issueDate = date('jS F, Y');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>View Student Results</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="print-page">
<div class="app-shell admin-view-results">
  <?php include __DIR__ . '/nav.php'; ?>
  <main class="main result-view-main">
    <header class="page-header result-view-header">
      <div><p class="eyebrow">Administration</p><h1>View Student Results</h1></div>
      <?php if ($student && $term): ?><button class="btn primary" type="button" onclick="window.print()">Print Result</button><?php endif; ?>
    </header>

    <form method="get" class="panel filter-form view-result-filter">
      <label>Class
        <select name="class_id" onchange="this.form.submit()">
          <option value="">All Classes</option>
          <?php foreach ($classes as $class): ?>
            <option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= esc($class['name'] . ($class['section'] ? ' - ' . $class['section'] : '')) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Student
        <select name="student_id" required>
          <option value="">Select student</option>
          <?php foreach ($students as $row): ?>
            <option value="<?= (int) $row['id'] ?>" <?= $studentId === (int) $row['id'] ? 'selected' : '' ?>><?= esc($row['full_name']) ?> - <?= esc($row['admission_number']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Term
        <select name="term_id" required>
          <option value="">Select term</option>
          <?php foreach ($terms as $row): ?>
            <option value="<?= (int) $row['id'] ?>" <?= $termId === (int) $row['id'] ? 'selected' : '' ?>><?= esc($row['name'] . ' - ' . $row['academic_year']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn primary" type="submit">View Result</button>
    </form>

    <?php if ($student && $term): ?>
      <?php if (!$results): ?>
        <section class="panel"><p>No results have been entered for this student and term.</p></section>
      <?php endif; ?>

      <article class="report-sheet admin-result-sheet">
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
          <?php $index = 1; foreach ($results as $row):
            $subjectPercent = (float) $row['max_marks'] > 0 ? ((float) $row['marks'] / (float) $row['max_marks']) * 100 : 0;
            $letter = resultGrade($subjectPercent);
          ?>
            <tr>
              <td class="subject-cell"><?= str_pad((string) $index++, 2, '0', STR_PAD_LEFT) ?>.&nbsp; <?= esc(strtoupper($row['subject_name'])) ?></td>
              <td>1</td>
              <td><?= esc($letter) ?></td>
              <td>-</td>
              <td><?= esc(number_format($subjectPercent / 20, 2)) ?></td>
              <td><?= esc(resultGradePoint($letter)) ?></td>
              <td><?= esc($row['remarks'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>

        <div class="gpa-line">GRADE POINT AVERAGE (GPA): <strong><?= number_format($gpa, 2) ?></strong></div>
        <table class="progress-table">
          <thead><tr><th>Progress Report:</th><th>Total Attend<br>Days</th><th>Present Days</th><th>Absent Days</th></tr></thead>
          <tbody><tr><td></td><td>-</td><td>-</td><td>-</td></tr></tbody>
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
      </article>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
