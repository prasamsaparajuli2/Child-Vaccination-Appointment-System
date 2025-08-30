<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminlogin.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Add new vaccine info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $stmt = $conn->prepare("INSERT INTO vaccine_info (name, details) VALUES (?, ?)");
    $stmt->bind_param("ss", $_POST['name'], $_POST['details']);
    $stmt->execute();
    $stmt->close();
    header("Location: vaccine_info.php");
    exit();
}

// Delete vaccine
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'], $_GET['csrf_token'])) {
    if ($_GET['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $stmt = $conn->prepare("DELETE FROM vaccine_info WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    $stmt->execute();
    $stmt->close();
    header("Location: vaccine_info.php");
    exit();
}

// Fetch vaccine list
$result = $conn->query("SELECT * FROM vaccine_info ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Manage Vaccines</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f8f9fa;
      padding: 40px;
    }

    h2 {
      margin-bottom: 20px;
    }

    .form-container {
      background: #ffffff;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 30px;
      box-shadow: 0 0 10px rgba(0,0,0,0.05);
    }

    .form-container input,
    .form-container textarea {
      width: 100%;
      padding: 10px;
      margin-top: 10px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 14px;
    }

    .form-container button {
      margin-top: 15px;
      padding: 10px 20px;
      background: #007bff;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 15px;
      cursor: pointer;
    }

    .form-container button:hover {
      background-color: #0056b3;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 0 10px rgba(0,0,0,0.05);
    }

    th, td {
      padding: 12px 15px;
      border-bottom: 1px solid #ddd;
      vertical-align: top;
    }

    th {
      background-color: #007bff;
      color: white;
      text-align: left;
    }

    .delete-btn {
      background-color: #dc3545;
      color: white;
      padding: 6px 12px;
      border-radius: 6px;
      text-decoration: none;
      font-size: 14px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border: none;
      transition: background-color 0.2s ease-in-out;
    }

    .delete-btn:hover {
      background-color: #bb2d3b;
    }

    .back-btn {
      margin-top: 20px;
      display: inline-block;
      background: #6c757d;
      color: white;
      padding: 8px 16px;
      border-radius: 5px;
      text-decoration: none;
    }

    .back-btn:hover {
      background: #5a6268;
    }
  </style>
</head>
<body>

  <h2><i class="fas fa-syringe"></i> Vaccine Information Management</h2>

  <div class="form-container">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <label>Vaccine Name:</label>
      <input type="text" name="name" required>

      <label>Details:</label>
      <textarea name="details" rows="4" required></textarea>

      <button type="submit" name="add"><i class="fas fa-plus"></i> Add Vaccine</button>
    </form>
  </div>

  <?php if ($result->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>Vaccine Name</th>
          <th>Details</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= nl2br(htmlspecialchars($row['details'])) ?></td>
            <td>
              <a class="delete-btn" href="?delete=<?= $row['id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>" onclick="return confirm('Are you sure you want to delete this vaccine?')">
                <i class="fas fa-trash-alt"></i> Delete
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p>No vaccine data found. Please add one above.</p>
  <?php endif; ?>

  <a href="admindashboard.php" class="back-btn"> Back </a>

</body>
</html>


