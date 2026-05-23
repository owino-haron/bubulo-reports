<?php
session_start();
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    session_unset(); session_destroy(); session_start();
}
if (isset($_SESSION['role'])) {
    header('Location: ' . $_SESSION['role'] . '/dashboard.php'); exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([trim($_POST['username'])]);
    $user = $stmt->fetch();
    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        $_SESSION['fullname'] = $user['fullname'];
        header('Location: ' . $user['role'] . '/dashboard.php'); exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bubulo Secondary School — LMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
<div class="login-box">
    <img src="assets/images/LOGO.png" alt="Logo" class="logo" onerror="this.style.display='none'">
    <h2>Bubulo Secondary School</h2>
    <p>Report Card System</p>
    <p style="font-size:11px;color:#3949ab;margin-bottom:16px;">&#127979; New Curriculum — Formative &amp; Summative Assessment</p>

    <form method="POST" autocomplete="off">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" id="uname" placeholder="Enter username" required autocomplete="off">
        </div>
        <div class="form-group">
            <label>Password</label>
            <div class="pw-wrap">
                <input type="password" name="password" id="pw" placeholder="Enter password" required>
                <span class="pw-toggle" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password'">&#128065;</span>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">&#128274; Login</button>
    </form>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
</div>
<script>
window.addEventListener('load',()=>{
    document.getElementById('uname').value='';
    document.getElementById('pw').value='';
});
</script>
</body>
</html>
