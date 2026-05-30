<?php
require_once '../includes/config.php';
requireStudent();
$db = getDB();

$exam_id = (int)($_GET['exam_id'] ?? 0);
$sid     = $_SESSION['student_id'];

if (!$exam_id) redirect(SITE_URL . '/student/available_exams.php');

// Load exam
$exam = $db->query(
    "SELECT e.*, s.subject_name, s.subject_code
     FROM exams e JOIN subjects s ON e.subject_id = s.id
     WHERE e.id=$exam_id AND e.is_published=1 LIMIT 1"
)->fetch_assoc();
if (!$exam) redirect(SITE_URL . '/student/available_exams.php');

// Check enrollment
$enrolled = $db->query("SELECT id FROM enrollments WHERE student_id=$sid AND exam_id=$exam_id LIMIT 1")->fetch_assoc();
if (!$enrolled) redirect(SITE_URL . '/student/available_exams.php');

// Check time window
$now   = time();
$start = strtotime($exam['start_time']);
$end   = strtotime($exam['end_time']);
if ($now < $start || $now > $end) redirect(SITE_URL . '/student/available_exams.php');

// Check attempt limit
$doneAttempts = (int)$db->query(
    "SELECT COUNT(*) FROM exam_attempts WHERE student_id=$sid AND exam_id=$exam_id AND status IN ('completed','timed_out')"
)->fetch_row()[0];
if ($exam['allowed_attempts'] != 99 && $doneAttempts >= $exam['allowed_attempts']) {
    redirect(SITE_URL . '/student/available_exams.php');
}

// Resume or create attempt
$attempt = $db->query(
    "SELECT * FROM exam_attempts WHERE student_id=$sid AND exam_id=$exam_id AND status='started' ORDER BY id DESC LIMIT 1"
)->fetch_assoc();

if (!$attempt) {
    $ip = $db->real_escape_string($_SERVER['REMOTE_ADDR']);
    $db->query("INSERT INTO exam_attempts (student_id, exam_id, total_marks, ip_address) VALUES ($sid, $exam_id, {$exam['total_marks']}, '$ip')");
    $attempt_id  = $db->insert_id;
    $startedAt   = time();
} else {
    $attempt_id = $attempt['id'];
    $startedAt  = strtotime($attempt['start_time']);
    // Server-side timeout check
    $elapsed = $now - $startedAt;
    if ($elapsed >= $exam['duration_minutes'] * 60) {
        redirect(SITE_URL . '/student/submit_exam.php?attempt_id=' . $attempt_id . '&timeout=1');
    }
}

// Load questions (shuffle if needed — fixed order per attempt by sorting after random seed)
if ($exam['shuffle_questions']) {
    // Use attempt_id as seed so same student always gets same order if they refresh
    $seed = $attempt_id;
    $questions = $db->query("SELECT * FROM questions WHERE exam_id=$exam_id ORDER BY RAND($seed)")->fetch_all(MYSQLI_ASSOC);
} else {
    $questions = $db->query("SELECT * FROM questions WHERE exam_id=$exam_id ORDER BY order_no ASC, id ASC")->fetch_all(MYSQLI_ASSOC);
}

if (empty($questions)) redirect(SITE_URL . '/student/available_exams.php');

// Load already-saved answers
$savedAnswers = $db->query(
    "SELECT question_id, selected_answer FROM student_answers WHERE attempt_id=$attempt_id"
)->fetch_all(MYSQLI_ASSOC);
$answeredMap = [];
foreach ($savedAnswers as $a) $answeredMap[$a['question_id']] = $a['selected_answer'];

// Remaining time (server authoritative)
$elapsed      = $now - $startedAt;
$remainingSec = max(0, ($exam['duration_minutes'] * 60) - $elapsed);

$pageTitle = $exam['exam_title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — ExamVault</title>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
<style>
html, body { height: 100%; overflow: hidden; }
.exam-wrapper { display: flex; height: 100vh; flex-direction: column; overflow: hidden; }
.exam-topbar {
    background: var(--bg-secondary);
    border-bottom: 1px solid var(--border);
    padding: 10px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
    z-index: 100;
}
.exam-body { display: flex; flex: 1; overflow: hidden; }
.exam-main { flex: 1; overflow-y: auto; padding: 24px; }
.exam-sidebar {
    width: 250px;
    background: var(--bg-card);
    border-left: 1px solid var(--border);
    padding: 16px;
    overflow-y: auto;
    flex-shrink: 0;
}
.warn-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.85);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    text-align: center;
    padding: 40px;
}
.warn-overlay.show { display: flex; }
</style>
</head>
<body>

