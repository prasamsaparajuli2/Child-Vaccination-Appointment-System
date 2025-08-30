<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: user_authentication.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_email = $_SESSION['user_email'];
$child_id = $_SESSION['active_child_id'] ?? null;

if (!$child_id) {
    echo "<script>alert('Please select a child first.'); window.location.href='switch_child.php';</script>";
    exit();
}

// Fetch completed appointments for the selected child
$stmt = $conn->prepare("SELECT * FROM appointments WHERE email = ? AND child_id = ? AND completed = 1 ORDER BY appointment_date");
$stmt->bind_param("si", $user_email, $child_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/dashboard_style.css">
    <title>Completed Vaccines</title>
    <style>
        body {
            font-family: Arial;
            background-color: #eaf6ff; /* Light blue background */
            padding: 20px;
            margin: 0;
        }
        h2 {
            color: #005f99;
            text-align: center;
            margin-bottom: 20px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        th, td {
            border: 1px solid #b3e0ff;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #b3e0ff;
            color: #00334d;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f2faff;
        }
        p {
            font-size: 16px;
            text-align: center;
            color: #333;
        }
        a {
            text-decoration: none;
            color: #007BFF;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <h2>✅ Completed Vaccines</h2>

    <?php if ($result->num_rows > 0): ?>
        <table>
            <tr>
                <th>Vaccine</th>
                <th>Date</th>
                <th>Time</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No completed vaccines found for the selected child.</p>
    <?php endif; ?>
</body>
</html>




