<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminlogin.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");

// Add a new news item
if (isset($_POST['add'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $conn->query("INSERT INTO news (title, content) VALUES ('$title', '$content')");
}

// Delete news
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM news WHERE id = $id");
}

// Fetch news
$result = $conn->query("SELECT * FROM news ORDER BY published_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage News</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f9ff;
            margin: 0;
            padding: 20px;
        }

        h2, h3 {
            text-align: center;
            color: #004085;
        }

        form {
            background: #fff;
            max-width: 600px;
            margin: 20px auto;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 123, 255, 0.1);
        }

        form input[type="text"],
        form textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
        }

        form button {
            background: #007bff;
            color: white;
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s ease;
        }

        form button:hover {
            background: #0056b3;
        }

        table {
            width: 90%;
            margin: 30px auto;
            border-collapse: collapse;
            background: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }

        table th, table td {
            padding: 12px 15px;
            border: 1px solid #ddd;
            text-align: left;
        }

        table th {
            background-color: #007bff;
            color: white;
        }

        table tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        a {
            color: #007bff;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        p {
            text-align: center;
            margin-top: 40px;
        }

        p a {
            background: #6c757d;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
        }

        p a:hover {
            background: #495057;
        }
    </style>
</head>
<body>
    <h2>📰 News Management</h2>

    <form method="POST">
        <input type="text" name="title" placeholder="News Title" required><br>
        <textarea name="content" placeholder="News Content" rows="5" required></textarea><br>
        <button type="submit" name="add">Add News</button>
    </form>

    <h3>📃 Existing News</h3>
    <table>
        <tr>
            <th>Title</th>
            <th>Content</th>
            <th>Published At</th>
            <th>Action</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= nl2br(htmlspecialchars($row['content'])) ?></td>
            <td><?= $row['published_at'] ?></td>
            <td>
                <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this news item?')">🗑️ Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>

    <p><a href="admindashboard.php">Back</a></p>
</body>
</html>
