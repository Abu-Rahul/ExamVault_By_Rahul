<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Create Exam';
$db = getDB();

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
        $error = 'Please fill in all required fields.';
    } elseif ($pass_marks > $total_marks) {
        $error = 'Pass marks cannot be greater than total marks.';
    } elseif (strtotime($end) <= strtotime($start)) {
        $error = 'End time must be after start time.';
    } else {
        $admin_id = $_SESSION['admin_id'];
        $stmt = $db->prepare("INSERT INTO exams (subject_id, exam_title, description, total_marks, pass_marks, duration_minutes, start_time, end_time, shuffle_questions, shuffle_options, show_result_immediately, allowed_attempts, is_published, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ississssiiiiii', $subject_id, $title, $desc, $total_marks, $pass_marks, $duration, $start, $end, $shuffle_q, $shuffle_o, $show_result, $attempts, $published, $admin_id);
        if ($stmt->execute()) {
            $new_id = $db->insert_id;
            redirect(SITE_URL . '/admin/questions.php?exam_id=' . $new_id . '&new=1');
        } else {
            $error = 'Failed to create exam: ' . $db->error;
        }
    }
}

$subjects = $db->query("SELECT * FROM subjects ORDER BY subject_name")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Create New Exam</div>
        <div class="page-subtitle">Set up exam details and schedule</div>
    </div>
    <a href="exams.php" class="btn btn-secondary">← Back to Exams</a>
</div>

<div class="page-body">
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <?php if (empty($subjects)): ?>
    <div class="alert alert-warning">⚠️ No subjects found. <a href="subjects.php" style="color:var(--warning)">Please add a subject first.</a></div>
    <?php else: ?>
    <form method="POST">
        <div class="grid-2">
            <div class="card">
                <div class="card-title">📋 Basic Information</div>

                <div class="form-group">
                    <label class="form-label">Subject *</label>
                    <select name="subject_id" class="form-control" required>
                        <option value="">— Select Subject —</option>
                        <?php foreach($subjects as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['subject_code'] . ' - ' . $s['subject_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Exam Title *</label>
                    <input type="text" name="exam_title" class="form-control" placeholder="e.g. Mid-Semester Exam 2025" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" placeholder="Exam instructions or description..."></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Total Marks *</label>
                        <input type="number" name="total_marks" class="form-control" min="1" placeholder="100" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pass Marks *</label>
                        <input type="number" name="pass_marks" class="form-control" min="1" placeholder="40" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Duration (minutes) *</label>
                    <input type="number" name="duration_minutes" class="form-control" min="5" placeholder="60" required>
                </div>
            </div>

            <div class="card">
                <div class="card-title">⏰ Schedule & Settings</div>

                <div class="form-group">
                    <label class="form-label">Start Date & Time *</label>
                    <input type="datetime-local" name="start_time" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">End Date & Time *</label>
                    <input type="datetime-local" name="end_time" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Allowed Attempts</label>
                    <select name="allowed_attempts" class="form-control">
                        <option value="1">1 (default)</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="99">Unlimited</option>
                    </select>
                </div>

                <div class="divider"></div>
                <div class="card-title">🔧 Options</div>

                <div style="display:flex;flex-direction:column;gap:12px">
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="shuffle_questions" checked style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Shuffle questions</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="shuffle_options" checked style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Shuffle answer options</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="show_result_immediately" checked style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Show result immediately after exam</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                        <input type="checkbox" name="is_published" style="width:16px;height:16px;accent-color:var(--accent)">
                        <span style="font-size:14px">Publish exam (visible to students)</span>
                    </label>
                </div>

                <div class="divider"></div>
                <button type="submit" class="btn btn-primary w-full" style="justify-content:center">
                    ✅ Create Exam & Add Questions →
                </button>
            </div>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php include '../includes/admin_footer.php'; ?>
