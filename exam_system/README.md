# ExamVault — Secure Online Exam Management System
**Owner:** Abu Rahul Nafis | Dept. of ECE, RUET

---

## 🚀 INSTALLATION STEPS (XAMPP)

### Step 1 — Copy Files
Copy the entire `exam_system` folder to:
```
C:\xampp\htdocs\exam_system\
```

### Step 2 — Create Database
1. Open your browser → go to `http://localhost/phpmyadmin`
2. Click **"New"** to create a new database named `exam_system`
3. Click the **"Import"** tab
4. Select the file `exam_system/database.sql` and click **Go**

This creates all tables and a default admin account.

### Step 3 — Configure (if needed)
Open `exam_system/includes/config.php` and update if your XAMPP uses a password:
```php
define('DB_USER', 'root');
define('DB_PASS', '');          // Add your MySQL password here if set
define('SITE_URL', 'http://localhost/exam_system');
```

### Step 4 — Access the System
Open browser → `http://localhost/exam_system`

---

## 🔑 DEFAULT ADMIN CREDENTIALS
```
Username : admin
Password : password
```
> ⚠️ Change this immediately after first login via Admin → Profile

---

## 📋 HOW TO USE

### Admin Workflow:
1. **Login** at `/admin/login.php`
2. **Add Subjects** → Admin → Subjects (e.g. ECE-301, Digital Electronics)
3. **Create Exam** → Admin → Exams → Create Exam (set title, duration, schedule, marks)
4. **Add Questions** → After creating exam, you're redirected to add questions
   - Choose type: MCQ / True-False / Short Answer
   - Add options A, B, C, D
   - Select correct answer
   - Add explanation (shown to students after exam)
   - Set marks per question
5. **Add Students** → Admin → Students → Add Student
6. **Enroll Students** → Admin → Enrollments → Enroll student in exam (or Bulk Enroll All)
7. **Publish Exam** → Admin → Exams → click 🌐 to publish
8. **View Results** → Admin → Results & Reports

### Student Workflow:
1. **Login** at `/student/login.php` (use Student ID or username)
2. **Dashboard** shows enrolled exams and recent results
3. **Take Exam** → Available Exams → click "Start Now" (only during exam window)
4. Answer questions, navigate with sidebar buttons
5. **Submit** when done (or auto-submits when timer expires)
6. **View Result** instantly — score, grade, correct answers, explanations

---

## 🔒 SECURITY FEATURES
- Tab switch detection (logged in database)
- Copy/paste prevention during exam
- Right-click disabled during exam
- Leave page warning
- Session-based authentication
- Password hashing (bcrypt)
- Attempt limit per exam
- Exam time window enforcement

---

## 📁 FILE STRUCTURE
```
exam_system/
├── index.php                   ← Landing page
├── database.sql                ← Import this into phpMyAdmin
├── includes/
│   ├── config.php              ← DB config & utilities
│   ├── admin_header.php
│   ├── admin_footer.php
│   ├── student_header.php
│   └── student_footer.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── admin/
│   ├── login.php
│   ├── dashboard.php
│   ├── subjects.php
│   ├── exams.php
│   ├── exam_add.php
│   ├── exam_edit.php
│   ├── questions.php           ← Add/Edit questions here
│   ├── students.php
│   ├── enrollments.php
│   ├── results.php
│   ├── result_detail.php
│   ├── notifications.php
│   ├── profile.php
│   └── logout.php
└── student/
    ├── login.php
    ├── dashboard.php
    ├── available_exams.php
    ├── exam.php                ← Exam taking interface
    ├── submit_exam.php
    ├── save_answer.php         ← AJAX answer saver
    ├── log_event.php
    ├── result.php              ← Instant result + solutions
    ├── my_results.php
    ├── profile.php
    └── logout.php
```

---

## ⚙️ REQUIREMENTS
- XAMPP (PHP 7.4+ / PHP 8.x)
- MySQL 5.7+ / MariaDB
- Modern browser (Chrome, Firefox, Edge)

---

*ExamVault — Built with ❤️ by Abu Rahul Nafis, ECE, RUET*