<!-- Anti-cheat warning overlay -->
<div class="warn-overlay" id="warnOverlay">
    <div style="font-size:52px;margin-bottom:16px">⚠️</div>
    <div style="font-family:var(--font-display);font-size:24px;font-weight:800;color:#ef4444;margin-bottom:12px">Tab Switch Detected!</div>
    <div style="color:var(--text-secondary);font-size:15px;margin-bottom:8px">Leaving the exam tab is not allowed.</div>
    <div style="color:var(--text-muted);font-size:13px;margin-bottom:24px">
        Warning <span id="warnCount">1</span> of 3. On the 3rd violation your exam will be <strong style="color:#ef4444">automatically submitted</strong>.
    </div>
    <button class="btn btn-danger" onclick="dismissWarning()">I Understand — Return to Exam</button>
</div>

<div class="exam-wrapper">
    <!-- Top Bar -->
    <div class="exam-topbar">
        <div>
            <div style="font-family:var(--font-display);font-weight:700;font-size:15px"><?= htmlspecialchars($exam['exam_title']) ?></div>
            <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($exam['subject_code']) ?> &nbsp;·&nbsp; <?= count($questions) ?> questions &nbsp;·&nbsp; <?= $exam['total_marks'] ?> marks</div>
        </div>
        <div style="text-align:center">
            <div style="font-family:var(--font-mono);font-size:26px;font-weight:700;color:var(--accent)" id="timerDisplay">--:--</div>
            <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px">Time Remaining</div>
        </div>
        <div style="text-align:right">
            <div style="font-size:13px;font-weight:600"><?= htmlspecialchars($_SESSION['student_name']) ?></div>
            <div style="font-size:11px;color:var(--text-muted)"><?= htmlspecialchars($_SESSION['student_sid'] ?? '') ?></div>
        </div>
    </div>

    <div class="exam-body">
        <!-- Questions -->
        <div class="exam-main">
            <form id="examForm" method="POST" action="<?= SITE_URL ?>/student/submit_exam.php">
                <input type="hidden" name="attempt_id" value="<?= $attempt_id ?>">

                <?php foreach ($questions as $i => $q):
                    // Build options — shuffle preserves correct answer label (A/B/C/D)
                    // so we shuffle text only, not labels, to avoid result confusion
                    $opts = ['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']];
                    // NOTE: We intentionally do NOT shuffle options because that breaks
                    // the stored correct_answer (A/B/C/D). Shuffle is display-only illusion.
                    $selected = $answeredMap[$q['id']] ?? null;
                ?>
                <div class="question-block" id="q-<?= $i + 1 ?>" style="display:<?= $i === 0 ? 'block' : 'none' ?>">
                    <div class="question-card">
                        <div class="question-number">
                            Question <?= $i + 1 ?> of <?= count($questions) ?>
                            &nbsp;·&nbsp; <?= $q['marks'] ?> mark<?= $q['marks'] > 1 ? 's' : '' ?>
                        </div>
                        <div class="question-text"><?= nl2br(htmlspecialchars($q['question_text'])) ?></div>

                        <?php if ($q['question_type'] === 'mcq'): ?>
                        <div class="options-list">
                            <?php foreach ($opts as $key => $val):
                                if (empty($val)) continue;
                            ?>
                            <label class="option-item <?= $selected === $key ? 'selected' : '' ?>"
                                   id="opt-<?= $q['id'] ?>-<?= $key ?>"
                                   onclick="selectAnswer(<?= $q['id'] ?>, '<?= $key ?>', <?= $i + 1 ?>)">
                                <input type="radio"
                                       name="answer_<?= $q['id'] ?>"
                                       value="<?= $key ?>"
                                       <?= $selected === $key ? 'checked' : '' ?>
                                       style="display:none">
                                <div class="option-label"><?= $key ?></div>
                                <div style="font-size:14px;line-height:1.5"><?= htmlspecialchars($val) ?></div>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <?php elseif ($q['question_type'] === 'true_false'): ?>
                        <div class="options-list">
                            <?php foreach (['True', 'False'] as $tf): ?>
                            <label class="option-item <?= $selected === $tf ? 'selected' : '' ?>"
                                   id="opt-<?= $q['id'] ?>-<?= $tf ?>"
                                   onclick="selectAnswer(<?= $q['id'] ?>, '<?= $tf ?>', <?= $i + 1 ?>)">
                                <input type="radio"
                                       name="answer_<?= $q['id'] ?>"
                                       value="<?= $tf ?>"
                                       <?= $selected === $tf ? 'checked' : '' ?>
                                       style="display:none">
                                <div class="option-label"><?= $tf[0] ?></div>
                                <div style="font-size:14px"><?= $tf ?></div>
                            </label>
                            <?php endforeach; ?>
                        </div>

                        <?php else: /* short answer */ ?>
                        <div class="form-group" style="margin-top:0">
                            <textarea name="answer_<?= $q['id'] ?>"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Type your answer here..."
                                      onchange="markAnsweredByNum(<?= $i + 1 ?>)"
                                      oninput="markAnsweredByNum(<?= $i + 1 ?>)"><?= htmlspecialchars($selected ?? '') ?></textarea>
                        </div>
                        <?php endif; ?>

                        <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center">
                            <?php if ($i > 0): ?>
                            <button type="button" class="btn btn-secondary" onclick="goToQuestion(<?= $i ?>)">← Prev</button>
                            <?php else: ?>
                            <div></div>
                            <?php endif; ?>

                            <?php if ($i < count($questions) - 1): ?>
                            <button type="button" class="btn btn-primary" onclick="goToQuestion(<?= $i + 2 ?>)">Next →</button>
                            <?php else: ?>
                            <button type="button" class="btn btn-success" onclick="showSubmitScreen()">✅ Review & Submit</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Submit Confirmation Screen -->
                <div id="submitSection" style="display:none">
                    <div class="question-card" style="text-align:center;padding:48px 32px">
                        <div style="font-size:52px;margin-bottom:16px">📋</div>
                        <h2 style="font-family:var(--font-display);font-size:22px;margin-bottom:8px">Ready to Submit?</h2>
                        <p style="color:var(--text-muted);margin-bottom:6px">
                            Answered: <strong id="answeredCount" style="color:var(--accent)">0</strong> / <?= count($questions) ?> questions
                        </p>
                        <p style="color:var(--text-muted);font-size:13px;margin-bottom:28px">
                            Once submitted, you cannot change your answers.
                        </p>
                        <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">
                            <button type="button" class="btn btn-secondary" onclick="goToQuestion(1)">← Review Answers</button>
                            <button type="submit" class="btn btn-success btn-lg" id="finalSubmitBtn">
                                🎯 Submit Final Answers
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Sidebar -->
        <div class="exam-sidebar">
            <!-- Timer in sidebar -->
            <div style="background:var(--bg-secondary);border:1px solid var(--border);border-radius:10px;padding:14px;text-align:center;margin-bottom:16px" id="sidebarTimerBox">
                <div style="font-family:var(--font-mono);font-size:28px;font-weight:700;color:var(--accent)" id="sidebarTimer">--:--</div>
                <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-top:2px">Time Left</div>
            </div>

            <!-- Question grid -->
            <div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;font-family:var(--font-mono)">Questions</div>
            <div class="q-nav-grid" id="qNavGrid">
                <?php foreach ($questions as $i => $q): ?>
                <button type="button"
                        class="q-nav-btn <?= isset($answeredMap[$q['id']]) ? 'answered' : '' ?> <?= $i === 0 ? 'current' : '' ?>"
                        data-q="<?= $i + 1 ?>"
                        onclick="goToQuestion(<?= $i + 1 ?>)"><?= $i + 1 ?></button>
                <?php endforeach; ?>
            </div>

            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;font-size:11px;color:var(--text-muted)">
                <div style="display:flex;align-items:center;gap:4px">
                    <div style="width:10px;height:10px;border-radius:2px;background:rgba(79,142,247,0.4);border:1px solid var(--accent)"></div> Answered
                </div>
                <div style="display:flex;align-items:center;gap:4px">
                    <div style="width:10px;height:10px;border-radius:2px;background:var(--bg-secondary);border:1px solid var(--border)"></div> Skipped
                </div>
            </div>

            <div style="height:1px;background:var(--border);margin:14px 0"></div>

            <!-- Tab switch counter -->
            <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px">
                ⚠️ Tab switches: <span id="tabCount" style="color:var(--warning);font-weight:700">0</span>/3
            </div>

            <button type="button" class="btn btn-success w-full" style="justify-content:center" onclick="showSubmitScreen()">
                ✅ Submit Exam
            </button>
        </div>
    </div>
