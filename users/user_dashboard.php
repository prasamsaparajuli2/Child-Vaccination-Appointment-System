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

$userStmt = $conn->prepare("SELECT id, parent_name FROM users WHERE email = ?");
$userStmt->bind_param("s", $user_email);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$user_id = $user['id'];
$parent_name = $user['parent_name'];

$active_child_name = "Your Child";
$child_id = null;

if (isset($_SESSION['active_child_id'])) {
    $child_id = $_SESSION['active_child_id'];
    $childStmt = $conn->prepare("SELECT baby_name FROM children WHERE id = ? AND user_id = ?");
    $childStmt->bind_param("ii", $child_id, $user_id);
    $childStmt->execute();
    $child = $childStmt->get_result()->fetch_assoc();
    if ($child) {
        $active_child_name = $child['baby_name'];
    } else {
        unset($_SESSION['active_child_id']);
        echo "<script>alert('Invalid child selected.'); window.location.href='switch_child.php';</script>";
        exit();
    }
} else {
    $childCheck = $conn->prepare("SELECT id, baby_name FROM children WHERE user_id = ?");
    $childCheck->bind_param("i", $user_id);
    $childCheck->execute();
    $children = $childCheck->get_result();

    if ($children->num_rows === 1) {
        $onlyChild = $children->fetch_assoc();
        $_SESSION['active_child_id'] = $onlyChild['id'];
        $child_id = $onlyChild['id'];
        $active_child_name = $onlyChild['baby_name'];
    } elseif ($children->num_rows > 1) {
        echo "<script>alert('Please select a child to continue.'); window.location.href='switch_child.php';</script>";
        exit();
    } else {
        echo "<script>alert('No children found. Please add a child.'); window.location.href='add-child.php';</script>";
        exit();
    }
}

// ✅ Fetch upcoming vaccines due within 3 days
$dueSoonVaccines = [];
$childInfo = $conn->query("SELECT * FROM children WHERE id = $child_id")->fetch_assoc();
$dob = new DateTime($childInfo['child_dob']);

$today = new DateTime();
$threeDaysLater = (clone $today)->modify('+3 days');

$vaccine_schedule = [
    ["DPT, Hep B and Hib", "6 weeks"],
    ["Polio I", "6 weeks"],
    ["Rotarix I", "6 weeks"],
    ["PCV 10 (I)", "6 weeks"],
    ["DPT, Hep B and Hib (II)", "10 weeks"],
    ["Polio II", "10 weeks"],
    ["Rotarix II", "10 weeks"],
    ["PCV 10 (II)", "10 weeks"],
    ["DPT, Hep B and Hib (III)", "14 weeks"],
    ["Polio III", "14 weeks"],
    ["FIPV I", "14 weeks"],
    ["Measles-Rubella First", "9 months"],
    ["PCV 10 (III)", "9 months"],
    ["FIPV II", "9 months"],
    ["Japanese Encephalitis", "1 year"],
    ["Measles-Rubella Second", "15 months"],
    ["DPT Booster", "16 months"]
];

foreach ($vaccine_schedule as [$name, $age]) {
    $due_date = clone $dob;

    if (strpos($age, 'weeks') !== false) {
        $weeks = (int) filter_var($age, FILTER_SANITIZE_NUMBER_INT);
        $due_date->modify("+$weeks weeks");
    } elseif (strpos($age, 'months') !== false) {
        $months = (int) filter_var($age, FILTER_SANITIZE_NUMBER_INT);
        $due_date->modify("+$months months");
    } elseif (strpos($age, 'year') !== false) {
        $years = (int) filter_var($age, FILTER_SANITIZE_NUMBER_INT);
        $due_date->modify("+$years years");
    } else {
        continue;
    }

    if ($due_date >= $today && $due_date <= $threeDaysLater) {
        $dueSoonVaccines[] = [
            'name' => $name,
            'date' => $due_date->format('Y-m-d')
        ];
    }
}

// ✅ Fetch available vaccines
$vaccines = $conn->query("SELECT name, details FROM vaccine_info ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>VaccineCare Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/dashboard_style.css"/>
</head>
<body>

<?php include 'navbar.php'; ?> <!-- ✅ Navbar is now included -->

<section class="hero-section fade-in delay-2">
  <h1>Welcome, <?= htmlspecialchars($parent_name) ?> & <?= htmlspecialchars($active_child_name) ?></h1>
  <p>Your child’s health, simplified. Book, track, and stay informed on all vaccinations.</p>
  <a href="completed_vaccines.php" class="cta-button">View Completed Vaccines</a>
  <a href="edit-profile.php" class="cta-button">Edit My Profile</a>
</section>

<section class="features-section fade-in delay-1">
  <h2>Our Vaccine Services</h2>
  <div class="features-grid">
    <div class="feature-box fade-in delay-1">
      <h4>Smart Reminders</h4>
      <p>Get reminders before every vaccine date.</p>
    </div>
    <div class="feature-box fade-in delay-2">
      <h4>Easy Booking</h4>
      <p>Book your child’s vaccine with just a few clicks. No waiting!</p>
    </div>
    <div class="feature-box fade-in delay-3">
      <h4>Instant Rescheduling</h4>
      <p>Change your appointment easily from your dashboard anytime.</p>
    </div>
    <div class="feature-box fade-in delay-3">
      <h4>Digital Records</h4>
      <p>Access all completed vaccines and due dates at a glance.</p>
    </div>
  </div>
</section>

<section class="features-section fade-in delay-2">
  <h2>Available Vaccines</h2>
  <div class="features-grid">
    <?php if ($vaccines->num_rows > 0): ?>
      <?php while ($vaccine = $vaccines->fetch_assoc()): ?>
        <div class="feature-box fade-in delay-2">
          <h4><?= htmlspecialchars($vaccine['name']) ?></h4>
          <p><?= nl2br(htmlspecialchars($vaccine['details'])) ?></p>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No vaccine information available at the moment.</p>
    <?php endif; ?>
  </div>
</section>

<footer class="site-footer fade-in delay-3">
  <p>© <?= date("Y") ?> VaccineCare. All rights reserved.</p>
</footer>

<?php if (!empty($dueSoonVaccines)): ?>
<script>
  window.addEventListener('DOMContentLoaded', () => {
    const toast = document.createElement('div');
    toast.style.position = 'fixed';
    toast.style.bottom = '20px';
    toast.style.right = '20px';
    toast.style.background = '#007c91';
    toast.style.color = '#fff';
    toast.style.padding = '15px 20px';
    toast.style.borderRadius = '8px';
    toast.style.boxShadow = '0 4px 10px rgba(0,0,0,0.2)';
    toast.style.zIndex = '9999';
    toast.style.fontFamily = 'Inter, sans-serif';
    toast.style.maxWidth = '320px';

    let vaccines = <?= json_encode($dueSoonVaccines) ?>;
    let message = "<strong>Upcoming Vaccines:</strong><br>";
    vaccines.forEach(v => {
      message += `• ${v.name} (Due: ${v.date})<br>`;
    });

    toast.innerHTML = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 10000);
  });
</script>
<?php endif; ?>

</body>
</html>













