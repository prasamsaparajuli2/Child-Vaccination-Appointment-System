<?php
session_start();
if (!isset($_SESSION['user_email']) || !isset($_SESSION['active_child_id']) || !isset($_GET['dose_id'])) {
    header("Location: user_dashboard.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
$dose_id = intval($_GET['dose_id']);
$user_email = $_SESSION['user_email'];
$child_id = $_SESSION['active_child_id'];

// Fetch dose details
$dose = $conn->query("SELECT * FROM dose_packages WHERE id = $dose_id")->fetch_assoc();
$schedule = $conn->query("SELECT * FROM dose_schedule WHERE dose_id = $dose_id")->fetch_assoc();
$vaccines = $conn->query("SELECT vaccine_name FROM dose_vaccines WHERE dose_id = $dose_id");

$alreadyBooked = $conn->query("SELECT * FROM dose_bookings WHERE child_id = $child_id AND dose_id = $dose_id")->num_rows > 0;

// Booking action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyBooked && $schedule) {
    // Get baby and parent name
    $baby = $conn->query("SELECT baby_name FROM children WHERE id = $child_id")->fetch_assoc();
    $user = $conn->query("SELECT parent_name FROM users WHERE email = '$user_email'")->fetch_assoc();
    $baby_name = $baby['baby_name'];
    $parent_name = $user['parent_name'];

    // Insert each vaccine into appointments
    while ($v = $vaccines->fetch_assoc()) {
        $vaccine_name = $v['vaccine_name'];
        $stmt = $conn->prepare("INSERT INTO appointments (email, parent_name, baby_name, vaccine_name, appointment_date, appointment_time, status, completed, child_id)
                                VALUES (?, ?, ?, ?, ?, ?, 'pending', 0, ?)");
        $stmt->bind_param("ssssssi", $user_email, $parent_name, $baby_name, $vaccine_name, $schedule['schedule_date'], $schedule['schedule_time'], $child_id);
        $stmt->execute();
    }

    // One record in dose_bookings table
    $conn->query("INSERT INTO dose_bookings (user_id, child_id, dose_id, booking_date, booking_time, status)
                  VALUES ((SELECT id FROM users WHERE email = '$user_email'), $child_id, $dose_id, '{$schedule['schedule_date']}', '{$schedule['schedule_time']}', 'Pending')");

    echo "<script>alert('Dose booked successfully!'); window.location.href='user_dashboard.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Confirm Dose Booking</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f9ff; padding: 30px; }
        .box {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        h2 { color: #007BFF; }
        ul { padding-left: 20px; }
        button {
            padding: 10px 20px;
            background: #007BFF;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            margin-top: 20px;
        }
        .note { color: red; font-weight: bold; }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: #007BFF;
        }
    </style>
</head>
<body>

<div class="box">
    <h2><?= htmlspecialchars($dose['dose_label']) ?> (<?= htmlspecialchars($dose['recommended_age']) ?>)</h2>

    <p><strong>Scheduled:</strong>
        <?= $schedule['schedule_date'] ?? 'Not Scheduled' ?> at
        <?= $schedule['schedule_time'] ?? '-' ?>
    </p>

    <p><strong>Vaccines in this dose:</strong></p>
    <ul>
        <?php
        $vaccines->data_seek(0); // reset pointer
        while ($v = $vaccines->fetch_assoc()) {
            echo "<li>" . htmlspecialchars($v['vaccine_name']) . "</li>";
        }
        ?>
    </ul>

    <?php if ($alreadyBooked): ?>
        <p class="note">You already booked this dose.</p>
    <?php elseif (!$schedule): ?>
        <p class="note">This dose has not been scheduled yet. Please wait for admin to set a date/time.</p>
    <?php else: ?>
        <form method="POST">
            <button type="submit">Confirm Booking</button>
        </form>
    <?php endif; ?>

    <a href="upcoming-vaccines.php" class="back-link">← Back to Upcoming Vaccines</a>
</div>

</body>
</html>
