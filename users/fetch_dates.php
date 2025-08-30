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

if (isset($_GET['vaccine'])) {
    $vaccineRaw = $_GET['vaccine'];
    $vaccineClean = normalizeVaccineName($vaccineRaw);

    $query = "
        SELECT DISTINCT v.name AS vaccine_name, vs.schedule_date 
        FROM vaccine_schedules vs
        JOIN vaccines v ON vs.vaccine_id = v.id
        ORDER BY vs.schedule_date ASC
    ";
    $result = $conn->query($query);
    $dates = [];

    while ($row = $result->fetch_assoc()) {
        if (normalizeVaccineName($row['vaccine_name']) === $vaccineClean) {
            $dates[] = $row['schedule_date'];
        }
    }

    $dates = array_unique($dates);
    sort($dates);

    echo json_encode(array_values($dates));
} else {
    echo json_encode([]);
}



