<?php
require_once '../includes/config.php';
requireAdmin();
$pageTitle = 'Questions';
$db = getDB();

$exam_id = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$isNew = isset($_GET['new']);
$msg = '';
$error = '';

// Load all exams for dropdown
$exams = $db->query("SELECT e.id, e.exam_title, s.subject_code FROM exams e JOIN subjects s ON e.subject_id=s.id ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$exam = null;
if ($exam_id) {
    $exam = $db->query("SELECT e.*, s.subject_name FROM exams e JOIN subjects s ON e.subject_id=s.id WHERE e.id=$exam_id")->fetch_assoc();
}

// Handle delete
if (isset($_GET['delete'])) {
    $db->query("DELETE FROM questions WHERE id=".(int)$_GET['delete']." AND exam_id=$exam_id");
    $msg = 'Question deleted.';
}

// Handle add/edit question
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_question'])) {
    $qid = (int)($_POST['qid']??0);
    $qtext = trim($_POST['question_text']??'');
    $qtype = sanitize($_POST['question_type']??'mcq');
    $oa = trim($_POST['option_a']??'');
    $ob = trim($_POST['option_b']??'');
    $oc = trim($_POST['option_c']??'');
    $od = trim($_POST['option_d']??'');
    $correct = sanitize($_POST['correct_answer']??'');
    $explain = trim($_POST['explanation']??'');
    $marks = (int)($_POST['marks']??1);

    if (empty($qtext) || empty($correct) || !$exam_id) {
        $error = 'Question text and correct answer are required.';
    } else {
        if ($qid > 0) {
            $stmt = $db->prepare("UPDATE questions SET question_text=?, question_type=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_answer=?, explanation=?, marks=? WHERE id=? AND exam_id=?");
            $stmt->bind_param('sssssssiii', $qtext, $qtype, $oa, $ob, $oc, $od, $correct, $explain, $marks, $qid, $exam_id);
        } else {
            $stmt = $db->prepare("INSERT INTO questions (exam_id, question_text, question_type, option_a, option_b, option_c, option_d, correct_answer, explanation, marks) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('issssssssi', $exam_id, $qtext, $qtype, $oa, $ob, $oc, $od, $correct, $explain, $marks);
        }
        if ($stmt->execute()) {
            $msg = $qid ? 'Question updated!' : 'Question added!';
        } else {
            $error = 'Error: ' . $db->error;
        }
    }
}

$editQ = null;
if (isset($_GET['edit_q'])) {
    $editQ = $db->query("SELECT * FROM questions WHERE id=".(int)$_GET['edit_q']." AND exam_id=$exam_id")->fetch_assoc();
}

$questions = $exam_id ? $db->query("SELECT * FROM questions WHERE exam_id=$exam_id ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC) : [];
$totalMarks = array_sum(array_column($questions, 'marks'));

include '../includes/admin_header.php';
?>
<div class="page-header">
    <div>
        <div class="page-title">Questions Manager</div>
        <div class="page-subtitle"><?= $exam ? htmlspecialchars($exam['exam_title']) : 'Select an exam to manage questions' ?></div>
    </div>
    <?php if ($exam_id): ?>
    <div class="flex gap-10">
        <span class="badge badge-info" style="font-size:13px;padding:8px 14px"><?= count($questions) ?> questions · <?= $totalMarks ?> marks</span>
        <a href="exam_edit.php?id=<?= $exam_id ?>" class="btn btn-secondary">✏️ Edit Exam</a>
    </div>
    <?php endif; ?>
</div>

<div class="page-body">
    <?php if ($isNew): ?>
    <div class="alert alert-success">✅ Exam created! Now add questions below.</div>
    <?php endif; ?>
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger">⚠️ <?= $error ?></div><?php endif; ?>

    <!-- Exam Selector -->
    <?php if (!$exam_id || empty($exams)): ?>
    <div class="card mb-20">
        <div class="card-title">📝 Select Exam</div>
        <div class="form-group">
            <label class="form-label">Choose Exam</label>
            <select class="form-control" onchange="if(this.value) window.location='questions.php?exam_id='+this.value">
                <option value="">— Select an exam —</option>
                <?php foreach($exams as $ex): ?>
                <option value="<?= $ex['id'] ?>" <?= $ex['id']==$exam_id?'selected':'' ?>>[<?= htmlspecialchars($ex['subject_code']) ?>] <?= htmlspecialchars($ex['exam_title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (empty($exams)): ?>
        <div class="alert alert-warning">No exams found. <a href="exam_add.php">Create an exam first →</a></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($exam_id && $exam): ?>
    <!-- Exam selector dropdown (compact) -->
    <div class="flex-between mb-20">
        <select class="form-control" style="max-width:400px" onchange="if(this.value) window.location='questions.php?exam_id='+this.value">
            <?php foreach($exams as $ex): ?>
            <option value="<?= $ex['id'] ?>" <?= $ex['id']==$exam_id?'selected':'' ?>>[<?= htmlspecialchars($ex['subject_code']) ?>] <?= htmlspecialchars($ex['exam_title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="grid-2">
        <!-- Add/Edit Question Form -->
        <div class="card" id="questionForm">
            <div class="card-title"><?= $editQ ? '✏️ Edit Question' : '➕ Add Question' ?></div>
            <form method="POST">
                <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
                <input type="hidden" name="save_question" value="1">
                <?php if ($editQ): ?><input type="hidden" name="qid" value="<?= $editQ['id'] ?>"><?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Question Type</label>
                    <select name="question_type" class="form-control" id="questionType" onchange="toggleOptions(this.value)">
                        <option value="mcq" <?= ($editQ['question_type']??'mcq')==='mcq'?'selected':'' ?>>Multiple Choice (MCQ)</option>
                        <option value="true_false" <?= ($editQ['question_type']??'')==='true_false'?'selected':'' ?>>True / False</option>
                        <option value="short" <?= ($editQ['question_type']??'')==='short'?'selected':'' ?>>Short Answer</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Question Text *</label>
                    <textarea name="question_text" class="form-control" rows="3" placeholder="Enter the question..." required><?= htmlspecialchars($editQ['question_text']??'') ?></textarea>
                </div>

                <div id="optionsSection">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Option A</label>
                            <input type="text" name="option_a" class="form-control" placeholder="Option A" value="<?= htmlspecialchars($editQ['option_a']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option B</label>
                            <input type="text" name="option_b" class="form-control" placeholder="Option B" value="<?= htmlspecialchars($editQ['option_b']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option C</label>
                            <input type="text" name="option_c" class="form-control" placeholder="Option C" value="<?= htmlspecialchars($editQ['option_c']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Option D</label>
                            <input type="text" name="option_d" class="form-control" placeholder="Option D" value="<?= htmlspecialchars($editQ['option_d']??'') ?>">
                        </div>
                    </div>
                </div>

                <div id="trueFalseSection" style="display:none">
                    <!-- handled by correct answer field -->
                </div>

                <div class="form-group">
                    <label class="form-label">Correct Answer *</label>
                    <select name="correct_answer" class="form-control" id="correctAnswerSelect">
                        <option value="">— Select correct answer —</option>
                        <option value="A" <?= ($editQ['correct_answer']??'')==='A'?'selected':'' ?>>A</option>
                        <option value="B" <?= ($editQ['correct_answer']??'')==='B'?'selected':'' ?>>B</option>
                        <option value="C" <?= ($editQ['correct_answer']??'')==='C'?'selected':'' ?>>C</option>
                        <option value="D" <?= ($editQ['correct_answer']??'')==='D'?'selected':'' ?>>D</option>
                        <option value="True" <?= ($editQ['correct_answer']??'')==='True'?'selected':'' ?>>True</option>
                        <option value="False" <?= ($editQ['correct_answer']??'')==='False'?'selected':'' ?>>False</option>
                    </select>
                    <input type="text" name="correct_answer_text" id="correctAnswerText" class="form-control" style="display:none;margin-top:8px" placeholder="Enter correct answer keyword">
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Marks</label>
                        <input type="number" name="marks" class="form-control" min="1" value="<?= $editQ['marks']??1 ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Explanation (shown after exam)</label>
                    <textarea name="explanation" class="form-control" placeholder="Why is this the correct answer?"><?= htmlspecialchars($editQ['explanation']??'') ?></textarea>
                </div>

                <div class="flex gap-10">
                    <button type="submit" class="btn btn-primary"><?= $editQ ? '💾 Update Question' : '➕ Add Question' ?></button>
                    <?php if ($editQ): ?><a href="questions.php?exam_id=<?= $exam_id ?>" class="btn btn-secondary">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Questions List -->
        <div class="card">
            <div class="card-title">📋 Questions (<?= count($questions) ?>)</div>
            <?php if (empty($questions)): ?>
            <div class="empty-state">
                <div class="empty-icon">❓</div>
                <div class="empty-text">No questions yet. Add your first question.</div>
            </div>
            <?php else: ?>
            <div style="max-height:600px;overflow-y:auto">
            <?php foreach($questions as $i => $q): ?>
            <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:10px">
                <div class="flex-between" style="margin-bottom:8px">
                    <span class="badge badge-info">Q<?= $i+1 ?></span>
                    <div class="flex gap-10">
                        <span class="badge badge-purple"><?= $q['marks'] ?> mark<?= $q['marks']>1?'s':'' ?></span>
                        <span class="badge" style="background:rgba(100,100,200,0.15);color:#a0a0ff"><?= strtoupper($q['question_type']) ?></span>
                        <a href="?exam_id=<?= $exam_id ?>&edit_q=<?= $q['id'] ?>#questionForm" class="btn btn-secondary btn-sm">✏️</a>
                        <a href="?exam_id=<?= $exam_id ?>&delete=<?= $q['id'] ?>" class="btn btn-danger btn-sm" data-confirm="Delete this question?">🗑️</a>
                    </div>
                </div>
                <div style="font-size:14px;color:var(--text-primary);margin-bottom:8px"><?= htmlspecialchars($q['question_text']) ?></div>
                <?php if ($q['question_type'] === 'mcq'): ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;font-size:12px;color:var(--text-muted)">
                    <?php foreach(['A','B','C','D'] as $opt): 
                        $key = 'option_' . strtolower($opt);
                        if (empty($q[$key])) continue;
                    ?>
                    <span style="<?= $q['correct_answer']===$opt?'color:var(--success);font-weight:600':'' ?>">
                        <?= $q['correct_answer']===$opt?'✓':'' ?> <?= $opt ?>: <?= htmlspecialchars($q[$key]) ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div style="font-size:12px;color:var(--success)">✓ Answer: <?= htmlspecialchars($q['correct_answer']) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            </div>
            
            <?php if ($totalMarks !== $exam['total_marks']): ?>
            <div class="alert alert-warning" style="margin-top:12px">
                ⚠️ Total question marks (<?= $totalMarks ?>) don't match exam total marks (<?= $exam['total_marks'] ?>).
            </div>
            <?php else: ?>
            <div class="alert alert-success" style="margin-top:12px">✅ Marks balanced: <?= $totalMarks ?>/<?= $exam['total_marks'] ?></div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function toggleOptions(type) {
    const optSec = document.getElementById('optionsSection');
    const selAns = document.getElementById('correctAnswerSelect');
    const txtAns = document.getElementById('correctAnswerText');
    
    if (type === 'mcq') {
        optSec.style.display = 'block';
        selAns.style.display = 'block';
        txtAns.style.display = 'none';
        selAns.name = 'correct_answer';
        txtAns.name = 'correct_answer_unused';
        // Show only A,B,C,D options
        Array.from(selAns.options).forEach(o => {
            o.style.display = ['A','B','C','D',''].includes(o.value) ? '' : 'none';
        });
    } else if (type === 'true_false') {
        optSec.style.display = 'none';
        selAns.style.display = 'block';
        txtAns.style.display = 'none';
        selAns.name = 'correct_answer';
        txtAns.name = 'correct_answer_unused';
        // Show only True/False
        Array.from(selAns.options).forEach(o => {
            o.style.display = ['True','False',''].includes(o.value) ? '' : 'none';
        });
    } else if (type === 'short') {
        optSec.style.display = 'none';
        selAns.style.display = 'none';
        txtAns.style.display = 'block';
        selAns.name = 'correct_answer_unused';
        txtAns.name = 'correct_answer';
    }
}

// Init on load
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('questionType');
    if (sel) toggleOptions(sel.value);
});
</script>
<?php include '../includes/admin_footer.php'; ?>
