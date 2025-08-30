<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminlogin.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");

// Initialize variables
$edit_mode = false;
$edit_id = null;
$vaccine_name = "";
$schedule_date = "";
$schedule_time = "";

// Handle edit request
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT vs.id, v.name AS vaccine_name, vs.schedule_date, vs.schedule_time 
                            FROM vaccine_schedules vs 
                            JOIN vaccines v ON vs.vaccine_id = v.id 
                            WHERE vs.id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result) {
        $edit_mode = true;
        $vaccine_name = $result['vaccine_name'];
        $schedule_date = $result['schedule_date'];
        $schedule_time = $result['schedule_time'];
    }
}

// Handle add or update
if (isset($_POST['submit'])) {
    $vaccine = trim($_POST['vaccine_name']);
    $date = $_POST['schedule_date'];
    $time = $_POST['schedule_time'];
    $update_id = $_POST['schedule_id'] ?? null;

    // Check if vaccine exists
    $stmt = $conn->prepare("SELECT id FROM vaccines WHERE name = ?");
    $stmt->bind_param("s", $vaccine);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $vaccine_id = $result->fetch_assoc()['id'];
    } else {
        $stmt = $conn->prepare("INSERT INTO vaccines (name) VALUES (?)");
        $stmt->bind_param("s", $vaccine);
        $stmt->execute();
        $vaccine_id = $stmt->insert_id;
    }

    if ($update_id) {
        $stmt = $conn->prepare("UPDATE vaccine_schedules SET vaccine_id = ?, schedule_date = ?, schedule_time = ? WHERE id = ?");
        $stmt->bind_param("issi", $vaccine_id, $date, $time, $update_id);
        $stmt->execute();
        header("Location: " . $_SERVER['PHP_SELF'] . "?updated=1");
        exit();
    } else {
        $stmt = $conn->prepare("INSERT INTO vaccine_schedules (vaccine_id, schedule_date, schedule_time) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $vaccine_id, $date, $time);
        $stmt->execute();
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM vaccine_schedules WHERE id = $id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Fetch all schedules
$schedules = $conn->query("
    SELECT vs.id, v.name AS vaccine_name, vs.schedule_date, vs.schedule_time
    FROM vaccine_schedules vs
    JOIN vaccines v ON vs.vaccine_id = v.id
    ORDER BY vs.schedule_date, vs.schedule_time
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
     <link rel="stylesheet" href="css/admindashboard-style.css">
    <meta charset="UTF-8">
    <title>Manage Vaccine Schedule</title>
    <link rel="stylesheet" href="css/schedule-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;700&display=swap" rel="stylesheet">
</head>
<body>
    
<div class="container">
    <h1>💉 Vaccine Schedule Management</h1>

    <?php if (isset($_GET['updated'])): ?>
        <p style="color: green; text-align: center;">✅ Schedule updated successfully!</p>
    <?php endif; ?>

    <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="form-box">
        <input type="hidden" name="schedule_id" value="<?= htmlspecialchars($edit_id ?? '') ?>">

        <div class="form-group full-width">
            <label for="vaccine_name">💉 Vaccine(s) Name:</label>
            <textarea name="vaccine_name" placeholder="Enter one or more vaccines, one per line" required><?= htmlspecialchars($vaccine_name) ?></textarea>
        </div>

        <div class="row-group">
            <div class="form-group">
                <label for="schedule_date">📅 Schedule Date:</label>
                <input type="date" name="schedule_date" value="<?= htmlspecialchars($schedule_date) ?>" required>
            </div>

            <div class="form-group">
                <label for="schedule_time">⏰ Schedule Time:</label>
                <input type="time" name="schedule_time" value="<?= htmlspecialchars($schedule_time) ?>" required>
            </div>

            <div class="form-group button-group">
                <label>&nbsp;</label>
                <button type="submit" name="submit"><?= $edit_mode ? 'Update Schedule' : '+ Add Schedule' ?></button>
            </div>
        </div>

        <?php if ($edit_mode): ?>
            <div class="form-group full-width" style="text-align: right;">
                <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="back-button">Cancel</a>
            </div>
        <?php endif; ?>
    </form>

    <h2 class="section-title">📅 Existing Schedules</h2>
    <table>
        <tr>
            <th>Vaccine(s)</th>
            <th>Date</th>
            <th>Time</th>
            <th>Actions</th>
        </tr>
        <?php while ($row = $schedules->fetch_assoc()): ?>
            <tr>
                <td><?= nl2br(htmlspecialchars($row['vaccine_name'])) ?></td>
                <td><?= htmlspecialchars($row['schedule_date']) ?></td>
                <td><?= htmlspecialchars($row['schedule_time']) ?></td>
                <td>
                    <a href="?edit=<?= $row['id'] ?>">✏ Edit</a> |
                    <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this schedule?')">🗑 Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <a href="admindashboard.php" class="back-button">← Back</a>
</div>
</body>
</html>






