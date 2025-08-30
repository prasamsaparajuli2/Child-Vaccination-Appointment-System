<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminlogin.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Dashboard Statistics
$total_users = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$total_appointments = $conn->query("SELECT COUNT(*) FROM appointments")->fetch_row()[0];

// Today's vaccine appointments (pending + approved)
$today = date('Y-m-d');
$users_today = $conn->query("
  SELECT COUNT(DISTINCT email) 
  FROM appointments 
  WHERE appointment_date = '$today' 
  AND status IN ('approved', 'pending')
")->fetch_row()[0];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - VaccineCare</title>
  <link rel="stylesheet" href="css/admindashboard-style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <!-- Navigation -->
  <div class="navbar">
    <div class="logo">
      <i class="fas fa-syringe"></i> VaccineCare Admin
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

  <!-- Main Content -->
  <div class="main-content">
    <h2>Welcome, Admin</h2>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards">
      <div class="card">
        <h3>Total Users</h3>
        <p><?= $total_users ?></p>
      </div>
      <div class="card">
        <h3>Appointments</h3>
        <p><?= $total_appointments ?></p>
      </div>
      <div class="card">
        <h3>Vaccines Today</h3>
        <p><?= $users_today ?></p>
      </div>
    </div>

    <!-- Chart Section -->
    <div style="max-width: 600px; margin: 40px auto;">
      <canvas id="dashboardChart"></canvas>
    </div>
  </div>

  <!-- Chart JS -->
  <script>
    const ctx = document.getElementById('dashboardChart').getContext('2d');
    const dashboardChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Users', 'Appointments', 'Vaccines Today'],
        datasets: [{
          label: 'System Statistics',
          data: [<?= $total_users ?>, <?= $total_appointments ?>, <?= $users_today ?>],
          backgroundColor: ['#00bcd4', '#4caf50', '#ff9800'],
          borderRadius: 8,
          barThickness: 40
        }]
      },
      options: {
        responsive: true,
        scales: {
          y: {
            beginAtZero: true,
            ticks: { stepSize: 10 }
          }
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#1e2a3a',
            titleColor: '#fff',
            bodyColor: '#fff'
          }
        }
      }
    });
  </script>

</body>
</html>




