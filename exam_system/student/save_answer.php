<?php
require_once '../includes/config.php';
requireStudent();

header('Content-Type: application/json');
$db = getDB();

$data = json_decode(file_get_contents('php://input'), true);
$attempt_id  = (int)($data['attempt_id']  ?? 0);
$question_id = (int)($data['question_id'] ?? 0);
$answer      = trim($data['answer']       ?? '');  // trim only, never htmlspecialchars on answers

if (!$attempt_id || !$question_id) {
    echo json_encode(['success' => false, 'error' => 'Missing params']);
    exit;
}

// Verify attempt belongs to this student and is still active
$attempt = $db->query(
    "SELECT id FROM exam_attempts WHERE id=$attempt_id AND student_id={$_SESSION['student_id']} AND status='started' LIMIT 1"
)->fetch_assoc();

if (!$attempt) {
    echo json_encode(['success' => false, 'error' => 'Invalid attempt']);
    exit;
}

// Get correct answer for this question
$q = $db->query("SELECT correct_answer, marks FROM questions WHERE id=$question_id LIMIT 1")->fetch_assoc();
if (!$q) {
    echo json_encode(['success' => false, 'error' => 'Question not found']);
    exit;
}

$is_correct     = (strtolower(trim($answer)) === strtolower(trim($q['correct_answer']))) ? 1 : 0;
$marks_obtained = $is_correct ? (int)$q['marks'] : 0;

// Upsert: INSERT or UPDATE — works because of UNIQUE KEY (attempt_id, question_id)
$stmt = $db->prepare("
    INSERT INTO student_answers (attempt_id, question_id, selected_answer, is_correct, marks_obtained)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        selected_answer  = VALUES(selected_answer),
        is_correct       = VALUES(is_correct),
        marks_obtained   = VALUES(marks_obtained)
");
$stmt->bind_param('iisii', $attempt_id, $question_id, $answer, $is_correct, $marks_obtained);
$stmt->execute();

echo json_encode(['success' => true, 'is_correct' => $is_correct]);
