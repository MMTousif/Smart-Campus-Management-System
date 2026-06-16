<?php
/**
 * Get Pending Attendance Records for Faculty Verification
 * Returns JSON with pending attendance that needs faculty approval
 */

require_once "../auth/session.php";
require_faculty();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

// Build query to get pending attendance records
$sql = "SELECT 
            id,
            attendance_id,
            student_id,
            student_name,
            course_code,
            section,
            attendance_date,
            attendance_time,
            attendance_method,
            status,
            verification_status
        FROM attendance
        WHERE verification_status = 'pending'
        ORDER BY attendance_date DESC, attendance_time DESC
        LIMIT 100";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database query failed: " . $conn->error
    ]);
    exit();
}

$records = [];
while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}

echo json_encode([
    "success" => true,
    "count" => count($records),
    "records" => $records
]);
?>
