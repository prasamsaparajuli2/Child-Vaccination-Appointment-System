<?php
session_start();
$conn = new mysqli("localhost", "root", "", "child");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $parent = $_POST['parent_name'];
    $baby = $_POST['baby_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $dob = $_POST['child_dob'];
    $weight = $_POST['child_weight'];
    $gender = $_POST['child_gender']; // Child gender from form
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($password !== $confirm) {
        echo "<script>alert('Passwords do not match'); window.history.back();</script>";
        exit();
    }

    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows > 0) {
        echo "<script>alert('Email already registered'); window.history.back();</script>";
        exit();
    }

    // Insert parent into users table
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (parent_name, email, phone, password) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $parent, $email, $phone, $hashed);

    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;

        // Insert child into children table
        $childStmt = $conn->prepare("INSERT INTO children (user_id, baby_name, child_dob, child_weight, child_gender) VALUES (?, ?, ?, ?, ?)");
        $childStmt->bind_param("issss", $user_id, $baby, $dob, $weight, $gender);
        $childStmt->execute();

        // ✅ DO NOT log the user in automatically
        echo "<script>alert('Registration successful! Please log in.'); window.location='user_authentication.html';</script>";
        exit();
    } else {
        echo "<script>alert('Registration failed!'); window.history.back();</script>";
    }
}
?>




