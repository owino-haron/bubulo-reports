<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('admin');

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSV Import
    if (isset($_POST['import_students']) && !empty($_FILES['csv_file']['tmp_name'])) {
        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        fgetcsv($handle); // skip header row
        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $name       = trim($row[0] ?? '');
            $class_name = trim($row[1] ?? '');
            $reg_no     = trim($row[2] ?? '');
            $level      = trim($row[3] ?? 'O-Level');
            $total_fees = (float)($row[4] ?? 0);
            $fees_paid  = (float)($row[5] ?? 0);
            if (!$name) continue;
            // Find class_id by name and level
            $cls = $pdo->prepare("SELECT id FROM classes WHERE class_name=? AND level=? LIMIT 1");
            $cls->execute([$class_name, $level]);
            $class_id = $cls->fetchColumn() ?: null;
            $balance = $total_fees - $fees_paid;
            $pdo->prepare("INSERT INTO students (student_name,reg_no,class_id,level,total_fees,fees_paid,fees_balance) VALUES (?,?,?,?,?,?,?)")
                ->execute([$name, $reg_no, $class_id, $level, $total_fees, $fees_paid, $balance]);
            $imported++;
        }
        fclose($handle);
        $msg = "<p class='success'>&#9989; $imported student(s) imported.</p>";
    } elseif (isset($_POST['add_student'])) {
        $pdo->prepare("INSERT INTO students (student_name,reg_no,class_id,level,stream,total_fees) VALUES (?,?,?,?,?,?)")
            ->execute([trim($_POST['student_name']),trim($_POST['reg_no']),(int)$_POST['class_id'],
                       $_POST['level'],trim($_POST['stream']??''),(float)($_POST['total_fees']??0)]);
        $msg = "<p class='success'>&#9989; Student added.</p>";
    } elseif (isset($_POST['save_fees'])) {
        $sid      = (int)$_POST['sid'];
        $term_id  = (int)$_POST['term_id'];
        $paid     = (float)$_POST['amount_paid'];
        $total_f  = (float)$_POST['total_fees'];
        $balance  = $total_f - $paid;
        $paid_on  = $_POST['paid_on'] ?: date('Y-m-d');
        $notes    = trim($_POST['notes']??'');
        // Upsert fees payment
        $pdo->prepare("INSERT INTO fees_payments (student_id,term_id,amount_paid,balance,total_fees,paid_on,recorded_by,notes)
            VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE amount_paid=VALUES(amount_paid),balance=VALUES(balance),
            total_fees=VALUES(total_fees),paid_on=VALUES(paid_on),notes=VALUES(notes)")
            ->execute([$sid,$term_id,$paid,$balance,$total_f,$paid_on,$_SESSION['user_id'],$notes]);
        // Update student record
        $pdo->prepare("UPDATE students SET fees_paid=?,fees_balance=?,total_fees=? WHERE id=?")
            ->execute([$paid,$balance,$total_f,$sid]);
        $msg = "<p class='success'>&#9989; Fees updated. Balance: UGX ".number_format($balance)."</p>";
    } elseif (isset($_POST['delete_student'])) {
        $sid = (int)$_POST['sid'];
        $pdo->prepare("DELETE FROM fees_payments WHERE student_id=?")->execute([$sid]);
        $pdo->prepare("DELETE FROM results WHERE student_id=?")->execute([$sid]);
        $pdo->prepare("DELETE FROM students WHERE id=?")->execute([$sid]);
        $msg = "<p class='success'>Student deleted.</p>";
    }
}

