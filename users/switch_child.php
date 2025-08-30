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

// Fetch user ID
$getUser = $conn->prepare("SELECT id, parent_name FROM users WHERE email = ?");
$getUser->bind_param("s", $user_email);
$getUser->execute();
$userResult = $getUser->get_result();
$userData = $userResult->fetch_assoc();
$user_id = $userData['id'];
$parent_name = $userData['parent_name'];

// Handle selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['child_id'])) {
    $_SESSION['active_child_id'] = $_POST['child_id'];
    header("Location: user_dashboard.php");
    exit();
}

// Fetch children
$children = $conn->prepare("SELECT id, baby_name FROM children WHERE user_id = ?");
$children->bind_param("i", $user_id);
$children->execute();
$childResults = $children->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Switch Child</title>
    <link rel="stylesheet" href="css/dashboard_style.css">
    <style>
        .switch-container {
            max-width: 500px;
            margin: 100px auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        select, button {
            padding: 12px;
            font-size: 16px;
            width: 100%;
            margin-top: 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        button {
            background: #1abc9c;
            color: white;
            border: none;
            cursor: pointer;
        }
        button:hover {
            background: #169f87;
        }
        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            text-decoration: none;
            background-color: #00bcd4;
            color: white;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        .back-button:hover {
            background-color: #009eb5;
        }
    </style>
</head>
<body>

    <!-- ✅ Back button -->
    <a href="user_dashboard.php" class="back-button">Back</a>

    <div class="switch-container">
        <h2>Hello, <?= htmlspecialchars($parent_name) ?> 👋</h2>
        <p>Select the child you'd like to manage</p>
        <form method="POST">
            <select name="child_id" required>
                <option value="">-- Choose a child --</option>
                <?php while ($child = $childResults->fetch_assoc()): ?>
                    <option value="<?= $child['id'] ?>">
                        <?= htmlspecialchars($child['baby_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Switch Account</button>
        </form>
    </div>
</body>
</html>
