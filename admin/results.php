<?php
require_once __DIR__ . '/../config.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
}
$active = 'results';
$message = '';
$classId = (int) ($_POST['class_id'] ?? $_GET['class_id'] ?? 0);
$termId = (int) ($_POST['term_id'] ?? $_GET['term_id'] ?? 0);

if (($_POST['action'] ?? '') === 'save') {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO results (student_id, subject_id, term_id, marks, remarks) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE marks=VALUES(marks), remarks=VALUES(remarks)');
        foreach ($_POST['marks'] as $studentSubject => $marks) {
            [$studentId, $subjectId] = array_map('intval', explode('-', $studentSubject));
            if (!is_numeric($marks) || (float) $marks < 0) {
                continue;
            }
            $remarks = trim($_POST['remarks'][$studentSubject] ?? '');
            $stmt->execute([$studentId, $subjectId, $termId, $marks, $remarks]);
        }
        $pdo->commit();
        $message = 'Results saved successfully.';
    } catch (Throwable $e) {
        $pdo->rollBack();
        $message = 'Could not save results. Check that marks are valid.';
    }
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY name, section')->fetchAll();
$terms = $pdo->query('SELECT * FROM result_terms ORDER BY academic_year DESC, name')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY name ASC')->fetchAll();
$students = [];
if ($classId) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE class_id = ? AND status = "Active" ORDER BY CAST(admission_number AS UNSIGNED) ASC, admission_number ASC, full_name ASC');
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Enter Results</title><link rel="stylesheet" href="../assets/style.css"></head>
<body><div class="app-shell">
<?php include __DIR__ . '/nav.php'; ?>
<main class="main">
<header class="page-header"><div><p class="eyebrow">Administration</p><h1>Enter Results</h1></div></header>
<?php if ($message): ?><div class="alert"><?= esc($message) ?></div><?php endif; ?>
<form method="get" class="panel filter-form">
<label>Class<select name="class_id" required><option value="">Select class</option><?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $classId === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name'] . ($c['section'] ? ' - ' . $c['section'] : '')) ?></option><?php endforeach; ?></select></label>
<label>Term<select name="term_id" required><option value="">Select term</option><?php foreach ($terms as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $termId === (int) $t['id'] ? 'selected' : '' ?>><?= esc($t['name'] . ' - ' . $t['academic_year']) ?></option><?php endforeach; ?></select></label>
<button class="btn primary" type="submit">Load Students</button>
</form>
<?php if ($students && $termId): ?>
<form method="post" class="panel table-panel">
<input type="hidden" name="action" value="save"><input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="term_id" value="<?= $termId ?>">
<input type="hidden" name="_csrf" value="<?= esc(csrfToken()) ?>">
<table><thead><tr><th>Student</th><?php foreach ($subjects as $s): ?><th><?= esc($s['name']) ?><small>/<?= (int) $s['max_marks'] ?></small></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($students as $student): ?>
<tr><td><strong><?= esc($student['full_name']) ?></strong><br><small><?= esc($student['admission_number']) ?></small></td>
<?php foreach ($subjects as $subject):
$saved = $pdo->prepare('SELECT marks, remarks FROM results WHERE student_id=? AND subject_id=? AND term_id=?');
$saved->execute([(int) $student['id'], (int) $subject['id'], $termId]);
$result = $saved->fetch();
$key = $student['id'] . '-' . $subject['id'];
?><td><input class="mark-input" type="number" min="0" max="<?= (int) $subject['max_marks'] ?>" step="0.01" name="marks[<?= $key ?>]" value="<?= esc($result ? (string) $result['marks'] : '') ?>" placeholder="0"><input class="remarks-input" type="text" name="remarks[<?= $key ?>]" value="<?= esc($result ? (string) $result['remarks'] : '') ?>" placeholder="Remark"></td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</tbody></table>
<button class="btn primary" type="submit">Save Results</button>
</form>
<?php elseif ($classId && $termId): ?><section class="panel"><p>No active students are assigned to this class.</p></section><?php endif; ?>
</main></div></body></html>
