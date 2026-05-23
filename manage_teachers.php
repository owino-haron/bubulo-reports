<?php
session_start(); require_once '../includes/db.php'; require_once '../includes/functions.php';
check_login(); check_role('admin');
$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (isset($_POST['add'])) {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO users (fullname,username,password,email,role) VALUES (?,?,?,?,'teacher')")
            ->execute([trim($_POST['fullname']),trim($_POST['username']),$hash,trim($_POST['email']??'')]);
        $uid = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO teachers (user_id,teacher_name) VALUES (?,?)")->execute([$uid,trim($_POST['fullname'])]);
        $pdo->commit();
        $msg="<p class='success'>&#9989; Teacher added.</p>";
    } elseif (isset($_POST['delete'])) {
        $tid=(int)$_POST['tid'];
        $uid=$pdo->prepare("SELECT user_id FROM teachers WHERE id=?"); $uid->execute([$tid]); $uid=$uid->fetchColumn();
        $pdo->prepare("DELETE FROM teachers WHERE id=?")->execute([$tid]);
        if ($uid) $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
        $msg="<p class='success'>Teacher deleted.</p>";
    }
}
$teachers = $pdo->query("SELECT t.*, u.username, u.email FROM teachers t JOIN users u ON t.user_id=u.id ORDER BY t.teacher_name")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Manage Teachers — Bubulo LMS</title>
<link rel="stylesheet" href="../assets/css/style.css"></head><body>
<div class="layout"><?php include '../includes/sidebar_admin.php'; ?>
<div class="main">
<div class="content">
<?php render_header('👥 Manage Teachers', $pdo); ?>
<?= $msg ?>
<div class="card"><div class="card-header"><h3>Add Teacher</h3></div><div class="card-body">
<form method="POST">
<div class="form-row">
    <div class="form-group"><label>Full Name</label><input type="text" name="fullname" required></div>
    <div class="form-group"><label>Username</label><input type="text" name="username" required autocomplete="off"></div>
</div>
<div class="form-row">
    <div class="form-group"><label>Email</label><input type="email" name="email"></div>
    <div class="form-group"><label>Password</label><input type="password" name="password" required autocomplete="new-password"></div>
</div>
<div class="form-actions"><button type="submit" name="add" class="btn btn-primary" style="width:auto;">&#43; Add Teacher</button></div>
</form></div></div>
<div class="card"><div class="card-header"><h3>All Teachers (<?=count($teachers)?>)</h3></div><div class="card-body" style="padding:0;">
<table><tr><th>#</th><th>Name</th><th>Username</th><th>Email</th><th>Action</th></tr>
<?php foreach ($teachers as $i=>$t): ?>
<tr><td><?=$i+1?></td><td><?=htmlspecialchars($t['teacher_name'])?></td>
<td><?=htmlspecialchars($t['username'])?></td><td><?=htmlspecialchars($t['email'])?></td>
<td><form method="POST" style="display:inline;" onsubmit="return confirm('Delete teacher?')">
<input type="hidden" name="tid" value="<?=$t['id']?>">
<button type="submit" name="delete" class="btn btn-sm btn-red">Delete</button></form></td></tr>
<?php endforeach; ?>
</table></div></div></div></div></div></body></html>
