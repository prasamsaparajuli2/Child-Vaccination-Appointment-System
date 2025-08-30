<?php
// navbar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<header class="dashboard-header fade-in delay-1">
  <div class="logo-area">
    <div class="logo-icon">💉</div>
   <a href="user_dashboard.php" class="logo-text">VaccineCare</a>

  </div>
  <nav class="navbar">
    <a href="book_appointments.php">Book</a>
    <a href="view_appointments.php">View Status</a>
    <a href="news.php">News</a>
    <a href="reminders.php">Alert</a>
    <a href="reschedule_appointment.php">Reschedule</a>
    <a href="upcoming-vaccines.php">Upcoming Vaccines</a>
    <a href="add-child.php">Add Child</a>
    <a href="switch_child.php">Switch Child</a>
    <a href="user_logout.php" class="logout-button">Logout</a>
  </nav>
</header>
