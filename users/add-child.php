<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

$conn = new mysqli("localhost", "root", "", "child");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user_email'])) {
    header("Location: user_authentication.html");
    exit();
}

$user_email = $_SESSION['user_email'];

// Get user ID from email
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$stmt->bind_result($user_id);
$stmt->fetch();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baby_name = $_POST['baby_name'] ?? '';
    $child_dob = $_POST['child_dob'] ?? '';
    $child_weight = $_POST['child_weight'] ?? 0;
    $child_gender = $_POST['child_gender'] ?? '';

    if ($baby_name && $child_dob && $child_weight > 0 && $child_gender) {
        $stmt = $conn->prepare("INSERT INTO children (user_id, baby_name, child_dob, child_weight, child_gender) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $baby_name, $child_dob, $child_weight, $child_gender);

        if ($stmt->execute()) {
            echo "<script>alert('Child added successfully!'); window.location.href='user_dashboard.php';</script>";
        } else {
            echo "<p>Error inserting child.</p>";
        }
    } else {
        echo "<p>All fields are required and weight must be positive.</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/dashboard_style.css">

  <title>Add Child</title>
  <link rel="stylesheet" href="css/addchild.css">
</head>
<body>
<?php include 'navbar.php'; ?>

  <h2>Add a Child</h2>
  <form method="POST">
    <input type="text" name="baby_name" placeholder="Baby Name" required><br><br>
    
    <label>Date of Birth:</label><br>
    <input type="date" name="child_dob" required><br><br>

    <input type="text" name="child_gender" placeholder="Child Gender (e.g. Male or Female)" required><br><br>

    <input type="number" name="child_weight" min="1" step="0.1" placeholder="Weight (kg)" required><br><br>
    
    <button type="submit">Add Child</button>
   


  </form>
</body>
</html>

