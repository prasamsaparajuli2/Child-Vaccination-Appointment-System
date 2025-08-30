<?php
session_start();
$conn = new mysqli("localhost", "root", "", "Child");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$email = $_POST['email'];
$password = md5($_POST['password']);

$sqli = "SELECT * FROM admin WHERE email = ? AND password = ?";
$stmt = $conn->prepare($sqli);
$stmt->bind_param("ss", $email, $password);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $_SESSION['admin'] = $email;
    header("Location: admindashboard.php");
} else {
    echo "<script>alert('Invalid Login'); window.location.href='adminlogin.html';</script>";
}
?>
