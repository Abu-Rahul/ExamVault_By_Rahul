<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Students';
$db = getDB();

$msg = '';
$error = '';
$showAddModal = false;

// Toggle active
if (isset($_GET['toggle'])) {
    $sid = (int)$_GET['toggle'];
    $db->query("UPDATE students SET is_active = NOT is_active WHERE id=$sid");
    $msg = 'Student status updated.';
}

// Delete
if (isset($_GET['delete'])) {
    $sid = (int)$_GET['delete'];
    $db->query("DELETE FROM students WHERE id=$sid");
    $msg = 'Student deleted.';
}

// Add student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $showAddModal = true;

    $stid  = trim($_POST['student_id']  ?? '');
    $uname = trim($_POST['username']    ?? '');
    $fname = trim($_POST['full_name']   ?? '');
    $email = trim($_POST['email']       ?? '');
    $dept  = trim($_POST['department']  ?? '');
    $sem   = trim($_POST['semester']    ?? '');
    $pass  = $_POST['password']         ?? '';   // RAW — never sanitize passwords

    if (empty($stid) || empty($uname) || empty($fname) || empty($email) || empty($pass)) {
        $error = 'All required fields (Student ID, Username, Full Name, Email, Password) must be filled.';
    } elseif (strlen($pass) < 4) {
        $error = 'Password must be at least 4 characters.';
    } else {
        // Check for duplicates first
        $chk = $db->prepare("SELECT id FROM students WHERE student_id=? OR username=? OR email=?");
        $chk->bind_param('sss', $stid, $uname, $email);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();

        if ($existing) {
            $error = 'A student with that Student ID, Username, or Email already exists. Use different values.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO students (student_id, username, password, full_name, email, department, semester) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param('sssssss', $stid, $uname, $hash, $fname, $email, $dept, $sem);
            if ($stmt->execute()) {
                $msg = "Student '{$fname}' added! Login: username = {$uname}  (or Student ID: {$stid}) / password = {$pass}";
                $showAddModal = false;
            } else {
                $error = 'Database error: ' . $db->error;
            }
        }
    }
}

// Reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $reset_sid = (int)($_POST['reset_sid'] ?? 0);
    $newpass   = $_POST['new_password'] ?? '';
    if (strlen($newpass) < 4) {
        $error = 'Password must be at least 4 characters.';
    } else {
        $hash = password_hash($newpass, PASSWORD_BCRYPT);
        $db->query("UPDATE students SET password='$hash' WHERE id=$reset_sid");
        $msg = 'Password reset successfully.';
    }
}

$search = trim($_GET['search'] ?? '');
if ($search) {
    $s = $db->real_escape_string($search);
    $where = "WHERE s.full_name LIKE '%$s%' OR s.student_id LIKE '%$s%' OR s.email LIKE '%$s%' OR s.username LIKE '%$s%'";
} else {
    $where = '';
}

