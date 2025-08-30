<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: user_login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");
$email = $_SESSION['user_email'];

// Fetch user info
$user = $conn->query("SELECT * FROM users WHERE email='$email'")->fetch_assoc();
$user_id = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parent = $_POST['parent_name'];
    $baby = trim($_POST['baby_name']);
    $phone = $_POST['phone'];
    $dob = $_POST['child_dob'];
    $weight = $_POST['child_weight'];
    $gender = $_POST['child_gender'];

    // Phone validation (10 digits only)
    if (!preg_match("/^[0-9]{10}$/", $phone)) {
        echo "<script>alert('Phone number must be exactly 10 digits!'); window.history.back();</script>";
        exit();
    }

    // Update parent info
    $stmt = $conn->prepare("UPDATE users SET parent_name=?, phone=? WHERE email=?");
    $stmt->bind_param("sss", $parent, $phone, $email);
    $stmt->execute();
    $stmt->close();

    // Check if child exists
    $active_child_id = $_SESSION['active_child_id'] ?? null;
    if ($active_child_id && !empty($baby)) {
        // Update existing active child
        $updateChild = $conn->prepare("UPDATE children SET baby_name=?, child_dob=?, child_weight=?, child_gender=? WHERE id=? AND user_id=?");
        $updateChild->bind_param("ssssii", $baby, $dob, $weight, $gender, $active_child_id, $user_id);
        $updateChild->execute();
        $updateChild->close();
    } elseif (!empty($baby)) {
        // No active child – insert new one
        $addChild = $conn->prepare("INSERT INTO children (user_id, baby_name, child_dob, child_weight, child_gender) VALUES (?, ?, ?, ?, ?)");
        $addChild->bind_param("issss", $user_id, $baby, $dob, $weight, $gender);
        $addChild->execute();
        $_SESSION['active_child_id'] = $conn->insert_id; // set active child
        $addChild->close();
    }

    echo "<script>alert('Profile updated successfully!'); window.location='user_dashboard.php';</script>";
    exit();
}

// Fetch active child info
$childDob = $childWeight = $babyName = $childGender = '';
$active_child_id = $_SESSION['active_child_id'] ?? null;

if ($active_child_id) {
    $stmt = $conn->prepare("SELECT * FROM children WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $active_child_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $childInfo = $result->fetch_assoc();
    $stmt->close();

    if ($childInfo) {
        $childDob = $childInfo['child_dob'] ?? '';
        $childWeight = $childInfo['child_weight'] ?? '';
        $babyName = $childInfo['baby_name'] ?? '';
        $childGender = $childInfo['child_gender'] ?? '';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Profile</title>
  <link rel="stylesheet" href="css/edit-profile.css">
</head>
<body>
  <div class="edit-container">
    <h2>Edit Your Profile</h2>
    <form method="POST" onsubmit="return validatePhone()">
      <input type="text" name="parent_name" value="<?= htmlspecialchars($user['parent_name']) ?>" placeholder="Parent Name" required>
      <input type="text" name="baby_name" value="<?= htmlspecialchars($babyName) ?>" placeholder="Baby Name (Optional)">
      <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($user['phone']) ?>" placeholder="Phone Number" required>

      <label>Child Date of Birth:</label>
      <input type="date" name="child_dob" value="<?= htmlspecialchars($childDob) ?>" required>

      <label for="child_gender">Child Gender:</label>
      <input type="text" name="child_gender" id="child_gender" value="<?= htmlspecialchars($childGender) ?>" placeholder="e.g. Male or Female" required>

      <input type="number" name="child_weight" min="1" step="1" value="<?= htmlspecialchars($childWeight) ?>" placeholder="Weight (kg)" required>

      <button type="submit">Save Changes</button>
    </form>
    <a href="user_dashboard.php" class="back-button">← Back to Dashboard</a>
  </div>

  <script>
    function validatePhone() {
      let phone = document.getElementById("phone").value;
      let phonePattern = /^[0-9]{10}$/;
      if (!phonePattern.test(phone)) {
        alert("Phone number must be exactly 10 digits!");
        return false;
      }
      return true;
    }
  </script>
</body>
</html>






