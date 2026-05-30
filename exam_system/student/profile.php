<?php
require_once '../includes/config.php';
requireStudent();
$pageTitle = 'Profile';
$db = getDB();

$sid = $_SESSION['student_id'];
$student = $db->query("SELECT * FROM students WHERE id=$sid")->fetch_assoc();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $email = sanitize($_POST['email']??'');
    $dept = sanitize($_POST['department']??'');
    $sem = sanitize($_POST['semester']??'');
    if (empty($email)) { $error = 'Email is required.'; }
    else {
        $stmt = $db->prepare("UPDATE students SET email=?, department=?, semester=? WHERE id=?");
        $stmt->bind_param('sssi', $email, $dept, $sem, $sid);
        $stmt->execute();
        $msg = 'Profile updated.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $cur = $_POST['current_password']??'';
    $new = $_POST['new_password']??'';
    $con = $_POST['confirm_password']??'';
    if (!verifyPassword($cur, $student['password'])) { $error = 'Current password incorrect.'; }
    elseif (strlen($new) < 6) { $error = 'New password must be at least 6 characters.'; }
    elseif ($new !== $con) { $error = 'Passwords do not match.'; }
    else {
        $hash = hashPassword($new);
        $db->query("UPDATE students SET password='$hash' WHERE id=$sid");
        $msg = 'Password changed.';
    }
}

$student = $db->query("SELECT * FROM students WHERE id=$sid")->fetch_assoc();
include '../includes/student_header.php';
?>
<div class="page-header">
    <div><div class="page-title">My Profile</div></div>
</div>

<div class="page-body">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <div class="card-title">👤 Profile Information</div>
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                <div class="form-group">
                    <label class="form-label">Student ID</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($student['student_id']) ?>" disabled style="opacity:0.6">
                </div>
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($student['full_name']) ?>" disabled style="opacity:0.6">
                </div>
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($student['username']) ?>" disabled style="opacity:0.6">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($student['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($student['department']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Semester</label>
                    <input type="text" name="semester" class="form-control" value="<?= htmlspecialchars($student['semester']) ?>">
                </div>
                <button type="submit" class="btn btn-primary">💾 Update Profile</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">🔑 Change Password</div>
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-warning">🔒 Change Password</button>
            </form>
        </div>
    </div>
</div>
<?php include '../includes/student_footer.php'; ?>
