-- ============================================================
-- MIGRATION: Run this if you already imported the old database.sql
-- This fixes the duplicate-answers bug by adding the UNIQUE KEY
-- Owner: Abu Rahul Nafis, ECE, RUET
-- ============================================================

USE exam_system;

-- Step 1: Remove duplicate rows (keep only the latest per attempt+question)
DELETE sa1 FROM student_answers sa1
INNER JOIN student_answers sa2
WHERE sa1.id < sa2.id
  AND sa1.attempt_id  = sa2.attempt_id
  AND sa1.question_id = sa2.question_id;

-- Step 2: Add the UNIQUE KEY that prevents future duplicates
ALTER TABLE student_answers
    ADD UNIQUE KEY unique_answer (attempt_id, question_id);

-- Step 3: Add tab_switches column to exam_attempts (if not exists)
ALTER TABLE exam_attempts
    ADD COLUMN IF NOT EXISTS tab_switches INT DEFAULT 0;

-- Step 4: Increase correct_answer field size (for short answer type)
ALTER TABLE questions
    MODIFY COLUMN correct_answer VARCHAR(100) NOT NULL;

-- Done!
SELECT 'Migration complete. Duplicate answers removed and unique key added.' AS status;
