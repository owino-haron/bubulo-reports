<?php
// Navbar component - displays navigation menu for all users
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'guest';
?>
<div class="navbar-container">
    <nav class="navbar">
        <div class="navbar-brand">
            <span class="navbar-title">Bubulo LMS</span>
        </div>
        
        <div class="navbar-menu">
            <?php if($role === 'student'): ?>
                <a href="dashboard.php" class="navbar-item <?=$current_page === 'dashboard.php' ? 'active' : ''?>">
                    <span class="navbar-icon">📊</span>
                    <span class="navbar-text">Dashboard</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">👥</span>
                    <span class="navbar-text">My Students</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">📁</span>
                    <span class="navbar-text">Upload Materials</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">📝</span>
                    <span class="navbar-text">Create Assignment</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">✍️</span>
                    <span class="navbar-text">Grade Assignments</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">🧠</span>
                    <span class="navbar-text">Manage Quizzes</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">🏆</span>
                    <span class="navbar-text">Academic Results</span>
                </a>
            <?php elseif($role === 'teacher'): ?>
                <a href="dashboard.php" class="navbar-item <?=$current_page === 'dashboard.php' ? 'active' : ''?>">
                    <span class="navbar-icon">📊</span>
                    <span class="navbar-text">Dashboard</span>
                </a>
                <a href="my_students.php" class="navbar-item <?=$current_page === 'my_students.php' ? 'active' : ''?>">
                    <span class="navbar-icon">👥</span>
                    <span class="navbar-text">My Students</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">📁</span>
                    <span class="navbar-text">Upload Materials</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">📝</span>
                    <span class="navbar-text">Create Assignment</span>
                </a>
                <a href="enter_results.php" class="navbar-item <?=$current_page === 'enter_results.php' ? 'active' : ''?>">
                    <span class="navbar-icon">✍️</span>
                    <span class="navbar-text">Grade Assignments</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">🧠</span>
                    <span class="navbar-text">Manage Quizzes</span>
                </a>
                <a href="view_results.php" class="navbar-item <?=$current_page === 'view_results.php' ? 'active' : ''?>">
                    <span class="navbar-icon">🏆</span>
                    <span class="navbar-text">Academic Results</span>
                </a>
            <?php elseif($role === 'admin'): ?>
                <a href="dashboard.php" class="navbar-item <?=$current_page === 'dashboard.php' ? 'active' : ''?>">
                    <span class="navbar-icon">📊</span>
                    <span class="navbar-text">Dashboard</span>
                </a>
                <a href="manage_students.php" class="navbar-item <?=$current_page === 'manage_students.php' ? 'active' : ''?>">
                    <span class="navbar-icon">👥</span>
                    <span class="navbar-text">My Students</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">📁</span>
                    <span class="navbar-text">Upload Materials</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">📝</span>
                    <span class="navbar-text">Create Assignment</span>
                </a>
                <a href="enter_results.php" class="navbar-item <?=$current_page === 'enter_results.php' ? 'active' : ''?>">
                    <span class="navbar-icon">✍️</span>
                    <span class="navbar-text">Grade Assignments</span>
                </a>
                <a href="#" class="navbar-item">
                    <span class="navbar-icon">🧠</span>
                    <span class="navbar-text">Manage Quizzes</span>
                </a>
                <a href="view_reports.php" class="navbar-item <?=$current_page === 'view_reports.php' ? 'active' : ''?>">
                    <span class="navbar-icon">🏆</span>
                    <span class="navbar-text">Academic Results</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="navbar-end">
            <a href="<?=dirname($_SERVER['PHP_SELF'])?>/../../index.php" class="navbar-item">
                <span class="navbar-icon">🌐</span>
                <span class="navbar-text">School Home</span>
            </a>
            <a href="logout.php" class="navbar-item navbar-logout">
                <span class="navbar-icon">🚪</span>
                <span class="navbar-text">Logout</span>
            </a>
        </div>
    </nav>
</div>
