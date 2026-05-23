<?php
$host = 'localhost'; $dbuser = 'root'; $dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) { die("Connection failed: " . $e->getMessage()); }

$log = [];
function run($pdo, $sql, $label, &$log) {
    try { $pdo->exec($sql); $log[] = ['ok', $label]; }
    catch (PDOException $e) { $log[] = ['err', "$label — " . $e->getMessage()]; }
}

run($pdo, "CREATE DATABASE IF NOT EXISTS bubulo_reports CHARACTER SET utf8 COLLATE utf8_general_ci", "Create DB", $log);
run($pdo, "USE bubulo_reports", "Use DB", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(255) NOT NULL,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    role ENUM('admin','teacher','student') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)", "Table: users", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL,
    level ENUM('O-Level','A-Level') NOT NULL,
    stream VARCHAR(50) DEFAULT ''
)", "Table: classes", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    student_name VARCHAR(255) NOT NULL,
    reg_no VARCHAR(50) DEFAULT '',
    class_id INT,
    level ENUM('O-Level','A-Level') NOT NULL DEFAULT 'O-Level',
    stream VARCHAR(50) DEFAULT '',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
)", "Table: students", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    teacher_name VARCHAR(255) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)", "Table: teachers", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    subject_code VARCHAR(20) DEFAULT '',
    level ENUM('O-Level','A-Level') NOT NULL,
    is_compulsory TINYINT(1) DEFAULT 0
)", "Table: subjects", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS terms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    term_name VARCHAR(50) NOT NULL,
    academic_year VARCHAR(10) NOT NULL,
    is_active TINYINT(1) DEFAULT 0
)", "Table: terms", $log);

// New curriculum: Formative (40%) + Summative (60%)
run($pdo, "CREATE TABLE IF NOT EXISTS results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    teacher_id INT,
    term_id INT NOT NULL,
    class_id INT NOT NULL,
    -- Formative Assessment (40%)
    fa1 DECIMAL(5,1) DEFAULT 0 COMMENT 'Formative 1 /20',
    fa2 DECIMAL(5,1) DEFAULT 0 COMMENT 'Formative 2 /20',
    -- Summative Assessment (60%)
    summative DECIMAL(5,1) DEFAULT 0 COMMENT 'Summative Exam /60',
    -- Computed
    total DECIMAL(5,1) DEFAULT 0 COMMENT 'Total /100',
    grade VARCHAR(5) DEFAULT '',
    remark VARCHAR(100) DEFAULT '',
    entered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_result (student_id, subject_id, term_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id) REFERENCES terms(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
)", "Table: results", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS teacher_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_id INT NOT NULL,
    academic_year VARCHAR(10) DEFAULT '2025',
    UNIQUE KEY unique_ts (teacher_id, subject_id, class_id, academic_year),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
)", "Table: teacher_subjects", $log);

// Student enrollments: which students are enrolled in which subjects
run($pdo, "CREATE TABLE IF NOT EXISTS student_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    subject_id INT NOT NULL,
    class_id INT DEFAULT NULL,
    academic_year VARCHAR(10) DEFAULT '2025',
    enrolled_by INT DEFAULT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, subject_id, academic_year),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
)", "Table: student_subjects", $log);