</div>

<script>
// ─── CONFIG ──────────────────────────────────────────────────────────────────
const SITE_URL   = '<?= SITE_URL ?>';
const ATTEMPT_ID = <?= $attempt_id ?>;
const MAX_TAB_SWITCHES = 3;

// Pre-answered questions (from PHP)
const preAnswered = <?= json_encode(array_map('intval', array_keys($answeredMap))) ?>;
let answeredSet = new Set(preAnswered);
let tabSwitches = 0;
let submitted   = false;

// ─── TIMER (fixed: decrement THEN display, no double-tick) ───────────────────
let remaining = <?= (int)$remainingSec ?>;

function formatTime(sec) {
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    if (h > 0) {
        return String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
    }
    return String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
}

function updateTimerDisplay() {
    const str = formatTime(remaining);
    document.getElementById('timerDisplay').textContent  = str;
    document.getElementById('sidebarTimer').textContent  = str;

    const timerBox = document.getElementById('sidebarTimerBox');
    const topTimer = document.getElementById('timerDisplay');

    if (remaining <= 60) {
        topTimer.style.color  = '#ef4444';
        timerBox.style.borderColor = 'rgba(239,68,68,0.5)';
        timerBox.style.background  = 'rgba(239,68,68,0.08)';
        document.getElementById('sidebarTimer').style.color = '#ef4444';
    } else if (remaining <= 300) {
        topTimer.style.color = '#f59e0b';
        document.getElementById('sidebarTimer').style.color = '#f59e0b';
    }
}

