<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: user_authentication.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
$email = $_SESSION['user_email'];

// Step 1: Handle Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_id'])) {
    $schedule_id = $_POST['schedule_id'];
    $child_id = $_SESSION['active_child_id'] ?? null;

    if (!$child_id) {
        echo "<script>alert('No child selected.'); window.location.href='user_dashboard.php';</script>";
        exit();
    }

    // Get baby name
    $stmt = $conn->prepare("SELECT baby_name FROM children WHERE id = ?");
    $stmt->bind_param("i", $child_id);
    $stmt->execute();
    $baby = $stmt->get_result()->fetch_assoc();
    $baby_name = $baby['baby_name'] ?? 'Baby';

    // Get parent name
    $stmt = $conn->prepare("SELECT parent_name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $parent_name = $user['parent_name'];

    // Get selected schedule
    $stmt = $conn->prepare("SELECT v.name AS vaccine_name, vs.schedule_date, vs.schedule_time
                            FROM vaccine_schedules vs
                            JOIN vaccines v ON vs.vaccine_id = v.id
                            WHERE vs.id = ?");
    $stmt->bind_param("i", $schedule_id);
    $stmt->execute();
    $schedule = $stmt->get_result()->fetch_assoc();

    if ($schedule) {
        $stmt = $conn->prepare("INSERT INTO appointments (email, parent_name, baby_name, vaccine_name, appointment_date, appointment_time, status, completed, child_id)
                                VALUES (?, ?, ?, ?, ?, ?, 'pending', 0, ?)");
        $stmt->bind_param("ssssssi", $email, $parent_name, $baby_name, $schedule['vaccine_name'], $schedule['schedule_date'], $schedule['schedule_time'], $child_id);
        if ($stmt->execute()) {
            echo "<script>alert('Appointment booked successfully!'); window.location.href='user_dashboard.php';</script>";
        } else {
            echo "<script>alert('Booking failed.');</script>";
        }
    }
}

// Only fetch distinct vaccines from future schedules
$today = date('Y-m-d');
$stmt = $conn->prepare("
    SELECT DISTINCT v.id, v.name 
    FROM vaccines v
    JOIN vaccine_schedules vs ON vs.vaccine_id = v.id
    WHERE vs.schedule_date >= ?
    ORDER BY vs.schedule_date ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$vaccines = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Book Vaccination Appointment</title>
  <link rel="stylesheet" href="css/dashboard_style.css">

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(to bottom right, #e0f7fa, #f2fbff);
      margin: 0;
      padding: 0;
    }

    h2 {
      text-align: center;
      color: #007c91;
      margin-top: 60px;
      font-size: 28px;
    }

    .form-container {
      max-width: 450px;
      margin: 50px auto;
      padding: 40px;
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
      position: relative;
    }

    form label {
      display: block;
      margin: 10px 0 5px;
      font-weight: 600;
      color: #333;
    }

    form select, form button {
      width: 100%;
      padding: 12px;
      border-radius: 8px;
      border: 1px solid #ccc;
      margin-bottom: 20px;
      font-size: 16px;
    }

    form button {
      background-color: #00bcd4;
      color: white;
      border: none;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    form button:hover {
      background-color: #009cb5;
    }

    .back-btn {
      position: fixed;
      top: 20px;
      left: 20px;
      background-color: #00bcd4;
      color: #fff;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      transition: background-color 0.3s ease, transform 0.2s ease;
      box-shadow: 0 4px 10px rgba(0, 188, 212, 0.2);
    }

    .back-btn:hover {
      background-color: #009cb5;
      transform: translateY(-2px);
    }
  </style>

  <script>
    function fetchSchedules(vaccineId) {
        const scheduleDropdown = document.getElementById('schedule-container');
        if (!vaccineId) {
            scheduleDropdown.innerHTML = '<option value="">-- Select --</option>';
            return;
        }

        fetch("get_schedules.php?vaccine_id=" + vaccineId)
            .then(response => response.json())
            .then(data => {
                scheduleDropdown.innerHTML = '<option value="">-- Select --</option>';
                data.forEach(item => {
                    scheduleDropdown.innerHTML += `<option value="${item.id}">Date: ${item.date}, Time: ${item.time}</option>`;
                });
            });
    }
  </script>
</head>
<body>

  <?php include 'navbar.php'; ?>


  <a href="user_dashboard.php" class="back-btn">Back</a>

  <h2>Book Vaccination Appointment</h2>

  <div class="form-container">
    <form method="POST">
      <label for="vaccine">Select Vaccine:</label>
      <select id="vaccine" onchange="fetchSchedules(this.value)" required>
        <option value="">-- Select Vaccine --</option>
        <?php while ($v = $vaccines->fetch_assoc()): ?>
          <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></option>
        <?php endwhile; ?>
      </select>

      <label for="schedule">Select Available Date & Time:</label>
      <select name="schedule_id" id="schedule-container" required>
        <option value="">-- Select --</option>
      </select>

      <button type="submit">Book Appointment</button>
    </form>
  </div>

</body>
</html>












