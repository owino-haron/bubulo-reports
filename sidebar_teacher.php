<?php $page = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../assets/images/LOGO.png" alt="Logo" onerror="this.style.display='none'">
        <h3>Bubulo Secondary School</h3>
        <p>Report Card System - Teacher</p>
    </div>
    <nav>
        <a href="dashboard.php" class="<?= $page==='dashboard.php'?'active':'' ?>">
            <span class="nav-icon">&#128200;</span> Dashboard
        </a>
        <a href="enter_results.php" class="<?= $page==='enter_results.php'?'active':'' ?>">
            <span class="nav-icon">&#9999;</span> Enter Results
        </a>
        <a href="view_results.php" class="<?= $page==='view_results.php'?'active':'' ?>">
            <span class="nav-icon">&#128196;</span> View Reports
        </a>
        <div style="margin: 10px 16px; border-top: 1px solid rgba(255,255,255,0.1);"></div>
        <a href="../index.php">
            <span class="nav-icon">&#127968;</span> School Home
        </a>
        <a href="logout.php">
            <span class="nav-icon">&#128682;</span> Logout
        </a>
    </nav>
    <div class="sidebar-footer">&#169; <?= date('Y') ?> Bubulo SS</div>
</div>
