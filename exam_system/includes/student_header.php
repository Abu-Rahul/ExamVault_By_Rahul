<?php
if (!isset($pageTitle)) $pageTitle = 'Dashboard';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?> — ExamVault</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎓</text></svg>">
</head>
<body>
<div class="wrapper">
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-text">ExamVault</div>
        <div class="logo-sub">Student Portal</div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-title">Overview</div>
        <a href="<?= SITE_URL ?>/student/dashboard.php" class="nav-item <?= $currentPage=='dashboard.php'?'active':'' ?>">
            <span class="nav-icon">🏠</span> Dashboard
        </a>

        <div class="nav-section-title">Exams</div>
        <a href="<?= SITE_URL ?>/student/available_exams.php" class="nav-item <?= $currentPage=='available_exams.php'?'active':'' ?>">
            <span class="nav-icon">📝</span> Available Exams
        </a>
        <a href="<?= SITE_URL ?>/student/my_results.php" class="nav-item <?= $currentPage=='my_results.php'?'active':'' ?>">
            <span class="nav-icon">🏆</span> My Results
        </a>

        <div class="nav-section-title">Account</div>
        <a href="<?= SITE_URL ?>/student/profile.php" class="nav-item <?= $currentPage=='profile.php'?'active':'' ?>">
            <span class="nav-icon">👤</span> Profile
        </a>
        <a href="<?= SITE_URL ?>/student/logout.php" class="nav-item">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['student_name']??'S',0,1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['student_name']??'Student') ?></div>
                <div class="user-role"><?= htmlspecialchars($_SESSION['student_dept']??'') ?></div>
            </div>
        </div>
    </div>
</aside>
<div class="main-content">
