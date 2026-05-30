<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Subjects';
$db = getDB();

$msg = '';
$error = '';

// Add/Edit subject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = sanitize($_POST['subject_code'] ?? '');
    $name = sanitize($_POST['subject_name'] ?? '');
    $dept = sanitize($_POST['department'] ?? '');
    $desc = sanitize($_POST['description'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if (empty($code) || empty($name)) {
        $error = 'Subject code and name are required.';
    } else {
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE subjects SET subject_code=?, subject_name=?, department=?, description=? WHERE id=?");
            $stmt->bind_param('ssssi', $code, $name, $dept, $desc, $id);
        } else {
            $stmt = $db->prepare("INSERT INTO subjects (subject_code, subject_name, department, description, created_by) VALUES (?,?,?,?,?)");
            $admin_id = $_SESSION['admin_id'];
            $stmt->bind_param('ssssi', $code, $name, $dept, $desc, $admin_id);
        }
        if ($stmt->execute()) {
            $msg = $id ? 'Subject updated successfully.' : 'Subject added successfully.';
        } else {
            $error = 'Error: ' . $db->error;
        }
    }
}

// Delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $db->query("DELETE FROM subjects WHERE id=$did");
    $msg = 'Subject deleted.';
}

// Edit load
$editSubject = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $editSubject = $db->query("SELECT * FROM subjects WHERE id=$eid")->fetch_assoc();
}

$subjects = $db->query("
    SELECT s.*, a.full_name as admin_name,
    (SELECT COUNT(*) FROM exams e WHERE e.subject_id = s.id) as exam_count
    FROM subjects s LEFT JOIN admins a ON s.created_by = a.id
    ORDER BY s.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Subjects</div>
        <div class="page-subtitle">Manage course subjects</div>
    </div>
</div>

<div class="page-body">
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <div class="card-title"><?= $editSubject ? '✏️ Edit Subject' : '➕ Add New Subject' ?></div>
            <form method="POST">
                <?php if ($editSubject): ?><input type="hidden" name="id" value="<?= $editSubject['id'] ?>"><?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Subject Code *</label>
                    <input type="text" name="subject_code" class="form-control" placeholder="e.g. ECE-301" value="<?= htmlspecialchars($editSubject['subject_code']??'') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject Name *</label>
                    <input type="text" name="subject_name" class="form-control" placeholder="e.g. Digital Electronics" value="<?= htmlspecialchars($editSubject['subject_name']??'') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control" placeholder="e.g. ECE" value="<?= htmlspecialchars($editSubject['department']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" placeholder="Brief description..."><?= htmlspecialchars($editSubject['description']??'') ?></textarea>
                </div>
                <div class="flex gap-10">
                    <button type="submit" class="btn btn-primary"><?= $editSubject ? '💾 Update' : '➕ Add Subject' ?></button>
                    <?php if ($editSubject): ?><a href="subjects.php" class="btn btn-secondary">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-title">📚 All Subjects (<?= count($subjects) ?>)</div>
            <?php if (empty($subjects)): ?>
            <div class="empty-state"><div class="empty-icon">📚</div><div class="empty-text">No subjects added yet</div></div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Code</th><th>Subject</th><th>Dept</th><th>Exams</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach($subjects as $s): ?>
                    <tr>
                        <td><span class="badge badge-info"><?= htmlspecialchars($s['subject_code']) ?></span></td>
                        <td><?= htmlspecialchars($s['subject_name']) ?></td>
                        <td style="color:var(--text-muted)"><?= htmlspecialchars($s['department']) ?></td>
                        <td><?= $s['exam_count'] ?></td>
                        <td>
                            <a href="?edit=<?= $s['id'] ?>" class="btn btn-secondary btn-sm">✏️</a>
                            <a href="?delete=<?= $s['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete this subject? All related exams will be deleted too.">🗑️</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../includes/admin_footer.php'; ?>
