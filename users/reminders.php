<?php
if (!isset($conn)) {
    $conn = new mysqli("localhost", "root", "", "child");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
}

session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: user_authentication.html");
    exit();
}

$user_email = $_SESSION['user_email'];
$active_child_id = $_SESSION['active_child_id'] ?? null;

if (!$active_child_id) {
    echo "<p style='color:red;'>Please select a child to view reminders.</p>";
    return;
}

$reminders = $conn->prepare("SELECT * FROM reminders WHERE parent_email = ? AND child_id = ?");
$reminders->bind_param("si", $user_email, $active_child_id);
$reminders->execute();
$reminderResults = $reminders->get_result();
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Vaccination Reminders</title>
  <link rel="stylesheet" href="css/dashboard-style.css">
  <link rel="stylesheet" href="css/dashboard_style.css">

  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(to bottom right, #e0f7fa, #f2fbff);
      margin: 0;
      padding: 0;
    }

    .reminders {
      max-width: 800px;
      margin: 80px auto;
      padding: 30px;
      background-color: #ffffff;
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    .reminders h3 {
      font-size: 26px;
      color: #007c91;
      margin-bottom: 20px;
      text-align: center;
    }

    .reminder-card {
      background-color: #e0f7fa;
      border-left: 5px solid #00bcd4;
      padding: 20px;
      margin-bottom: 20px;
      border-radius: 10px;
    }

    .reminder-card h4 {
      margin: 0 0 8px;
      color: #004d40;
    }

    .reminder-card p {
      margin: 4px 0;
      color: #333;
    }

    .no-reminders {
      text-align: center;
      color: #777;
      font-style: italic;
      margin-top: 20px;
    }

    .back-btn {
      position: fixed;
      top: 20px;
      left: 20px;
      padding: 10px 18px;
      background-color: #00bcd4;
      color: #fff;
      font-weight: 600;
      border-radius: 8px;
      text-decoration: none;
      box-shadow: 0 4px 10px rgba(0, 188, 212, 0.2);
      z-index: 1000;
      transition: background-color 0.3s ease, transform 0.2s ease;
    }

    .back-btn:hover {
      background-color: #009cb5;
      transform: translateY(-2px);
    }
  </style>
</head>
<body>

  <?php include 'navbar.php'; ?>


  <section class="reminders">
    <h3>📬 Vaccination Reminders</h3>
    <?php if ($reminderResults->num_rows > 0): ?>
      <?php while ($reminder = $reminderResults->fetch_assoc()): ?>
        <div class="reminder-card">
          <h4>💉 <?= htmlspecialchars($reminder['vaccine_name']) ?></h4>
          <p><strong>Due:</strong> <?= date('d M Y', strtotime($reminder['due_date'])) ?></p>
          <p><?= nl2br(htmlspecialchars($reminder['message'])) ?></p>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="no-reminders">No vaccination reminders yet for this child.</p>
    <?php endif; ?>
  </section>

</body>
</html>


