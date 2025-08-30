<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "child");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed"]);
    exit();
}

function normalizeVaccineName($name) {
    $name = strtolower($name);
    $name = preg_replace('/[\s,\(\)]+/', '', $name);
    $name = str_replace(["\n", "\r"], '', $name);
    return $name;
}

if (isset($_GET['vaccine']) && isset($_GET['date'])) {
    $vaccineRaw = $_GET['vaccine'];
    $date = $_GET['date'];
    $vaccineClean = normalizeVaccineName($vaccineRaw);

    $query = "
        SELECT v.name AS vaccine_name, vs.schedule_time, vs.schedule_date
        FROM vaccine_schedules vs
        JOIN vaccines v ON vs.vaccine_id = v.id
        WHERE vs.schedule_date = ?
        ORDER BY vs.schedule_time ASC
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();

    $times = [];
    while ($row = $result->fetch_assoc()) {
        if (normalizeVaccineName($row['vaccine_name']) === $vaccineClean) {
            $times[] = $row['schedule_time'];
        }
    }

    echo json_encode(array_values($times));
} else {
    echo json_encode([]);
}




