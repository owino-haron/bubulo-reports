<?php
session_start(); require_once '../includes/db.php'; require_once '../includes/functions.php';
check_login(); check_role('admin');
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (isset($_POST['add'])) {
        $pdo->prepare("INSERT INTO classes (class_name,level,stream) VALUES (?,?,?)")
            ->execute([trim($_POST['class_name']),$_POST['level'],trim($_POST['stream']??'')]);
        $msg="<p class='success'>&#9989; Class added.</p>";
    } elseif (isset($_POST['delete'])) {
        $pdo->prepare("DELETE FROM classes WHERE id=?")->execute([(int)$_POST['cid']]);
        $msg="<p class='success'>Class deleted.</p>";
    }
}
$classes = $pdo->query("SELECT c.*, COUNT(s.id) as student_count FROM classes c LEFT JOIN students s ON s.class_id=c.id GROUP BY c.id ORDER BY c.level, c.class_name")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Manage Classes — Bubulo LMS</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<div class="layout"><?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
<div class="content">
<?php render_header('🏫 Manage Classes', $pdo); ?>
<?= $msg ?>
<div class="card"><div class="card-header"><h3>Add Class</h3></div><div class="card-body">
<form method="POST" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
    <div class="form-group" style="margin:0;flex:1;min-width:100px;"><label>Class Name</label><input type="text" name="class_name" placeholder="e.g. S1" required></div>
    <div class="form-group" style="margin:0;flex:1;min-width:120px;"><label>Level</label><select name="level"><option value="O-Level">O-Level</option><option value="A-Level">A-Level</option></select></div>
    <div class="form-group" style="margin:0;flex:1;min-width:100px;"><label>Stream</label><input type="text" name="stream" placeholder="e.g. Science"></div>
    <button type="submit" name="add" class="btn btn-primary" style="width:auto;margin:0;">&#43; Add</button>
</form></div></div>
<div class="card"><div class="card-header"><h3>All Classes</h3></div><div class="card-body" style="padding:0;">
<table><tr><th>#</th><th>Class</th><th>Level</th><th>Stream</th><th>Students</th><th>Action</th></tr>
<?php foreach ($classes as $i=>$c): ?>
<tr><td><?=$i+1?></td><td><?=htmlspecialchars($c['class_name'])?></td>
<td><span class="badge <?=$c['level']==='A-Level'?'badge-teacher':'badge-student'?>"><?=$c['level']?></span></td>
<td><?=htmlspecialchars($c['stream'])?:'-'?></td><td><?=$c['student_count']?></td>
<td><form method="POST" style="display:inline;" onsubmit="return confirm('Delete class?')">
<input type="hidden" name="cid" value="<?=$c['id']?>">
<button type="submit" name="delete" class="btn btn-sm btn-red">Delete</button></form></td></tr>
<?php endforeach; ?>
</table></div></div></div></div></div></body></html>
