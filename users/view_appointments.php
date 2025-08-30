<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: user_login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_email = $_SESSION['user_email'];
$child_id = $_SESSION['active_child_id'] ?? null;

// Check if a child is selected
if (!$child_id) {
    echo "<script>alert('Please select a child first.'); window.location.href='switch_child.php';</script>";
    exit();
}

// Fetch appointments for the selected child
$stmt = $conn->prepare("SELECT * FROM appointments WHERE email = ? AND child_id = ? ORDER BY appointment_date, appointment_time");
$stmt->bind_param("si", $user_email, $child_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Appointments</title>
    <link rel="stylesheet" href="css/dashboard_style.css">

    <link rel="stylesheet" href="css/view.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        h2 {
            margin-bottom: 20px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #f3f3f3;
        }

        .status-pending {
            color: orange;
            font-weight: bold;
        }

        .status-approved {
            color: green;
            font-weight: bold;
        }

        .status-rejected {
            color: red;
            font-weight: bold;
        }

        .status-completed {
            color: blue;
            font-weight: bold;
        }

        .status-cancelled {
            color: gray;
            font-weight: bold;
        }

        a {
            text-decoration: none;
            color: purple;
        }
    </style>
</head>
<body>
   <?php include 'navbar.php'; ?>



    <h2>My Booked Appointments</h2>

    <?php if ($result->num_rows > 0): ?>
        <table>
            <tr>
                <th>Vaccine</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                    <td><?= $row['appointment_date'] ?></td>
                    <td><?= $row['appointment_time'] ?></td>
                    <td>
                        <?php
                        $status = $row['status'];
                        if ($status === 'completed' || $row['completed'] == 1) {
                            echo '<span class="status-completed">Completed</span>';
                        } elseif ($status === 'approved') {
                            echo '<span class="status-approved">Approved</span>';
                        } elseif ($status === 'rejected') {
                            echo '<span class="status-rejected">Rejected</span>';
                        } elseif ($status === 'cancelled') {
                            echo '<span class="status-cancelled">Cancelled</span>';
                        } else {
                            echo '<span class="status-pending">Pending</span>';
                        }
                        ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No appointments found for the selected child.</p>
    <?php endif; ?>

</body>
</html>


