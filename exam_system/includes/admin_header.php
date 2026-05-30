<?php
if (!isset($pageTitle)) $pageTitle = 'Dashboard';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?> — ExamVault Admin</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎓</text></svg>">
</head>
<body>
<div class="wrapper">
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-text">ExamVault</div>
        <div class="logo-sub">Admin Panel</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">Overview</div>
        <a href="<?= SITE_URL ?>/admin/dashboard.php" class="nav-item <?= $currentPage=='dashboard.php'?'active':'' ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>

        <div class="nav-section-title">Exam Management</div>
        <a href="<?= SITE_URL ?>/admin/subjects.php" class="nav-item <?= $currentPage=='subjects.php'?'active':'' ?>">
            <span class="nav-icon">📚</span> Subjects
        </a>
        <a href="<?= SITE_URL ?>/admin/exams.php" class="nav-item <?= $currentPage=='exams.php'||$currentPage=='exam_add.php'||$currentPage=='exam_edit.php'?'active':'' ?>">
            <span class="nav-icon">📝</span> Exams
        </a>
        <a href="<?= SITE_URL ?>/admin/questions.php" class="nav-item <?= $currentPage=='questions.php'||$currentPage=='question_add.php'?'active':'' ?>">
            <span class="nav-icon">❓</span> Questions
        </a>

        <div class="nav-section-title">Students</div>
        <a href="<?= SITE_URL ?>/admin/students.php" class="nav-item <?= $currentPage=='students.php'?'active':'' ?>">
            <span class="nav-icon">👥</span> Students
        </a>
        <a href="<?= SITE_URL ?>/admin/enrollments.php" class="nav-item <?= $currentPage=='enrollments.php'?'active':'' ?>">
            <span class="nav-icon">📋</span> Enrollments
        </a>

        <div class="nav-section-title">Reports</div>
        <a href="<?= SITE_URL ?>/admin/results.php" class="nav-item <?= $currentPage=='results.php'?'active':'' ?>">
            <span class="nav-icon">🏆</span> Results & Reports
        </a>
        <a href="<?= SITE_URL ?>/admin/notifications.php" class="nav-item <?= $currentPage=='notifications.php'?'active':'' ?>">
            <span class="nav-icon">🔔</span> Notifications
        </a>

        <div class="nav-section-title">System</div>
        <a href="<?= SITE_URL ?>/admin/profile.php" class="nav-item <?= $currentPage=='profile.php'?'active':'' ?>">
            <span class="nav-icon">⚙️</span> Profile
        </a>
        <a href="<?= SITE_URL ?>/admin/logout.php" class="nav-item">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['admin_name']??'A',0,1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['admin_name']??'Admin') ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
    </div>
</aside>
<div class="main-content">
