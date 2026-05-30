<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Notifications';
$db = getDB();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']??'');
    $message = sanitize($_POST['message']??'');
    $target = sanitize($_POST['target']??'all');
    $target_student = (int)($_POST['target_student_id']??0);
    $admin_id = $_SESSION['admin_id'];

    if (empty($title) || empty($message)) {
        $error = 'Title and message are required.';
    } else {
        $stmt = $db->prepare("INSERT INTO notifications (title, message, target, target_student_id, created_by) VALUES (?,?,?,?,?)");
        $tsid = $target === 'specific' ? $target_student : null;
        $stmt->bind_param('sssii', $title, $message, $target, $tsid, $admin_id);
        $stmt->execute();
        $msg = 'Notification sent!';
    }
}

if (isset($_GET['delete'])) {
    $db->query("DELETE FROM notifications WHERE id=".(int)$_GET['delete']);
    $msg = 'Notification deleted.';
}

$notifs = $db->query("
    SELECT n.*, a.full_name as admin_name,
    s.full_name as student_name
    FROM notifications n
    LEFT JOIN admins a ON n.created_by = a.id
    LEFT JOIN students s ON n.target_student_id = s.id
    ORDER BY n.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

$students = $db->query("SELECT id, full_name, student_id FROM students WHERE is_active=1 ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Notifications</div>
        <div class="page-subtitle">Send announcements to students</div>
    </div>
</div>

<div class="page-body">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <div class="card-title">🔔 Send Notification</div>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="Notification title" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message *</label>
                    <textarea name="message" class="form-control" rows="4" placeholder="Write your message..." required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Send To</label>
                    <select name="target" class="form-control" id="targetSelect" onchange="toggleStudentSelect(this.value)">
                        <option value="all">All Students</option>
                        <option value="specific">Specific Student</option>
                    </select>
                </div>
                <div class="form-group" id="studentSelectDiv" style="display:none">
                    <label class="form-label">Select Student</label>
                    <select name="target_student_id" class="form-control">
                        <option value="">— Select Student —</option>
                        <?php foreach($students as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['student_id'] . ' - ' . $s['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">📤 Send Notification</button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">📬 Sent Notifications</div>
            <?php if (empty($notifs)): ?>
            <div class="empty-state"><div class="empty-icon">🔔</div><div class="empty-text">No notifications sent yet</div></div>
            <?php else: ?>
            <div style="max-height:500px;overflow-y:auto">
            <?php foreach($notifs as $n): ?>
            <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:10px">
                <div class="flex-between" style="margin-bottom:6px">
                    <div style="font-weight:600;font-size:14px"><?= htmlspecialchars($n['title']) ?></div>
                    <div class="flex gap-10">
                        <?php if ($n['target']==='all'): ?>
                        <span class="badge badge-info">All</span>
                        <?php else: ?>
                        <span class="badge badge-purple">Specific</span>
                        <?php endif; ?>
                        <a href="?delete=<?= $n['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete?">🗑️</a>
                    </div>
                </div>
                <div style="font-size:13px;color:var(--text-secondary);margin-bottom:6px"><?= htmlspecialchars($n['message']) ?></div>
                <div style="font-size:11px;color:var(--text-muted)">
                    <?= $n['student_name'] ? 'To: ' . htmlspecialchars($n['student_name']) . ' · ' : '' ?>
                    <?= timeAgo($n['created_at']) ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleStudentSelect(val) {
    document.getElementById('studentSelectDiv').style.display = val === 'specific' ? 'block' : 'none';
}
</script>
<?php include '../includes/admin_footer.php'; ?>
