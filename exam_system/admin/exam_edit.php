<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Edit Exam';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(SITE_URL . '/admin/exams.php');

$exam = $db->query("SELECT * FROM exams WHERE id=$id")->fetch_assoc();
if (!$exam) redirect(SITE_URL . '/admin/exams.php');

$error = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = (int)$_POST['subject_id'];
    $title = sanitize($_POST['exam_title']);
    $desc = sanitize($_POST['description']??'');
    $total_marks = (int)$_POST['total_marks'];
    $pass_marks = (int)$_POST['pass_marks'];
    $duration = (int)$_POST['duration_minutes'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];
    $shuffle_q = isset($_POST['shuffle_questions']) ? 1 : 0;
    $shuffle_o = isset($_POST['shuffle_options']) ? 1 : 0;
    $show_result = isset($_POST['show_result_immediately']) ? 1 : 0;
    $attempts = (int)($_POST['allowed_attempts']??1);
    $published = isset($_POST['is_published']) ? 1 : 0;

    if (!$subject_id || empty($title) || !$total_marks || !$pass_marks || !$duration || empty($start) || empty($end)) {
        $error = 'Please fill all required fields.';
    } else {
        $stmt = $db->prepare("UPDATE exams SET subject_id=?, exam_title=?, description=?, total_marks=?, pass_marks=?, duration_minutes=?, start_time=?, end_time=?, shuffle_questions=?, shuffle_options=?, show_result_immediately=?, allowed_attempts=?, is_published=? WHERE id=?");
        $stmt->bind_param('ississssiiiiii', $subject_id, $title, $desc, $total_marks, $pass_marks, $duration, $start, $end, $shuffle_q, $shuffle_o, $show_result, $attempts, $published, $id);
        if ($stmt->execute()) {
            $msg = 'Exam updated successfully!';
            $exam = $db->query("SELECT * FROM exams WHERE id=$id")->fetch_assoc();
        } else {
            $error = 'Update failed: ' . $db->error;
        }
    }
}

$subjects = $db->query("SELECT * FROM subjects ORDER BY subject_name")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Edit Exam</div>
        <div class="page-subtitle"><?= htmlspecialchars($exam['exam_title']) ?></div>
    </div>
    <div class="flex gap-10">
        <a href="questions.php?exam_id=<?= $id ?>" class="btn btn-primary">❓ Manage Questions</a>
        <a href="exams.php" class="btn btn-secondary">← Back</a>
    </div>
</div>

<div class="page-body">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <form method="POST">
        <div class="grid-2">
            <div class="card">
                <div class="card-title">📋 Basic Information</div>
                <div class="form-group">
                    <label class="form-label">Subject *</label>
                    <select name="subject_id" class="form-control" required>
                        <?php foreach($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $s['id']==$exam['subject_id']?'selected':'' ?>><?= htmlspecialchars($s['subject_code'] . ' - ' . $s['subject_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Exam Title *</label>
                    <input type="text" name="exam_title" class="form-control" value="<?= htmlspecialchars($exam['exam_title']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"><?= htmlspecialchars($exam['description']) ?></textarea>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Total Marks *</label>
                        <input type="number" name="total_marks" class="form-control" value="<?= $exam['total_marks'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pass Marks *</label>
                        <input type="number" name="pass_marks" class="form-control" value="<?= $exam['pass_marks'] ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Duration (minutes) *</label>
                    <input type="number" name="duration_minutes" class="form-control" value="<?= $exam['duration_minutes'] ?>" required>
                </div>
            </div>
            <div class="card">
                <div class="card-title">⏰ Schedule & Settings</div>
                <div class="form-group">
                    <label class="form-label">Start Time *</label>
                    <input type="datetime-local" name="start_time" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($exam['start_time'])) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">End Time *</label>
                    <input type="datetime-local" name="end_time" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($exam['end_time'])) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Allowed Attempts</label>
                    <select name="allowed_attempts" class="form-control">
                        <?php foreach([1,2,3,99] as $a): ?>
                        <option value="<?= $a ?>" <?= $exam['allowed_attempts']==$a?'selected':'' ?>><?= $a==99?'Unlimited':$a ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="divider"></div>
                <div style="display:flex;flex-direction:column;gap:12px">
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="shuffle_questions" <?= $exam['shuffle_questions']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Shuffle questions</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="shuffle_options" <?= $exam['shuffle_options']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Shuffle answer options</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="show_result_immediately" <?= $exam['show_result_immediately']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Show result immediately</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="is_published" <?= $exam['is_published']?'checked':'' ?> style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Published (visible to students)</span>
                    </label>
                </div>
                <div class="divider"></div>
                <button type="submit" class="btn btn-primary w-full" style="justify-content:center">💾 Save Changes</button>
            </div>
        </div>
    </form>
</div>
<?php include '../includes/admin_footer.php'; ?>
