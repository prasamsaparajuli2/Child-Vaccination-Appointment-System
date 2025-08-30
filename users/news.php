<?php
session_start();
if (!isset($_SESSION['user_email'])) {
    header("Location: user_authentication.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");

$news = $conn->query("SELECT * FROM news ORDER BY published_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/dashboard_style.css">

    <title>Latest News</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            padding: 40px 20px;
            background-color: #f0f8ff;
            color: #1e2a3a;
            margin: 0;
            position: relative;
        }

        h2 {
            text-align: center;
            font-size: 30px;
            margin-bottom: 40px;
            color: #007c91;
        }

        .news-item {
            background-color: #ffffff;
            border: 1px solid #cceef5;
            padding: 20px;
            margin: 20px auto;
            border-radius: 10px;
            box-shadow: 0 6px 12px rgba(0, 188, 212, 0.08);
            max-width: 700px;
        }

        .news-item h3 {
            margin: 0 0 10px;
            color: #005b6e;
        }

        .news-item small {
            color: #666;
            display: block;
            margin-bottom: 12px;
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background-color: #00bcd4;
            color: #fff;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0, 188, 212, 0.2);
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        .back-btn:hover {
            background-color: #009cb5;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

   <?php include 'navbar.php'; ?>


    <h2>📢 Latest News & Updates</h2>

    <?php while ($row = $news->fetch_assoc()): ?>
        <div class="news-item">
            <h3><?= htmlspecialchars($row['title']) ?></h3>
            <small>Posted on <?= htmlspecialchars($row['published_at']) ?></small>
            <p><?= nl2br(htmlspecialchars($row['content'])) ?></p>
        </div>
    <?php endwhile; ?>

</body>
</html>