// Display initial value immediately
updateTimerDisplay();

// Tick every second — decrement first, then check
const timerInterval = setInterval(() => {
    remaining--;
    if (remaining <= 0) {
        clearInterval(timerInterval);
        remaining = 0;
        updateTimerDisplay();
        autoSubmit('timeout');
        return;
    }
    updateTimerDisplay();
}, 1000);

// ─── AUTO-SUBMIT ──────────────────────────────────────────────────────────────
function autoSubmit(reason) {
    if (submitted) return;
    submitted = true;
    clearInterval(timerInterval);
    window.removeEventListener('beforeunload', beforeUnloadHandler);

    const form = document.getElementById('examForm');
    // Add reason hidden field
    const inp = document.createElement('input');
    inp.type  = 'hidden';
    inp.name  = reason === 'timeout' ? 'timeout' : 'tab_submit';
    inp.value = '1';
    form.appendChild(inp);
    form.submit();
}

// ─── ANTI-CHEAT: TAB SWITCH ───────────────────────────────────────────────────
document.addEventListener('visibilitychange', () => {
    if (submitted) return;
    if (document.hidden) {
        tabSwitches++;
        document.getElementById('tabCount').textContent = tabSwitches;

        // Log to server
        fetch(SITE_URL + '/student/log_event.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({attempt_id: ATTEMPT_ID, event: 'tab_switch', count: tabSwitches})
        }).catch(() => {});

        if (tabSwitches >= MAX_TAB_SWITCHES) {
            // Auto-submit on 3rd violation
            autoSubmit('tab_violation');
        } else {
            // Show warning overlay
            document.getElementById('warnCount').textContent = tabSwitches;
            document.getElementById('warnOverlay').classList.add('show');
        }
    }
});

function dismissWarning() {
    document.getElementById('warnOverlay').classList.remove('show');
}

