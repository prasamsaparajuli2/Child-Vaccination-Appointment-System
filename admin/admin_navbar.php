<?php
// admin_navbar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If not logged in as admin, redirect
if (!isset($_SESSION['admin'])) {
    header("Location: adminlogin.html");
    exit();
}
?>

<!-- Admin Navbar -->
<div class="navbar">
    <div class="logo">
        <a href="admin_dashboard.php" style="text-decoration: none; color: inherit;">
            <i class="fas fa-syringe"></i> VaccineCare Admin
        </a>
    </div>
    <div class="nav-links">
        <a href="manage_schedule.php"><i class="fas fa-calendar-alt"></i> Schedule</a>
        <a href="adminapprove.php"><i class="fas fa-check-circle"></i> Approve</a>
        <a href="reminder.php"><i class="fas fa-bell"></i> Reminders</a>
        <a href="news.php"><i class="fas fa-newspaper"></i> News</a>
        <a href="vaccine_info.php"><i class="fas fa-syringe"></i> Vaccines</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>