$classes = $pdo->query("SELECT * FROM classes ORDER BY level, class_name")->fetchAll();
$terms   = $pdo->query("SELECT * FROM terms ORDER BY academic_year DESC, id")->fetchAll();
$students = $pdo->query("SELECT s.*, c.class_name, c.level as class_level
    FROM students s LEFT JOIN classes c ON s.class_id=c.id ORDER BY c.class_name, s.student_name")->fetchAll();

// Filter
$filter_class = (int)($_GET['class_id'] ?? 0);
if ($filter_class) {
    $stmt = $pdo->prepare("SELECT s.*, c.class_name, c.level as class_level
        FROM students s LEFT JOIN classes c ON s.class_id=c.id WHERE s.class_id=? ORDER BY s.student_name");
    $stmt->execute([$filter_class]); $students = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students — Bubulo Reports</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .fees-form { background:#f5f7ff; border-radius:8px; padding:12px; margin-top:6px; display:none; border:1px solid #e8eaf6; }
        .fees-form.open { display:block; }
    </style>
</head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar"><h1>&#128106; Manage Students</h1>
            <div class="topbar-right"><a href="logout.php">Logout</a></div>
        </div>
        <div class="content">
            <?= $msg ?>

            <!-- Add Student -->
            <div class="card">
                <div class="card-header"><h3>&#43; Add New Student</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group"><label>Full Name</label><input type="text" name="student_name" required></div>
                            <div class="form-group"><label>Reg No</label><input type="text" name="reg_no" placeholder="e.g. BUB001/2025"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Level</label>
                                <select name="level" id="levelSel" onchange="filterClasses()">
                                    <option value="O-Level">O-Level</option>
                                    <option value="A-Level">A-Level</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Class</label>
                                <select name="class_id" id="classSel" required>
                                    <option value="">-- Select Class --</option>
                                    <?php foreach ($classes as $c): ?>
                                    <option value="<?=$c['id']?>" data-level="<?=$c['level']?>">
                                        <?=htmlspecialchars($c['class_name'].($c['stream']?' '.$c['stream']:'').' ('.$c['level'].')')?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Stream</label><input type="text" name="stream" placeholder="e.g. Science"></div>
                            <div class="form-group"><label>Total School Fees (UGX)</label><input type="number" name="total_fees" placeholder="e.g. 450000" min="0"></div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="add_student" class="btn btn-primary" style="width:auto;">&#43; Add Student</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Import Students -->
            <div class="card">
                <div class="card-header"><h3>&#128229; Import Students via CSV</h3></div>
                <div class="card-body">
                    <p style="font-size:12px;color:#666;margin-bottom:12px;">
                        CSV columns: <strong>Name, Class, Reg No, Level, Total Fees, Fees Paid</strong> (first row = header, skipped).<br>
                        Class must match exactly e.g. <em>S1</em>, Level: <em>O-Level</em> or <em>A-Level</em>. Balance is auto-calculated.
                    </p>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>CSV File</label>
                            <input type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="import_students" class="btn btn-green" style="width:auto;">&#128229; Import</button>
                            <a href="data:text/csv,Name,Class,Reg%20No,Level,Total%20Fees,Fees%20Paid%0AJohn%20Doe,S1,BUB001/2025,O-Level,450000,200000%0AJane%20Smith,S2,BUB002/2025,O-Level,450000,450000" download="students_template.csv" class="btn btn-sm" style="background:#3949ab;color:white;padding:8px 16px;">&#128196; Download Template</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Filter -->
            <div style="margin-bottom:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <form method="GET" style="display:flex;gap:8px;align-items:center;">
                    <label style="font-size:13px;font-weight:600;">Filter by Class:</label>
                    <select name="class_id" onchange="this.form.submit()" style="padding:6px 10px;border:1px solid #ccc;border-radius:5px;font-size:13px;">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                        <option value="<?=$c['id']?>" <?=$filter_class==$c['id']?'selected':''?>>
                            <?=htmlspecialchars($c['class_name'].($c['stream']?' '.$c['stream']:''))?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <span style="font-size:13px;color:#666;"><?=count($students)?> student(s)</span>
            </div>

            <!-- Students Table -->
            <div class="card">
                <div class="card-header"><h3>&#128106; Students</h3></div>
                <div class="card-body" style="padding:0;">
                    <table>
                        <tr><th>#</th><th>Name</th><th>Reg No</th><th>Class</th><th>Level</th>
                            <th>Total Fees</th><th>Paid</th><th>Balance</th><th>Actions</th></tr>
                        <?php foreach ($students as $i => $s): ?>
                        <tr>
                            <td><?=$i+1?></td>
                            <td><strong><?=htmlspecialchars($s['student_name'])?></strong></td>
                            <td style="color:#888;font-size:12px;"><?=htmlspecialchars($s['reg_no'])?></td>
                            <td><?=htmlspecialchars($s['class_name']??'—')?></td>
                            <td><span class="badge <?=$s['level']==='A-Level'?'badge-teacher':'badge-student'?>"><?=$s['level']?></span></td>
                            <td><?=$s['total_fees']>0?'UGX '.number_format($s['total_fees']):'—'?></td>
                            <td style="color:#2e7d32;"><?=$s['fees_paid']>0?'UGX '.number_format($s['fees_paid']):'—'?></td>
                            <td style="color:<?=$s['fees_balance']>0?'#c62828':'#2e7d32'?>;font-weight:600;">
                                <?=$s['fees_balance']>0?'UGX '.number_format($s['fees_balance']):'Cleared'?>
                            </td>
                            <td>
                                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                    <button onclick="toggleFees(<?=$s['id']?>)" class="btn btn-sm" style="background:#3949ab;color:white;">&#128181; Fees</button>
                                    <form method="POST" style="display:inline;background:transparent;padding:0;box-shadow:none;margin:0;" onsubmit="return confirm('Delete student and all records?')">
                                        <input type="hidden" name="sid" value="<?=$s['id']?>">
                                        <button type="submit" name="delete_student" class="btn btn-sm btn-red">Delete</button>
                                    </form>
                                </div>
                                <!-- Fees Entry Panel -->
                                <div class="fees-form" id="fees-<?=$s['id']?>">
                                    <form method="POST">
                                        <input type="hidden" name="sid" value="<?=$s['id']?>">
                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                                            <div class="form-group" style="margin:0;">
                                                <label style="font-size:11px;">Term</label>
                                                <select name="term_id" style="font-size:11px;padding:4px;">
                                                    <?php foreach($terms as $t): ?>
                                                    <option value="<?=$t['id']?>" <?=$t['is_active']?'selected':''?>>
                                                        <?=htmlspecialchars($t['term_name'].' '.$t['academic_year'])?>
                                                    </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group" style="margin:0;">
                                                <label style="font-size:11px;">Total Fees (UGX)</label>
                                                <input type="number" name="total_fees" value="<?=$s['total_fees']?>" min="0" style="font-size:11px;padding:4px;">
                                            </div>
                                            <div class="form-group" style="margin:0;">
                                                <label style="font-size:11px;">Amount Paid (UGX)</label>
                                                <input type="number" name="amount_paid" value="<?=$s['fees_paid']?>" min="0" style="font-size:11px;padding:4px;">
                                            </div>
                                            <div class="form-group" style="margin:0;">
                                                <label style="font-size:11px;">Date Paid</label>
                                                <input type="date" name="paid_on" value="<?=date('Y-m-d')?>" style="font-size:11px;padding:4px;">
                                            </div>
                                        </div>
                                        <div class="form-group" style="margin:0 0 8px;">
                                            <label style="font-size:11px;">Notes</label>
                                            <input type="text" name="notes" placeholder="e.g. Paid via bank" style="font-size:11px;padding:4px;">
                                        </div>
                                        <button type="submit" name="save_fees" class="btn btn-green btn-sm">&#128190; Save Fees</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$students): ?>
                        <tr><td colspan="9" style="text-align:center;color:#888;padding:20px;">No students found.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function toggleFees(id) {
    const el = document.getElementById('fees-'+id);
    el.classList.toggle('open');
}
function filterClasses() {
    const level = document.getElementById('levelSel').value;
    document.querySelectorAll('#classSel option').forEach(o => {
        o.style.display = (!o.dataset.level || o.dataset.level===level) ? '' : 'none';
    });
    document.getElementById('classSel').value = '';
}
filterClasses();
</script>
</body>
</html>
