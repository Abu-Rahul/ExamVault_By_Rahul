<?php
require_once '../includes/config.php';

if (isStudentLoggedIn()) {
    redirect(SITE_URL . '/student/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');   // trim only, no htmlspecialchars
    $password = $_POST['password']     ?? '';     // RAW — never sanitize passwords

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username/ID and password.';
    } else {
        $db = getDB();
        // Allow login with either username OR student_id
        $stmt = $db->prepare("SELECT * FROM students WHERE (username = ? OR student_id = ?) LIMIT 1");
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();

        if ($student && !$student['is_active']) {
            $error = 'Your account is inactive. Please contact the administrator.';
        } elseif ($student && password_verify($password, $student['password'])) {
            $_SESSION['student_id']   = $student['id'];
            $_SESSION['student_name'] = $student['full_name'];
            $_SESSION['student_dept'] = $student['department'];
            $_SESSION['student_sid']  = $student['student_id'];
            redirect(SITE_URL . '/student/dashboard.php');
        } else {
            $error = 'Invalid username/ID or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Login — ExamVault</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-container fade-in">
        <div class="login-logo">
            <span class="logo-main">🎓 ExamVault</span>
            <div class="logo-owner">Abu Rahul Nafis · ECE · RUET</div>
        </div>

        <div class="login-title">Student Portal</div>
        <div class="login-subtitle">Sign in with your Student ID or username</div>

        <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label class="form-label">Student ID or Username</label>
                <input type="text" name="username" class="form-control"
                       placeholder="Enter your Student ID or username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Enter your password"
                       required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary w-full" style="justify-content:center;margin-top:8px">
                🚀 Sign In
            </button>
        </form>

        <div style="text-align:center;margin-top:24px">
            <a href="<?= SITE_URL ?>/admin/login.php" style="color:var(--text-muted);font-size:13px;text-decoration:none">
                Admin portal →
            </a>
        </div>

        <div style="text-align:center;margin-top:16px;font-size:12px;color:var(--text-muted)">
            Secure Online Exam Management System<br>
            <strong style="color:var(--accent)">ExamVault</strong> · <?= SITE_DEPT ?>
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
