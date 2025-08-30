<?php
$conn = new mysqli("localhost", "root", "", "child");

if (isset($_GET['vaccine_id'])) {
    $vaccine_id = intval($_GET['vaccine_id']);
    $stmt = $conn->prepare("SELECT id, schedule_date, schedule_time FROM vaccine_schedules WHERE vaccine_id = ?");
    $stmt->bind_param("i", $vaccine_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $schedules = [];
    while ($row = $result->fetch_assoc()) {
        $schedules[] = [
            'id' => $row['id'],
            'date' => $row['schedule_date'],
            'time' => $row['schedule_time']
        ];
    }

    echo json_encode($schedules);
}
?>
