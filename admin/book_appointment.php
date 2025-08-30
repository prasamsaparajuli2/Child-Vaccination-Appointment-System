<?php
session_start();

// Check if parent is logged in
if (!isset($_SESSION['parent_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "child");

// Add CSRF protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get parent's children
$stmt = $conn->prepare("SELECT id, name, date_of_birth FROM children WHERE parent_id = ?");
$stmt->bind_param("i", $_SESSION['parent_id']);
$stmt->execute();
$children_result = $stmt->get_result();
$stmt->close();

// Get available vaccines
$vaccines_query = "SELECT * FROM vaccine_info ORDER BY name";
$vaccines_result = $conn->query($vaccines_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Invalid CSRF token');
    }

    $child_id = intval($_POST['child_id']);
    $vaccine_id = intval($_POST['vaccine_id']);
    $appointment_date = $conn->real_escape_string($_POST['appointment_date']);
    $appointment_time = $conn->real_escape_string($_POST['appointment_time']);
    $notes = $conn->real_escape_string($_POST['notes']);

    // Validate appointment date and time
    $errors = [];
    $current_date = date('Y-m-d');
    if ($appointment_date < $current_date) {
        $errors[] = "Please select a future date for the appointment";
    }

    // Check if the selected time slot is available
    $check_slot = $conn->prepare("
        SELECT id FROM appointments 
        WHERE appointment_date = ? 
        AND appointment_time = ? 
        AND status != 'cancelled'
    ");
    $check_slot->bind_param("ss", $appointment_date, $appointment_time);
    $check_slot->execute();
    $slot_result = $check_slot->get_result();
    if ($slot_result->num_rows > 0) {
        $errors[] = "This time slot is already booked. Please select another time.";
    }
    $check_slot->close();

    if (empty($errors)) {
        // Get child and vaccine details
        $child_query = $conn->prepare("SELECT name FROM children WHERE id = ?");
        $child_query->bind_param("i", $child_id);
        $child_query->execute();
        $child = $child_query->get_result()->fetch_assoc();
        $child_query->close();

        $vaccine_query = $conn->prepare("SELECT name FROM vaccine_info WHERE id = ?");
        $vaccine_query->bind_param("i", $vaccine_id);
        $vaccine_query->execute();
        $vaccine = $vaccine_query->get_result()->fetch_assoc();
        $vaccine_query->close();

        // Insert appointment
        $stmt = $conn->prepare("
            INSERT INTO appointments (
                parent_id, child_id, vaccine_id, baby_name, vaccine_name,
                appointment_date, appointment_time, notes, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param(
            "iiisssss",
            $_SESSION['parent_id'],
            $child_id,
            $vaccine_id,
            $child['name'],
            $vaccine['name'],
            $appointment_date,
            $appointment_time,
            $notes
        );

        if ($stmt->execute()) {
            $_SESSION['success_message'] = "Appointment booked successfully! Waiting for admin approval.";
            header("Location: parent_dashboard.php");
            exit();
        } else {
            $errors[] = "Failed to book appointment. Please try again.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Child Vaccination System</title>
    <link rel="stylesheet" href="css/book_appointment.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <i class="fas fa-calendar-plus"></i> Book Vaccination Appointment
        </div>
        <div class="nav-links">
            <a href="parent_dashboard.php"><i class="fas fa-home"></i>Dashboard</a>
        </div>
    </div>

    <div class="container">
        <div class="booking-card">
            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <?php foreach ($errors as $error): ?>
                        <p class="error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="booking-form">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="form-group">
                    <label for="child_id"><i class="fas fa-child"></i> Select Child</label>
                    <select name="child_id" id="child_id" class="form-control" required>
                        <option value="">Choose a child...</option>
                        <?php while ($child = $children_result->fetch_assoc()): ?>
                            <option value="<?= $child['id'] ?>">
                                <?= htmlspecialchars($child['name']) ?> 
                                (DOB: <?= date('d M Y', strtotime($child['date_of_birth'])) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="vaccine_id"><i class="fas fa-syringe"></i> Select Vaccine</label>
                    <select name="vaccine_id" id="vaccine_id" class="form-control" required>
                        <option value="">Choose a vaccine...</option>
                        <?php while ($vaccine = $vaccines_result->fetch_assoc()): ?>
                            <option value="<?= $vaccine['id'] ?>">
                                <?= htmlspecialchars($vaccine['name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="appointment_date"><i class="fas fa-calendar"></i> Appointment Date</label>
                        <input type="date" id="appointment_date" name="appointment_date" class="form-control"
                               min="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="appointment_time"><i class="fas fa-clock"></i> Preferred Time</label>
                        <select name="appointment_time" id="appointment_time" class="form-control" required>
                            <option value="">Select time...</option>
                            <?php
                            $start = strtotime('09:00');
                            $end = strtotime('16:00');
                            for ($time = $start; $time <= $end; $time += 1800) { // 30-minute intervals
                                echo '<option value="' . date('H:i:s', $time) . '">' . 
                                     date('h:i A', $time) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="notes"><i class="fas fa-notes-medical"></i> Additional Notes</label>
                    <textarea id="notes" name="notes" class="form-control" rows="3"
                              placeholder="Any special requirements or medical conditions..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-calendar-check"></i> Book Appointment
                </button>
            </form>
        </div>

        <div class="info-section">
            <h3><i class="fas fa-info-circle"></i> Important Information</h3>
            <ul>
                <li>Please arrive 10 minutes before your scheduled appointment time.</li>
                <li>Bring your child's vaccination record book.</li>
                <li>Appointments are subject to confirmation by our medical staff.</li>
                <li>You will receive a confirmation email once your appointment is approved.</li>
                <li>If you need to cancel or reschedule, please do so at least 24 hours in advance.</li>
            </ul>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.booking-form');
        const dateInput = document.getElementById('appointment_date');
        const timeSelect = document.getElementById('appointment_time');

        // Set minimum date as today
        const today = new Date().toISOString().split('T')[0];
        dateInput.min = today;

        // Disable weekends
        dateInput.addEventListener('input', function() {
            const selected = new Date(this.value);
            const day = selected.getDay();

            if (day === 0 || day === 6) { // 0 = Sunday, 6 = Saturday
                alert('Please select a weekday for your appointment.');
                this.value = '';
            }
        });

        // Form validation
        form.addEventListener('submit', function(e) {
            const selectedDate = new Date(dateInput.value);
            const today = new Date();

            if (selectedDate < today) {
                e.preventDefault();
                alert('Please select a future date for the appointment.');
                return;
            }

            if (!timeSelect.value) {
                e.preventDefault();
                alert('Please select an appointment time.');
                return;
            }
        });
    });
    </script>
</body>
</html> 