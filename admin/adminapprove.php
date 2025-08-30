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

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle approve/reject/complete actions
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'], $_GET['id'], $_GET['csrf_token'])) {
    if ($_GET['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'approved' WHERE id = ?");
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'rejected' WHERE id = ?");
    } elseif ($action === 'complete') {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'completed', completed = 1 WHERE id = ?");
    } else {
        die('Invalid action');
    }

    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        echo "<script>alert('Action completed successfully'); window.location.href='adminapprove.php';</script>";
        exit();
    }
}

// Fetch appointments and group by date
$result = $conn->query("SELECT * FROM appointments ORDER BY appointment_date DESC, appointment_time ASC");
$appointments_by_date = [];

while ($row = $result->fetch_assoc()) {
    $appointments_by_date[$row['appointment_date']][] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointment Approval</title>
    <link rel="stylesheet" href="css/approve-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        h2 { margin-bottom: 20px; }
        h3 { margin-top: 40px; color: #2c3e50; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: left; }
        th { background: #f0f0f0; }
        .btn { padding: 6px 10px; text-decoration: none; border-radius: 4px; margin-right: 5px; display: inline-block; }
        .btn-approve { background-color: #2ecc71; color: white; }
        .btn-reject { background-color: #e74c3c; color: white; }
        .btn-complete { background-color: #3498db; color: white; }
        .status-completed { color: green; font-weight: bold; }
        .status-cancelled { color: orange; font-weight: bold; }
        .status-rejected { color: red; font-weight: bold; }
        .back-button {
            display: inline-block;
            margin-top: 30px;
            padding: 10px 20px;
            background: #007BFF;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .back-button:hover {
            background-color: #0056b3;
        }
        .date-summary {
            font-weight: bold;
            background: #fdfdfd;
            padding: 8px;
            margin-top: 10px;
            border-left: 4px solid #007BFF;
        }
    </style>
</head>
<body>
    <a href="admindashboard.php" class="back-button">← Back</a>

<h2><i class="fas fa-calendar-check"></i> Appointment Approval Panel</h2>

<?php if (count($appointments_by_date) > 0): ?>
    <?php foreach ($appointments_by_date as $date => $appointments): ?>
        <h3><?= date('F j, Y', strtotime($date)) ?></h3>
        <div class="date-summary">Total Appointments: <?= count($appointments) ?></div>
        <table>
            <thead>
            <tr>
                <th>Baby Name</th>
                <th>Parent Name</th>
                <th>Email</th>
                <th>Vaccine</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($appointments as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['baby_name']) ?></td>
                    <td><?= htmlspecialchars($row['parent_name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                    <td><?= $row['appointment_date'] ?></td>
                    <td><?= $row['appointment_time'] ?></td>
                    <td>
                        <?php
                        if ($row['status'] === 'cancelled') {
                            echo "<span class='status-cancelled'>Cancelled</span>";
                        } elseif ($row['status'] === 'rejected') {
                            echo "<span class='status-rejected'>Rejected</span>";
                        } elseif ($row['completed']) {
                            echo "<span class='status-completed'>Completed ✅</span>";
                        } else {
                            echo ucfirst($row['status']);
                        }
                        ?>
                    </td>
                  <td>
    <?php if ($row['status'] === 'pending'): ?>
        <div class="action-buttons">
            <a class="btn btn-approve" href="adminapprove.php?action=approve&id=<?= $row['id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>">Approve</a>
            <a class="btn btn-reject" href="adminapprove.php?action=reject&id=<?= $row['id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>">Reject</a>
        </div>
    <?php elseif ($row['status'] === 'approved' && !$row['completed']): ?>
        <a class="btn btn-complete" href="adminapprove.php?action=complete&id=<?= $row['id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>">Mark Complete</a>
    <?php else: ?>
        <span>—</span>
    <?php endif; ?>
</td>

                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
<?php else: ?>
    <p>No appointments found.</p>
<?php endif; ?>



</body>
</html>










