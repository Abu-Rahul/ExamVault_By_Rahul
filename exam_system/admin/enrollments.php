<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Enrollments';
$db = getDB();

$msg = '';
$error = '';

// Enroll student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    $sid = (int)$_POST['student_id'];
    $eid = (int)$_POST['exam_id'];
    if ($sid && $eid) {
        $stmt = $db->prepare("INSERT IGNORE INTO enrollments (student_id, exam_id) VALUES (?,?)");
        $stmt->bind_param('ii', $sid, $eid);
        $stmt->execute();
        $msg = $stmt->affected_rows > 0 ? 'Student enrolled successfully.' : 'Already enrolled.';
    }
}

// Bulk enroll all students in exam
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_enroll'])) {
    $eid = (int)$_POST['bulk_exam_id'];
    if ($eid) {
        $students_all = $db->query("SELECT id FROM students WHERE is_active=1")->fetch_all(MYSQLI_ASSOC);
        $count = 0;
        foreach($students_all as $s) {
            $sid = $s['id'];
            $db->query("INSERT IGNORE INTO enrollments (student_id, exam_id) VALUES ($sid, $eid)");
            if ($db->affected_rows > 0) $count++;
        }
        $msg = "Enrolled $count students in the exam.";
    }
}

// Remove enrollment
if (isset($_GET['remove'])) {
    $rid = (int)$_GET['remove'];
    $db->query("DELETE FROM enrollments WHERE id=$rid");
    $msg = 'Enrollment removed.';
}

$students = $db->query("SELECT * FROM students WHERE is_active=1 ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);
$exams = $db->query("SELECT e.*, s.subject_name FROM exams e JOIN subjects s ON e.subject_id=s.id ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$enrollments = $db->query("
    SELECT en.id, s.full_name, s.student_id as sid, e.exam_title, subj.subject_name, en.enrolled_at
    FROM enrollments en
    JOIN students s ON en.student_id = s.id
    JOIN exams e ON en.exam_id = e.id
    JOIN subjects subj ON e.subject_id = subj.id
    ORDER BY en.enrolled_at DESC LIMIT 100
")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Enrollments</div>
        <div class="page-subtitle">Manage student exam access</div>
    </div>
</div>

<div class="page-body">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <div class="grid-2 mb-20">
        <!-- Enroll Individual -->
        <div class="card">
            <div class="card-title">➕ Enroll Student</div>
            <form method="POST">
                <input type="hidden" name="enroll" value="1">
                <div class="form-group">
                    <label class="form-label">Student</label>
                    <select name="student_id" class="form-control" required>
                        <option value="">— Select Student —</option>
                        <?php foreach($students as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['student_id'] . ' - ' . $s['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Exam</label>
                    <select name="exam_id" class="form-control" required>
                        <option value="">— Select Exam —</option>
                        <?php foreach($exams as $ex): ?>
                        <option value="<?= $ex['id'] ?>"><?= htmlspecialchars($ex['exam_title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Enroll Student</button>
            </form>
        </div>

        <!-- Bulk Enroll -->
        <div class="card">
            <div class="card-title">👥 Bulk Enroll All Active Students</div>
            <p style="color:var(--text-muted);font-size:13px;margin-bottom:16px">Enroll all currently active students in a selected exam at once.</p>
            <form method="POST">
                <input type="hidden" name="bulk_enroll" value="1">
                <div class="form-group">
                    <label class="form-label">Select Exam</label>
                    <select name="bulk_exam_id" class="form-control" required>
                        <option value="">— Select Exam —</option>
                        <?php foreach($exams as $ex): ?>
                        <option value="<?= $ex['id'] ?>"><?= htmlspecialchars($ex['exam_title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-success" data-confirm="Enroll ALL active students?">Bulk Enroll All Students</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-title">📋 Recent Enrollments</div>
        <?php if (empty($enrollments)): ?>
        <div class="empty-state"><div class="empty-icon">📋</div><div class="empty-text">No enrollments yet</div></div>
        <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Student</th><th>Exam</th><th>Subject</th><th>Enrolled</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach($enrollments as $en): ?>
                <tr>
                    <td>
                        <span class="badge badge-purple"><?= htmlspecialchars($en['sid']) ?></span>
                        <?= htmlspecialchars($en['full_name']) ?>
                    </td>
                    <td><?= htmlspecialchars($en['exam_title']) ?></td>
                    <td><?= htmlspecialchars($en['subject_name']) ?></td>
                    <td style="font-size:12px;color:var(--text-muted)"><?= date('M d, Y', strtotime($en['enrolled_at'])) ?></td>
                    <td><a href="?remove=<?= $en['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Remove this enrollment?">Remove</a></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
