<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'attendance';
$message = '';

$pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    total_days INT UNSIGNED NOT NULL DEFAULT 0,
    present_days INT UNSIGNED NOT NULL DEFAULT 0,
    absent_days INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY student_term_attendance (student_id, term_id),
    CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_term FOREIGN KEY (term_id) REFERENCES result_terms(id) ON DELETE CASCADE
) ENGINE=InnoDB");

$classId = (int) ($_POST['class_id'] ?? $_GET['class_id'] ?? 0);
$termId = (int) ($_POST['term_id'] ?? $_GET['term_id'] ?? 0);

if (($_POST['action'] ?? '') === 'save') {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO attendance (student_id, term_id, total_days, present_days, absent_days)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE total_days=VALUES(total_days), present_days=VALUES(present_days), absent_days=VALUES(absent_days)');

        foreach ($_POST['present_days'] ?? [] as $studentId => $presentText) {
            $studentId = (int) $studentId;
            $present = max(0, (int) $presentText);
            $absent = max(0, (int) ($_POST['absent_days'][$studentId] ?? 0));
            $total = $present + $absent;

            $stmt->execute([$studentId, $termId, $total, $present, $absent]);
        }

        $pdo->commit();
        $message = 'Attendance saved successfully.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Could not save attendance.';
    }
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY name, section')->fetchAll();
$terms = $pdo->query('SELECT * FROM result_terms ORDER BY academic_year DESC, name')->fetchAll();
$students = [];
$attendanceByStudent = [];

if ($classId) {
    $stmt = $pdo->prepare('SELECT s.* FROM students s WHERE s.class_id=? AND s.status="Active" ORDER BY CAST(s.admission_number AS UNSIGNED) ASC, s.admission_number ASC, s.full_name ASC');
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll();
}

if ($termId && $students) {
    $placeholders = implode(',', array_fill(0, count($students), '?'));
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE term_id=? AND student_id IN ({$placeholders})");
    $stmt->execute(array_merge([$termId], array_map(fn ($row) => (int) $row['id'], $students)));
    foreach ($stmt->fetchAll() as $row) {
        $attendanceByStudent[(int) $row['student_id']] = $row;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Attendance</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="app-shell">
  <?php include __DIR__ . '/nav.php'; ?>
  <main class="main">
    <header class="page-header">
      <div><p class="eyebrow">Administration</p><h1>Student Attendance</h1></div>
    </header>

    <?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>

    <form method="get" class="panel filter-form attendance-filter">
      <label>Class
        <select name="class_id" required>
          <option value="">Select class</option>
          <?php foreach ($classes as $class): ?>
            <option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>>
              <?= esc($class['name'] . ($class['section'] ? ' - ' . $class['section'] : '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Term
        <select name="term_id" required>
          <option value="">Select term</option>
          <?php foreach ($terms as $term): ?>
            <option value="<?= (int) $term['id'] ?>" <?= $termId === (int) $term['id'] ? 'selected' : '' ?>>
              <?= esc($term['name'] . ' - ' . $term['academic_year']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn primary" type="submit">Load Students</button>
    </form>

    <?php if ($students && $termId): ?>
      <form method="post" class="panel table-panel">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <input type="hidden" name="term_id" value="<?= $termId ?>">
        <input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
        <table>
          <thead>
            <tr><th>Student</th><th>Present Days</th><th>Absent Days</th><th>Total Days</th></tr>
          </thead>
          <tbody>
          <?php foreach ($students as $student):
            $id = (int) $student['id'];
            $saved = $attendanceByStudent[$id] ?? null;
            $present = $saved ? (int) $saved['present_days'] : 0;
            $absent = $saved ? (int) $saved['absent_days'] : 0;
          ?>
            <tr>
              <td><strong><?= esc($student['full_name']) ?></strong><br><small><?= esc($student['admission_number']) ?></small></td>
              <td><input class="attendance-input present-input" type="number" min="0" name="present_days[<?= $id ?>]" value="<?= $present ?>" data-student="<?= $id ?>"></td>
              <td><input class="attendance-input absent-input" type="number" min="0" name="absent_days[<?= $id ?>]" value="<?= $absent ?>" data-student="<?= $id ?>"></td>
              <td><strong class="attendance-total" data-student="<?= $id ?>"><?= $present + $absent ?></strong></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <button class="btn primary" type="submit">Save Attendance</button>
      </form>
    <?php elseif ($classId && $termId): ?>
      <section class="panel"><p>No active students are assigned to this class.</p></section>
    <?php endif; ?>
  </main>
</div>
<script>
document.querySelectorAll('.attendance-input').forEach(function(input) {
  input.addEventListener('input', function() {
    var id = input.dataset.student;
    var present = document.querySelector('.present-input[data-student="' + id + '"]').value;
    var absent = document.querySelector('.absent-input[data-student="' + id + '"]').value;
    document.querySelector('.attendance-total[data-student="' + id + '"]').textContent =
      (parseInt(present || '0', 10) + parseInt(absent || '0', 10));
  });
});
</script>
</body>
</html>
