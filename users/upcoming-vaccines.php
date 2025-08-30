<?php
session_start();
if (!isset($_SESSION['user_email']) || !isset($_SESSION['active_child_id'])) {
    header("Location: user_authentication.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$child_id = $_SESSION['active_child_id'];

// Fetch baby name and DOB
$query = $conn->prepare("SELECT baby_name, child_dob FROM children WHERE id = ?");
$query->bind_param("i", $child_id);
$query->execute();
$result = $query->get_result();
$child = $result->fetch_assoc();
$query->close();

$baby_name = $child['baby_name'];
$dob = new DateTime($child['child_dob']);

// Define vaccine schedule (start from 6 weeks)
$vaccines = [
    ["DPT,Hep B and Hib I\nPolio I\nRotarix I\nPCV 10 I", "6 weeks"],
    ["DPT,Hep B and Hib II\nPolio II\nRotarix II\nPCV 10 II", "10 weeks"],
    ["DPT,Hep B and Hib III\nPolio III\nFIPV I", "14 weeks"],
    ["Measles-Rubella First\nPCV 10 III\nFIPV II", "9 months"],
    ["Japanese Encephalitis", "1 year and above"],
    ["Measles-Rubella Second", "15 months"],
   
];

// Prepare due vaccines
$due_vaccines = [];
foreach ($vaccines as $group) {
    $vaccineList = preg_split("/\r\n|\n|\r/", $group[0]); // Split multiple lines
    $recommended = $group[1];

    // Calculate due date
    if (strpos($recommended, 'weeks') !== false) {
        $weeks = (int) filter_var($recommended, FILTER_SANITIZE_NUMBER_INT);
        $due_date = clone $dob;
        $due_date->modify("+$weeks weeks");
    } elseif (strpos($recommended, 'months') !== false) {
        $months = (int) filter_var($recommended, FILTER_SANITIZE_NUMBER_INT);
        $due_date = clone $dob;
        $due_date->modify("+$months months");
    } elseif (strpos($recommended, 'year') !== false) {
        $years = (int) filter_var($recommended, FILTER_SANITIZE_NUMBER_INT);
        $due_date = clone $dob;
        $due_date->modify("+$years years");
    } else {
        $due_date = null;
    }

    foreach ($vaccineList as $vaccine) {
        $vaccine = trim($vaccine);
        if ($vaccine === '') continue;
        $due_vaccines[] = [
            'name' => $vaccine,
            'recommended_age' => $recommended,
            'due_date' => $due_date ? $due_date->format('Y-m-d') : 'Unknown'
        ];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/dashboard_style.css">

    <title>Upcoming Vaccines</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f8ff;
            padding: 20px;
        }

        h2 {
            color: #0077aa;
            text-align: center;
        }

        table {
            margin: 0 auto;
            border-collapse: collapse;
            width: 90%;
            background: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #0077aa;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .back-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background-color: #0077aa;
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }

        .back-btn:hover {
            background-color: #005d85;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>


<h2>Upcoming Vaccines for <?= htmlspecialchars($baby_name) ?></h2>

<table>
    <tr>
        <th>Vaccine</th>
        <th>Recommended Age</th>
        <th>Due Date</th>
    </tr>
    <?php foreach ($due_vaccines as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['name']) ?></td>
            <td><?= htmlspecialchars($item['recommended_age']) ?></td>
            <td><?= htmlspecialchars($item['due_date']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>


</body>
</html>

