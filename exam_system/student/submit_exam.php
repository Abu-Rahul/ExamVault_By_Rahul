<?php
require_once '../includes/config.php';
requireStudent();
$db = getDB();

$attempt_id = (int)($_POST['attempt_id'] ?? $_GET['attempt_id'] ?? 0);
$sid        = $_SESSION['student_id'];
$isTimeout  = isset($_GET['timeout']);

if (!$attempt_id) redirect(SITE_URL . '/student/available_exams.php');

// Verify attempt belongs to this student
$attempt = $db->query(
    "SELECT * FROM exam_attempts WHERE id=$attempt_id AND student_id=$sid LIMIT 1"
)->fetch_assoc();

if (!$attempt) redirect(SITE_URL . '/student/available_exams.php');

// Already completed — just go to result
if ($attempt['status'] === 'completed' || $attempt['status'] === 'timed_out') {
    redirect(SITE_URL . '/student/result.php?attempt_id=' . $attempt_id);
}

$exam_id = $attempt['exam_id'];
$exam    = $db->query("SELECT * FROM exams WHERE id=$exam_id LIMIT 1")->fetch_assoc();

// If submitted via form (manual submit), save any final answers from POST
// AJAX already saved most answers, but form fallback ensures nothing is lost
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $questions = $db->query(
        "SELECT id, correct_answer, marks FROM questions WHERE exam_id=$exam_id"
    )->fetch_all(MYSQLI_ASSOC);

    foreach ($questions as $q) {
        $key = 'answer_' . $q['id'];
        if (!isset($_POST[$key]) || $_POST[$key] === '') continue;

        $answer         = trim($_POST[$key]);  // raw trim, no sanitize
        $is_correct     = (strtolower($answer) === strtolower(trim($q['correct_answer']))) ? 1 : 0;
        $marks_obtained = $is_correct ? (int)$q['marks'] : 0;

        // Upsert — UNIQUE KEY (attempt_id, question_id) prevents duplicates
        $stmt = $db->prepare("
            INSERT INTO student_answers (attempt_id, question_id, selected_answer, is_correct, marks_obtained)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                selected_answer  = VALUES(selected_answer),
                is_correct       = VALUES(is_correct),
                marks_obtained   = VALUES(marks_obtained)
        ");
        $stmt->bind_param('iisii', $attempt_id, $q['id'], $answer, $is_correct, $marks_obtained);
        $stmt->execute();
    }
}

// Re-calculate final score from DB (always from DB, never trust POST)
$scoreRow = $db->query(
    "SELECT COALESCE(SUM(marks_obtained), 0) AS total FROM student_answers WHERE attempt_id=$attempt_id"
)->fetch_assoc();

$totalObtained = (int)$scoreRow['total'];
$totalPossible = (int)$exam['total_marks'];
$percentage    = $totalPossible > 0 ? round(($totalObtained / $totalPossible) * 100, 2) : 0;
$status        = $isTimeout ? 'timed_out' : 'completed';

// Mark attempt as complete
$stmt = $db->prepare(
    "UPDATE exam_attempts SET end_time = NOW(), total_marks_obtained = ?, percentage = ?, status = ? WHERE id = ?"
);
$stmt->bind_param('idsi', $totalObtained, $percentage, $status, $attempt_id);
$stmt->execute();

redirect(SITE_URL . '/student/result.php?attempt_id=' . $attempt_id);
