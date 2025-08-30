<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminlogin.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Send Reminder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reminder'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token.");
    }

    list($child_id, $email, $vaccine, $due_date) = explode('|', $_POST['appointment_info']);
    $message = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO reminders (child_id, parent_email, vaccine_name, due_date, message, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issss", $child_id, $email, $vaccine, $due_date, $message);
    $stmt->execute();
    $stmt->close();

    mail($email, "Vaccination Reminder: $vaccine", $message, "From: admin@childvaccination.com");

    echo "<script>alert('Reminder sent successfully!'); window.location.href='reminder.php';</script>";
    exit();
}

// Delete Reminder
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'], $_GET['csrf_token'])) {
    if ($_GET['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Invalid CSRF token.");
    }

    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM reminders WHERE id = $id");

    echo "<script>alert('Reminder deleted successfully!'); window.location.href='reminder.php';</script>";
    exit();
}

// Upcoming Appointments
$upcoming = $conn->query("
    SELECT DISTINCT a.child_id, a.email, a.vaccine_name, a.appointment_date,
           IFNULL(c.baby_name, u.parent_name) AS display_name
    FROM appointments a
    LEFT JOIN children c ON a.child_id = c.id
    LEFT JOIN users u ON a.email = u.email
    WHERE a.status = 'approved' AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date
");

$reminders = $conn->query("SELECT * FROM reminders ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Send Vaccination Reminder</title>
    <link rel="stylesheet" href="css/reminder-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
   <style>
    body {
        font-family: 'Segoe UI', sans-serif;
        padding: 20px;
        background: #f2f9ff;
        color: #333;
    }

    h2, h3 {
        color: #007BFF;
        margin-bottom: 20px;
    }

    textarea, select, input {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
        border-radius: 6px;
        border: 1px solid #bcdffb;
        background-color: #fff;
        font-size: 15px;
    }

    button {
        background: #007BFF;
        color: white;
        padding: 10px 20px;
        font-size: 15px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }

    button:hover {
        background-color: #0056b3;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 30px;
        background: white;
        border: 1px solid #e0e0e0;
    }

    th, td {
        padding: 12px 15px;
        border: 1px solid #ddd;
        text-align: left;
    }

    th {
        background-color: #007BFF;
        color: #fff;
        font-weight: bold;
    }

    .back-button {
        display: inline-block;
        margin-top: 30px;
        padding: 10px 20px;
        background: #6c757d;
        color: white;
        text-decoration: none;
        border-radius: 6px;
    }

    .back-button:hover {
        background-color: #5a6268;
    }

    .delete-btn {
        background-color: #dc3545;
        color: white;
        padding: 8px 14px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        transition: background-color 0.2s ease;
    }

    .delete-btn i {
        margin-right: 6px;
    }

    .delete-btn:hover {
        background-color: #c82333;
    }
</style>


</head>
<body>

<h2>📢 Send Vaccination Reminder</h2>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

    <label>Select Appointment:</label>
    <select name="appointment_info" required>
        <option value="">-- Select Name, Vaccine & Date --</option>
        <?php while ($row = $upcoming->fetch_assoc()): ?>
            <option value="<?= $row['child_id'] ?>|<?= $row['email'] ?>|<?= $row['vaccine_name'] ?>|<?= $row['appointment_date'] ?>">
                <?= htmlspecialchars($row['display_name']) ?> - <?= $row['vaccine_name'] ?> (<?= $row['appointment_date'] ?>)
            </option>
        <?php endwhile; ?>
    </select>

    <label>Reminder Message:</label>
    <textarea name="message" placeholder="Enter the reminder message here..." required></textarea>

    <button type="submit" name="send_reminder"><i class="fas fa-paper-plane"></i> Send Reminder</button>
</form>

<h3>📬 Recently Sent Reminders</h3>
<?php if ($reminders->num_rows > 0): ?>
    <table>
        <tr>
            <th>Email</th>
            <th>Vaccine</th>
            <th>Due Date</th>
            <th>Message</th>
            <th>Action</th>
        </tr>
        <?php while ($r = $reminders->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($r['parent_email']) ?></td>
                <td><?= htmlspecialchars($r['vaccine_name']) ?></td>
                <td><?= $r['due_date'] ?></td>
                <td><?= htmlspecialchars($r['message']) ?></td>
                <td>
                    <a class="delete-btn" href="?delete=<?= $r['id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>" onclick="return confirm('Delete this reminder?')">
                        <i class="fas fa-trash-alt"></i> Delete
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <p>No reminders sent yet.</p>
<?php endif; ?>

<a href="admindashboard.php" class="back-button">Back</a>

</body>
</html>





