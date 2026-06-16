<?php
/**
 * Get Student's Own Attendance Records
 * Returns all attendance records for the logged-in student with verification status
 */

require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

$student_code = $_SESSION["user_code"] ?? "";

if (empty($student_code)) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Student not authenticated"
    ]);
    exit();
}

$sql = "SELECT 
            id,
            attendance_id,
            student_id,
            student_name,
            course_code,
            attendance_date,
            attendance_time,
            attendance_method,
            status,
            verification_status,
            created_at,
            updated_at
        FROM attendance
        WHERE student_id = ?
        ORDER BY attendance_date DESC, attendance_time DESC
        LIMIT 50";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_code);
$stmt->execute();
$result = $stmt->get_result();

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