$students = $db->query("
    SELECT s.*,
    (SELECT COUNT(*) FROM exam_attempts ea WHERE ea.student_id=s.id AND ea.status='completed') AS exam_count
    FROM students s $where ORDER BY s.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Students</div>
        <div class="page-subtitle"><?= count($students) ?> registered student(s)</div>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('addModal').style.display='flex'">+ Add Student</button>
</div>

<div class="page-body">
    <?php if ($msg): ?>
    <div class="alert alert-success">✅ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($error && !$showAddModal): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Search -->
    <form method="GET" style="margin-bottom:20px">
        <div class="flex gap-10">
            <input type="text" name="search" class="form-control" placeholder="Search by name, student ID, username or email..." value="<?= htmlspecialchars($search) ?>" style="flex:1">
            <button type="submit" class="btn btn-primary">🔍 Search</button>
            <?php if ($search): ?><a href="students.php" class="btn btn-secondary">Clear</a><?php endif; ?>
        </div>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>#</th><th>Student ID</th><th>Name / Username</th><th>Email</th><th>Dept / Sem</th><th>Exams</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (empty($students)): ?>
            <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text-muted)">
                No students yet. <button class="btn btn-primary btn-sm" onclick="document.getElementById('addModal').style.display='flex'">Add First Student</button>
            </td></tr>
            <?php else: ?>
            <?php foreach ($students as $i => $s): ?>
            <tr>
                <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
                <td><span class="badge badge-purple"><?= htmlspecialchars($s['student_id']) ?></span></td>
                <td>
                    <div style="font-weight:600"><?= htmlspecialchars($s['full_name']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted)">@<?= htmlspecialchars($s['username']) ?></div>
                </td>
                <td style="font-size:13px"><?= htmlspecialchars($s['email']) ?></td>
                <td style="font-size:13px"><?= htmlspecialchars($s['department']) ?><?= $s['semester'] ? ' / ' . htmlspecialchars($s['semester']) : '' ?></td>
                <td><?= $s['exam_count'] ?></td>
                <td><?= $s['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-danger">Inactive</span>' ?></td>
                <td style="font-size:12px;color:var(--text-muted)"><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                <td>
                    <div class="flex gap-10">
                        <a href="?toggle=<?= $s['id'] ?>" class="btn btn-warning btn-sm" title="Toggle active"><?= $s['is_active'] ? '🔒' : '✅' ?></a>
                        <button class="btn btn-secondary btn-sm" onclick="openResetModal(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['full_name'])) ?>')" title="Reset Password">🔑</button>
                        <a href="?delete=<?= $s['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete student <?= htmlspecialchars($s['full_name']) ?>? All their exam data will be permanently lost.">🗑️</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD STUDENT MODAL -->
<div class="modal-overlay" id="addModal" style="display:<?= $showAddModal ? 'flex' : 'none' ?>">
    <div class="modal">
        <div class="modal-title">👤 Add New Student</div>

        <?php if ($error && $showAddModal): ?>
        <div class="alert alert-danger" style="margin-bottom:16px">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="add_student" value="1">
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Student ID *</label>
                    <input type="text" name="student_id" class="form-control"
                           placeholder="e.g. 2003012"
                           value="<?= $showAddModal ? htmlspecialchars($_POST['student_id'] ?? '') : '' ?>"
                           required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Username * (for login)</label>
                    <input type="text" name="username" class="form-control"
                           placeholder="e.g. nafis123"
                           value="<?= $showAddModal ? htmlspecialchars($_POST['username'] ?? '') : '' ?>"
                           required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control"
                           placeholder="Student full name"
                           value="<?= $showAddModal ? htmlspecialchars($_POST['full_name'] ?? '') : '' ?>"
                           required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="student@ruet.ac.bd"
                           value="<?= $showAddModal ? htmlspecialchars($_POST['email'] ?? '') : '' ?>"
                           required autocomplete="off">
                </div>
                <div class="form-group">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control"
                           placeholder="e.g. ECE"
                           value="<?= $showAddModal ? htmlspecialchars($_POST['department'] ?? '') : '' ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Semester</label>
                    <input type="text" name="semester" class="form-control"
                           placeholder="e.g. 5th"
                           value="<?= $showAddModal ? htmlspecialchars($_POST['semester'] ?? '') : '' ?>">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Password * (student uses this to login)</label>
                <input type="text" name="password" class="form-control"
                       placeholder="Set a password (e.g. 12345)"
                       value="<?= $showAddModal ? htmlspecialchars($_POST['password'] ?? '') : '' ?>"
                       required autocomplete="new-password">
                <small style="color:var(--text-muted);font-size:11px;margin-top:4px;display:block">
                    ℹ️ Shown in plain text so you can record it. Stored securely (bcrypt) in the database.
                </small>
            </div>
            <div class="flex gap-10">
                <button type="submit" class="btn btn-primary">✅ Add Student</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('addModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- RESET PASSWORD MODAL -->
<div class="modal-overlay" id="resetModal" style="display:none">
    <div class="modal" style="max-width:420px">
        <div class="modal-title">🔑 Reset Password</div>
        <p style="color:var(--text-muted);margin-bottom:20px" id="resetStudentName"></p>
        <form method="POST">
            <input type="hidden" name="reset_password" value="1">
            <input type="hidden" name="reset_sid" id="resetSid">
            <div class="form-group">
                <label class="form-label">New Password *</label>
                <input type="text" name="new_password" class="form-control" placeholder="Enter new password (min 4 chars)" required>
            </div>
            <div class="flex gap-10">
                <button type="submit" class="btn btn-warning">🔑 Reset Password</button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('resetModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(id, name) {
    document.getElementById('resetSid').value = id;
    document.getElementById('resetStudentName').textContent = 'Resetting password for: ' + name;
    document.getElementById('resetModal').style.display = 'flex';
}
document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.style.display = 'none'; });
});
</script>
<?php include '../includes/admin_footer.php'; ?>