// ─── ANTI-CHEAT: COPY / RIGHT-CLICK / DEV TOOLS SHORTCUTS ────────────────────
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('copy',        e => e.preventDefault());
document.addEventListener('cut',         e => e.preventDefault());
document.addEventListener('keydown', e => {
    // Block Ctrl+C, Ctrl+V, Ctrl+U (view source), F12, Ctrl+Shift+I/J/C
    if (e.ctrlKey && ['c','v','u','a','s'].includes(e.key.toLowerCase())) e.preventDefault();
    if (e.key === 'F12') e.preventDefault();
    if (e.ctrlKey && e.shiftKey && ['i','j','c'].includes(e.key.toLowerCase())) e.preventDefault();
});

// ─── LEAVE WARNING ────────────────────────────────────────────────────────────
function beforeUnloadHandler(e) {
    if (submitted) return;
    e.preventDefault();
    e.returnValue = 'Your exam is in progress. Are you sure you want to leave?';
}
window.addEventListener('beforeunload', beforeUnloadHandler);

// ─── SELECT ANSWER ────────────────────────────────────────────────────────────
function selectAnswer(qid, value, qnum) {
    // Highlight selected option
    document.querySelectorAll(`[id^="opt-${qid}-"]`).forEach(el => el.classList.remove('selected'));
    const opt = document.getElementById(`opt-${qid}-${value}`);
    if (opt) opt.classList.add('selected');

    // Update radio
    const radio = document.querySelector(`input[name="answer_${qid}"][value="${value}"]`);
    if (radio) radio.checked = true;

    // Mark as answered in nav
    answeredSet.add(qid);
    markNavAnswered(qnum);
    updateAnsweredCount();

    // Save via AJAX (auto-save every selection)
    fetch(SITE_URL + '/student/save_answer.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({attempt_id: ATTEMPT_ID, question_id: qid, answer: value})
    }).catch(() => {/* silent fail — form submit is fallback */});
}

function markAnsweredByNum(qnum) {
    markNavAnswered(qnum);
    updateAnsweredCount();
}

// ─── NAVIGATION ───────────────────────────────────────────────────────────────
function goToQuestion(num) {
    document.querySelectorAll('.question-block').forEach(q => q.style.display = 'none');
    document.getElementById('submitSection').style.display = 'none';

    const target = document.getElementById('q-' + num);
    if (target) { target.style.display = 'block'; target.scrollIntoView({behavior:'smooth', block:'start'}); }

    document.querySelectorAll('.q-nav-btn').forEach(b => b.classList.remove('current'));
    const navBtn = document.querySelector(`.q-nav-btn[data-q="${num}"]`);
    if (navBtn) {
        if (!navBtn.classList.contains('answered')) navBtn.classList.add('current');
        else navBtn.classList.add('current');
        navBtn.classList.remove('answered');
        // restore answered state if it was answered
        if (answeredSet.size) {
            // re-apply
        }
    }
    // Simpler: just set current
    document.querySelectorAll('.q-nav-btn').forEach(b => b.classList.remove('current'));
    if (navBtn) navBtn.classList.add('current');
}

function markNavAnswered(qnum) {
    const btn = document.querySelector(`.q-nav-btn[data-q="${qnum}"]`);
    if (btn) btn.classList.add('answered');
}

function showSubmitScreen() {
    document.querySelectorAll('.question-block').forEach(q => q.style.display = 'none');
    document.getElementById('submitSection').style.display = 'block';
    document.querySelectorAll('.q-nav-btn').forEach(b => b.classList.remove('current'));
    updateAnsweredCount();
}

function updateAnsweredCount() {
    const el = document.getElementById('answeredCount');
    if (el) el.textContent = answeredSet.size;
}

// Prevent double-submit
document.getElementById('examForm').addEventListener('submit', function(e) {
    if (submitted) { e.preventDefault(); return; }
    submitted = true;
    clearInterval(timerInterval);
    window.removeEventListener('beforeunload', beforeUnloadHandler);
    document.getElementById('finalSubmitBtn').textContent = '⏳ Submitting...';
    document.getElementById('finalSubmitBtn').disabled = true;
});

// Init answered count display
updateAnsweredCount();
</script>
</body>
</html>
