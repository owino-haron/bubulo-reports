<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
check_login(); check_role('admin');

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $pdo->prepare("INSERT INTO subjects (subject_name,subject_code,level,is_compulsory) VALUES (?,?,?,?)")
            ->execute([trim($_POST['subject_name']), trim($_POST['subject_code']), $_POST['level'], isset($_POST['is_compulsory'])?1:0]);
        $msg = "<p class='success'>&#9989; Subject added.</p>";
    } elseif (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM subjects WHERE id=?")->execute([(int)$_POST['sid']]);
        $msg = "<p class='success'>Subject deleted.</p>";
    }
}
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY level, is_compulsory DESC, subject_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Subjects — Bubulo Reports</title>
<link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="layout">
    <?php include '../includes/sidebar_admin.php'; ?>
    <div class="main">
        <div class="topbar"><h1>&#128218; Manage Subjects</h1><div class="topbar-right"><a href="logout.php">Logout</a></div></div>
        <div class="content">
            <?= $msg ?>
            <div class="card">
                <div class="card-header"><h3>Add Subject</h3></div>
                <div class="card-body">
                    <form method="POST" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                        <div class="form-group" style="margin:0;flex:2;min-width:140px;"><label>Subject Name</label><input type="text" name="subject_name" required></div>
                        <div class="form-group" style="margin:0;flex:1;min-width:80px;"><label>Code</label><input type="text" name="subject_code" placeholder="e.g. MTH"></div>
                        <div class="form-group" style="margin:0;flex:1;min-width:120px;"><label>Level</label>
                            <select name="level"><option value="O-Level">O-Level</option><option value="A-Level">A-Level</option></select>
                        </div>
                        <div class="form-group" style="margin:0;display:flex;align-items:center;gap:6px;padding-top:18px;">
                            <input type="checkbox" name="is_compulsory" id="comp" style="width:auto;">
                            <label for="comp" style="margin:0;">Compulsory</label>
                        </div>
                        <button type="submit" name="add" class="btn btn-primary" style="width:auto;margin:0;">&#43; Add</button>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3>All Subjects (<?= count($subjects) ?>)</h3></div>
                <div class="card-body" style="padding:0;">
                    <table>
                        <tr><th>#</th><th>Subject</th><th>Code</th><th>Level</th><th>Compulsory</th><th>Action</th></tr>
                        <?php foreach ($subjects as $i => $s): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= htmlspecialchars($s['subject_name']) ?></td>
                            <td><?= htmlspecialchars($s['subject_code']) ?></td>
                            <td><span class="badge <?= $s['level']==='A-Level'?'badge-teacher':'badge-student' ?>"><?= $s['level'] ?></span></td>
                            <td><?= $s['is_compulsory']?'&#9989; Yes':'—' ?></td>
                            <td><form method="POST" style="display:inline;" onsubmit="return confirm('Delete subject?')">
                                <input type="hidden" name="sid" value="<?= $s['id'] ?>">
                                <button type="submit" name="delete" class="btn btn-sm btn-red">Delete</button>
                            </form></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body></html>
