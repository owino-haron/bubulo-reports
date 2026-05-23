<?php $page = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../assets/images/LOGO.png" alt="Logo" onerror="this.style.display='none'">
        <h3>Bubulo Secondary School</h3>
        <p>LMS - Admin Portal</p>
    </div>
    <nav>
        <a href="dashboard.php" class="<?= $page==='dashboard.php'?'active':'' ?>">
            <span class="nav-icon">&#128200;</span> Dashboard
        </a>
        <a href="manage_students.php" class="<?= $page==='manage_students.php'?'active':'' ?>">
            <span class="nav-icon">&#128106;</span> Students
        </a>
        <a href="manage_teachers.php" class="<?= $page==='manage_teachers.php'?'active':'' ?>">
            <span class="nav-icon">&#128104;&#8205;&#127979;</span> Teachers
        </a>
        <a href="manage_classes.php" class="<?= $page==='manage_classes.php'?'active':'' ?>">
            <span class="nav-icon">&#127979;</span> Classes
        </a>
        <a href="manage_subjects.php" class="<?= $page==='manage_subjects.php'?'active':'' ?>">
            <span class="nav-icon">&#128218;</span> Subjects
        </a>
        <a href="enter_results.php" class="<?= $page==='enter_results.php'?'active':'' ?>">
            <span class="nav-icon">&#9999;</span> Enter Results
        </a>
        <a href="manage_terms.php" class="<?= $page==='manage_terms.php'?'active':'' ?>">
            <span class="nav-icon">&#128197;</span> Terms
        </a>
        <a href="view_reports.php" class="<?= $page==='view_reports.php'?'active':'' ?>">
            <span class="nav-icon">&#128196;</span> Report Cards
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
