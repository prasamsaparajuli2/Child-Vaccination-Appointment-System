<?php
session_start();
$conn = new mysqli("localhost", "root", "", "child");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['email']; // Email or phone
    $password = $_POST['password'];

    // Fetch user by email or phone
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? OR phone = ?");
    $stmt->bind_param("ss", $user, $user);
    $stmt->execute();

    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // ✅ Use password_verify for hashed passwords
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_email'] = $row['email'];

            // Fetch children for this user
            $childRes = $conn->prepare("SELECT id FROM children WHERE user_id = ? LIMIT 2");
            $childRes->bind_param("i", $row['id']);
            $childRes->execute();
            $childResult = $childRes->get_result();

            if ($childResult->num_rows === 1) {
                // If only one child, set session directly
                $child = $childResult->fetch_assoc();
                $_SESSION['active_child_id'] = $child['id'];
                header("Location: user_dashboard.php");
            } elseif ($childResult->num_rows > 1) {
                // If multiple children, redirect to switch child
                header("Location: switch_child.php");
            } else {
                // No child, redirect to add child
                header("Location: add-child.php");
            }
            exit();
        }
    }

    // If login fails
    echo "<script>alert('Login failed!'); window.location.href='user_authentication.html';</script>";
}
?>


