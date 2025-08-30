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
$child_id = $_SESSION['active_child_id'] ?? null;

if (!$child_id) {
    echo "<script>alert('Please select a child first.'); window.location.href='switch_child.php';</script>";
    exit();
}

// Helper function to normalize vaccine names
function normalizeVaccineName($name) {
    $name = strtolower($name);
    $name = preg_replace('/[\s,\(\)]+/', '', $name); // remove spaces, commas, parentheses
    $name = str_replace(["\n", "\r"], '', $name);    // remove new lines
    return $name;
}

// Handle reschedule POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reschedule'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_vaccine = trim($_POST['vaccine']);
    $new_date = $_POST['available_date'];
    $new_time = $_POST['available_time'];

    // Validate the schedule exists for new vaccine/date/time
    // Fetch all schedules for the vaccine and date and check in PHP
    $stmt = $conn->prepare("
        SELECT v.name AS vaccine_name, vs.schedule_date, vs.schedule_time
        FROM vaccine_schedules vs
        JOIN vaccines v ON vs.vaccine_id = v.id
        WHERE vs.schedule_date = ?
        ORDER BY vs.schedule_time ASC
    ");
    $stmt->bind_param("s", $new_date);
    $stmt->execute();
    $result = $stmt->get_result();

    $validScheduleFound = false;
    $newVaccineNormalized = normalizeVaccineName($new_vaccine);

    while ($row = $result->fetch_assoc()) {
        if (
            normalizeVaccineName($row['vaccine_name']) === $newVaccineNormalized
            && $row['schedule_time'] === $new_time
        ) {
            $validScheduleFound = true;
            break;
        }
    }
    $stmt->close();

    if (!$validScheduleFound) {
        echo "<script>alert('Selected vaccine schedule is invalid.'); window.location.href='reschedule_appointment.php';</script>";
        exit();
    }

    // Check slot conflict
    $check = $conn->prepare("SELECT id FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status IN ('pending', 'approved')");
    $check->bind_param("ss", $new_date, $new_time);
    $check->execute();
    $conflict = $check->get_result()->num_rows > 0;
    $check->close();

    if ($conflict) {
        echo "<script>alert('Selected slot is already booked.'); window.location.href='reschedule_appointment.php';</script>";
        exit();
    }

    // Fetch old appointment details BEFORE cancelling
    $old = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
    $old->bind_param("i", $appointment_id);
    $old->execute();
    $old_result = $old->get_result()->fetch_assoc();
    $old->close();

    if (!$old_result) {
        echo "<script>alert('Old appointment not found.'); window.location.href='reschedule_appointment.php';</script>";
        exit();
    }

    // Cancel old appointment
    $cancelStmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
    $cancelStmt->bind_param("i", $appointment_id);
    $cancelStmt->execute();
    $cancelStmt->close();

    // Insert new appointment
    $insert = $conn->prepare("INSERT INTO appointments (email, baby_name, parent_name, vaccine_name, appointment_date, appointment_time, status, completed, child_id)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', 0, ?)");
    $insert->bind_param(
        "ssssssi",
        $old_result['email'],
        $old_result['baby_name'],
        $old_result['parent_name'],
        $new_vaccine,
        $new_date,
        $new_time,
        $child_id
    );
    $insert->execute();
    $insert->close();

    echo "<script>alert('Appointment successfully rescheduled!'); window.location.href='reschedule_appointment.php';</script>";
    exit();
}

// Fetch appointments to reschedule
$appointments = $conn->prepare("SELECT * FROM appointments WHERE email = ? AND child_id = ? AND status IN ('pending', 'rejected', 'approved')");
$appointments->bind_param("si", $user_email, $child_id);
$appointments->execute();
$result = $appointments->get_result();