// Seed data
$uc = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($uc == 0) {
    $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    run($pdo, "INSERT INTO users (fullname,username,password,email,role) VALUES
        ('Administrator','admin','$hash','admin@bubulo.ac.ug','admin'),
        ('Teacher One','teacher1','$hash','teacher1@bubulo.ac.ug','teacher'),
        ('Student One','student1','$hash','student1@bubulo.ac.ug','student')", "Seed: users", $log);
    run($pdo, "INSERT INTO teachers (user_id,teacher_name) VALUES (2,'Teacher One')", "Seed: teachers", $log);
}

$cc = $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
if ($cc == 0) {
    run($pdo, "INSERT INTO classes (class_name,level,stream) VALUES
        ('S1','O-Level',''),('S2','O-Level',''),('S3','O-Level',''),('S4','O-Level',''),
        ('S5','A-Level','Science'),('S5','A-Level','Arts'),
        ('S6','A-Level','Science'),('S6','A-Level','Arts')", "Seed: classes", $log);
}

$sc = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
if ($sc == 0) {
    run($pdo, "INSERT INTO subjects (subject_name,subject_code,level,is_compulsory) VALUES
        ('English Language','ENG',  'O-Level',1),
        ('Mathematics',     'MTH',  'O-Level',1),
        ('Biology',         'BIO',  'O-Level',0),
        ('Physics',         'PHY',  'O-Level',0),
        ('Chemistry',       'CHE',  'O-Level',0),
        ('History',         'HIS',  'O-Level',0),
        ('Geography',       'GEO',  'O-Level',0),
        ('CRE',             'CRE',  'O-Level',0),
        ('ICT',             'ICT',  'O-Level',0),
        ('Agriculture',     'AGR',  'O-Level',0),
        ('General Paper',   'GP',   'A-Level',1),
        ('Mathematics',     'MTH',  'A-Level',0),
        ('Physics',         'PHY',  'A-Level',0),
        ('Chemistry',       'CHE',  'A-Level',0),
        ('Biology',         'BIO',  'A-Level',0),
        ('Economics',       'ECO',  'A-Level',0),
        ('History',         'HIS',  'A-Level',0),
        ('Geography',       'GEO',  'A-Level',0)", "Seed: subjects", $log);
}

$tc = $pdo->query("SELECT COUNT(*) FROM terms")->fetchColumn();
if ($tc == 0) {
    run($pdo, "INSERT INTO terms (term_name,academic_year,is_active) VALUES
        ('Term 1','2025',0),('Term 2','2025',1),('Term 3','2025',0)", "Seed: terms", $log);
}

// Seed student
$stc = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
if ($stc == 0) {
    run($pdo, "INSERT INTO students (user_id,student_name,reg_no,class_id,level) VALUES (3,'Student One','BUB001/2025',1,'O-Level')", "Seed: students", $log);
}

// ===== ALTER TABLES FOR NEW FEATURES =====

// Results: add BOT, Integration, EOT, subject_remark
run($pdo, "ALTER TABLE results ADD COLUMN IF NOT EXISTS bot_marks DECIMAL(5,1) DEFAULT NULL COMMENT 'Beginning of Term /20' AFTER fa2", "Col: results.bot_marks", $log);
run($pdo, "ALTER TABLE results ADD COLUMN IF NOT EXISTS integration DECIMAL(5,1) DEFAULT NULL COMMENT 'Integration Activity /20' AFTER bot_marks", "Col: results.integration", $log);
run($pdo, "ALTER TABLE results ADD COLUMN IF NOT EXISTS eot_marks DECIMAL(5,1) DEFAULT NULL COMMENT 'End of Term /20' AFTER integration", "Col: results.eot_marks", $log);
run($pdo, "ALTER TABLE results ADD COLUMN IF NOT EXISTS subject_remark VARCHAR(50) DEFAULT '' AFTER remark", "Col: results.subject_remark", $log);

// Modify results columns to support NULL by default in case they already exist
run($pdo, "ALTER TABLE results MODIFY COLUMN bot_marks DECIMAL(5,1) DEFAULT NULL COMMENT 'Beginning of Term /20'", "Modify results.bot_marks to NULL", $log);
run($pdo, "ALTER TABLE results MODIFY COLUMN integration DECIMAL(5,1) DEFAULT NULL COMMENT 'Integration Activity /20'", "Modify results.integration to NULL", $log);
run($pdo, "ALTER TABLE results MODIFY COLUMN eot_marks DECIMAL(5,1) DEFAULT NULL COMMENT 'End of Term /20'", "Modify results.eot_marks to NULL", $log);
run($pdo, "ALTER TABLE results MODIFY COLUMN total DECIMAL(5,1) DEFAULT NULL COMMENT 'Total /100'", "Modify results.total to NULL", $log);

// Terms: add term_begins_on date
run($pdo, "ALTER TABLE terms ADD COLUMN IF NOT EXISTS term_begins_on DATE NULL AFTER is_active", "Col: terms.term_begins_on", $log);
run($pdo, "ALTER TABLE terms ADD COLUMN IF NOT EXISTS term_ends_on DATE NULL AFTER term_begins_on", "Col: terms.term_ends_on", $log);
run($pdo, "ALTER TABLE terms ADD COLUMN IF NOT EXISTS term_closes_on DATE NULL AFTER term_ends_on", "Col: terms.term_closes_on", $log);
run($pdo, "ALTER TABLE terms ADD COLUMN IF NOT EXISTS next_term_begins_on DATE NULL AFTER term_closes_on", "Col: terms.next_term_begins_on", $log);

// Students: add fees_balance
run($pdo, "ALTER TABLE students ADD COLUMN IF NOT EXISTS fees_balance DECIMAL(10,2) DEFAULT 0 AFTER stream", "Col: students.fees_balance", $log);
run($pdo, "ALTER TABLE students ADD COLUMN IF NOT EXISTS fees_paid DECIMAL(10,2) DEFAULT 0 AFTER fees_balance", "Col: students.fees_paid", $log);
run($pdo, "ALTER TABLE students ADD COLUMN IF NOT EXISTS total_fees DECIMAL(10,2) DEFAULT 0 AFTER fees_paid", "Col: students.total_fees", $log);

// Fees history table
run($pdo, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)", "Table: notifications", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS fees_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    term_id INT NOT NULL,
    amount_paid DECIMAL(10,2) DEFAULT 0,
    balance DECIMAL(10,2) DEFAULT 0,
    total_fees DECIMAL(10,2) DEFAULT 0,
    paid_on DATE,
    recorded_by INT,
    notes VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id) REFERENCES terms(id) ON DELETE CASCADE
)", "Table: fees_payments", $log);
?>

<?php
// Forum Tables (New Addition)
run($pdo, "CREATE TABLE IF NOT EXISTS forum_topics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)", "Table: forum_topics", $log);

run($pdo, "CREATE TABLE IF NOT EXISTS forum_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)", "Table: forum_posts", $log);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bubulo Reports - Setup</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f0f4f8;display:flex;justify-content:center;padding:40px 20px;}
        .card{background:white;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);max-width:650px;width:100%;overflow:hidden;}
        .hdr{background:linear-gradient(135deg,#1a237e,#3949ab);color:white;padding:24px 28px;} /* Keeping original color for setup */
        .hdr h1{font-size:20px;margin:0 0 4px;}
        .hdr p{font-size:13px;opacity:.85;margin:0;}
        .body{padding:24px 28px;}
        .item{display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid #f0f0f0;font-size:13px;}
        .ok{color:#2e7d32;} .err{color:#c62828;}
        .summary{background:#e8eaf6;border-radius:8px;padding:12px 16px;margin-bottom:18px;font-size:13px;color:#1a237e;}
        .actions{margin-top:20px;display:flex;gap:12px;}
        .btn{display:inline-block;padding:10px 24px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:13px;color:white;}
        .btn-blue{background:#3949ab;} .btn-green{background:#2e7d32;}
    </style>
</head>
<body>
<div class="card">
    <div class="hdr">
        <h1>&#9881; Bubulo Secondary School — LMS Setup</h1>
        <p>New Curriculum Format (Formative 40% + Summative 60%)</p>
    </div>
    <div class="body">
        <?php
        $ok  = count(array_filter($log, fn($l) => $l[0]==='ok'));
        $err = count(array_filter($log, fn($l) => $l[0]==='err'));
        ?>
        <div class="summary">&#9989; <strong><?=$ok?></strong> succeeded &nbsp;|&nbsp;
        <?=$err>0?"&#9888; <strong>$err</strong> warnings":"&#127881; No errors"?></div>
        <?php foreach($log as $e): ?>
        <div class="item">
            <span class="<?=$e[0]?>"><?=$e[0]==='ok'?'&#9989;':'&#9888;'?></span>
            <span><?=htmlspecialchars($e[1])?></span>
        </div>
        <?php endforeach; ?>
        <div class="actions">
            <a href="index.php" class="btn btn-blue">&#128274; Go to Login</a>
            <a href="admin/dashboard.php" class="btn btn-green">&#128100; Admin Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
