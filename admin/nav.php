<?php
$base = '../';
$active = $active ?? '';
?>
<aside class="sidebar">
    <div class="sidebar-brand"><span class="brand-mark small">DR</span><span>Result System</span></div>
    <nav>
        <a class="<?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
        <a class="<?= $active === 'classes' ? 'active' : '' ?>" href="classes.php">Classes</a>
        <a class="<?= $active === 'students' ? 'active' : '' ?>" href="students.php">Students</a>
        <a class="<?= $active === 'subjects' ? 'active' : '' ?>" href="subjects.php">Subjects</a>
        <a class="<?= $active === 'terms' ? 'active' : '' ?>" href="terms.php">Terms</a>
        <a class="<?= $active === 'results' ? 'active' : '' ?>" href="results.php">Enter Results</a>
        <a class="<?= $active === 'attendance' ? 'active' : '' ?>" href="attendance.php">Attendance</a>
        <a class="<?= $active === 'view-results' ? 'active' : '' ?>" href="view-results.php">View Results</a>
    </nav>
    <a class="logout" href="../logout.php" aria-label="Log out of the result system">Logout</a>
</aside>
