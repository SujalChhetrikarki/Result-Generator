<?php
require_once __DIR__ . '/config.php';

if (!isset($pdo)) {
    exit;
}

$user = currentUser();
if ($user) {
    header('Location: ' . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
} else {
    header('Location: login.php');
}
exit;