// Fetch vaccine options
$vaccine_options = $conn->query("SELECT DISTINCT v.name AS vaccine_name FROM vaccine_schedules vs JOIN vaccines v ON vs.vaccine_id = v.id");
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="css/dashboard_style.css">
    <title>Reschedule Appointment</title>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(to bottom right, #e0f7fa, #f2fbff);
            margin: 0; padding: 40px 20px;
        }
        h2 { text-align: center; color: #007c91; margin-bottom: 30px; }
        table {
            width: 100%; border-collapse: collapse; background: #fff;
            box-shadow: 0 8px 16px rgba(0,0,0,0.05); border-radius: 8px;
            overflow: hidden;
        }
        th, td {
            padding: 12px 15px; border: 1px solid #eee; text-align: center;
        }
        th {
            background-color: #b2ebf2; color: #004d40;
        }
        select, button {
            padding: 6px; border-radius: 6px; width: 100%;
        }
        button {
            background-color: #00bcd4; color: white; border: none;
            cursor: pointer; font-weight: 600;
        }
        button:hover {
            background-color: #009cb5;
        }
    </style>
    <script>
        async function fetchAvailableDates(rowId) {
            const vaccine = document.querySelector(`tr[data-row='${rowId}'] select[name='vaccine']`).value;
            const dateSelect = document.getElementById('date-select-' + rowId);
            const timeSelect = document.getElementById('time-select-' + rowId);
            dateSelect.innerHTML = "<option value=''>-- Select Date --</option>";
            timeSelect.innerHTML = "<option value=''>-- Select Time --</option>";
            if (!vaccine) return;

            try {
                const res = await fetch(`fetch_dates.php?vaccine=${encodeURIComponent(vaccine)}`);
                if (!res.ok) throw new Error('Network error fetching dates');
                const dates = await res.json();

                dates.forEach(date => {
                    const opt = document.createElement('option');
                    opt.value = date;
                    opt.textContent = date;
                    dateSelect.appendChild(opt);
                });
            } catch (e) {
                console.error(e);
            }
        }

        async function fetchTimeSlots(date, rowId) {
            const vaccine = document.querySelector(`tr[data-row='${rowId}'] select[name='vaccine']`).value;
            const timeSelect = document.getElementById('time-select-' + rowId);
            timeSelect.innerHTML = "<option value=''>-- Select Time --</option>";
            if (!date || !vaccine) return;

            try {
                const res = await fetch(`fetch_timeslots.php?vaccine=${encodeURIComponent(vaccine)}&date=${date}`);
                if (!res.ok) throw new Error('Network error fetching times');
                const times = await res.json();

                times.forEach(time => {
                    const opt = document.createElement('option');
                    opt.value = time;
                    opt.textContent = time;
                    timeSelect.appendChild(opt);
                });
            } catch (e) {
                console.error(e);
            }
        }

        function handleDateChange(selectObj, rowId) {
            fetchTimeSlots(selectObj.value, rowId);
        }

        function handleVaccineChange(rowId) {
            fetchAvailableDates(rowId);
        }

        function confirmReschedule() {
            return confirm("Are you sure you want to reschedule this appointment?");
        }
    </script>
</head>
<body>

<?php include 'navbar.php'; ?>

<h2>Reschedule Appointments</h2>

<?php if ($result->num_rows > 0): ?>
    <table>
        <tr>
            <th>Current Vaccine</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>New Vaccine</th>
            <th>New Date</th>
            <th>New Time</th>
            <th>Action</th>
        </tr>

        <?php $rowIndex = 0; while ($row = $result->fetch_assoc()): ?>
            <tr data-row="<?= $rowIndex ?>">
                <form method="POST" onsubmit="return confirmReschedule();">
                    <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                    <td><?= ucfirst(htmlspecialchars($row['status'])) ?></td>
                    <td>
                        <select name="vaccine" required onchange="handleVaccineChange(<?= $rowIndex ?>)">
                            <option value="">-- Select Vaccine --</option>
                            <?php
                            $vaccine_options->data_seek(0);
                            while ($v = $vaccine_options->fetch_assoc()):
                                $displayName = trim(preg_replace('/\s+/', ' ', $v['vaccine_name']));
                            ?>
                                <option value="<?= htmlspecialchars($displayName) ?>">
                                    <?= htmlspecialchars($displayName) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </td>
                    <td>
                        <select name="available_date" id="date-select-<?= $rowIndex ?>" onchange="handleDateChange(this, <?= $rowIndex ?>)" required>
                            <option value="">-- Select Date --</option>
                        </select>
                    </td>
                    <td>
                        <select name="available_time" id="time-select-<?= $rowIndex ?>" required>
                            <option value="">-- Select Time --</option>
                        </select>
                    </td>
                    <td>
                        <input type="hidden" name="appointment_id" value="<?= $row['id'] ?>">
                        <button type="submit" name="reschedule">Reschedule</button>
                    </td>
                </form>
            </tr>
            <?php $rowIndex++; endwhile; ?>
    </table>
<?php else: ?>
    <p style="text-align: center;">No appointments available to reschedule.</p>
<?php endif; ?>

</body>
</html>



