<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Profile';
$db = getDB();

$admin_id = $_SESSION['admin_id'];
$admin = $db->query("SELECT * FROM admins WHERE id=$admin_id")->fetch_assoc();
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['full_name']??'');
    $email = sanitize($_POST['email']??'');
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } else {
        $stmt = $db->prepare("UPDATE admins SET full_name=?, email=? WHERE id=?");
        $stmt->bind_param('ssi', $name, $email, $admin_id);
        $stmt->execute();
        $_SESSION['admin_name'] = $name;
        $msg = 'Profile updated.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password']??'';
    $new = $_POST['new_password']??'';
    $confirm = $_POST['confirm_password']??'';
    if (!verifyPassword($current, $admin['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = hashPassword($new);
        $db->query("UPDATE admins SET password='$hash' WHERE id=$admin_id");
        $msg = 'Password changed successfully.';
    }
}

$admin = $db->query("SELECT * FROM admins WHERE id=$admin_id")->fetch_assoc();
include '../includes/admin_header.php';
?>
<div class="page-header">
    <div><div class="page-title">Profile Settings</div></div>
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
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($admin['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($admin['username']) ?>" disabled style="opacity:0.6">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email']) ?>" required>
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

            <div class="divider"></div>
            <div style="padding:16px;background:var(--bg-secondary);border-radius:10px;border:1px solid var(--border)">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;font-family:var(--font-mono)">SYSTEM OWNER</div>
                <div style="font-weight:700"><?= SITE_OWNER ?></div>
                <div style="font-size:13px;color:var(--text-muted)"><?= SITE_DEPT ?></div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
