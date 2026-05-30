<?php
require_once '../includes/config.php';

if (isAdminLoggedIn()) {
    redirect(SITE_URL . '/admin/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');   // trim only
    $password = $_POST['password']     ?? '';     // RAW — never sanitize passwords

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_name']  = $admin['full_name'];
            $_SESSION['admin_email'] = $admin['email'];
            redirect(SITE_URL . '/admin/dashboard.php');
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — ExamVault</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-container fade-in">
        <div class="login-logo">
            <span class="logo-main">🎓 ExamVault</span>
            <div class="logo-owner">Abu Rahul Nafis · ECE · RUET</div>
        </div>

        <div class="login-title">Admin Portal</div>
        <div class="login-subtitle">Sign in to manage the exam system</div>

        <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control"
                       placeholder="Enter admin username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Enter password"
                       required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary w-full" style="justify-content:center;margin-top:8px">
                🔐 Sign In as Admin
            </button>
        </form>

        <div style="text-align:center;margin-top:24px">
            <a href="<?= SITE_URL ?>/student/login.php" style="color:var(--text-muted);font-size:13px;text-decoration:none">
                Student portal →
            </a>
        </div>

        <div style="margin-top:20px;padding:12px;background:var(--bg-secondary);border-radius:10px;border:1px solid var(--border);font-size:12px;color:var(--text-muted);text-align:center">
            Default credentials: <strong style="color:var(--accent)">admin</strong> / <strong style="color:var(--accent)">password</strong>
        </div>
    </div>
</div>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
