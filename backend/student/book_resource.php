<?php
require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/student/book_resource.html");
    exit();
}

$resource_type = clean_input($_POST["resource_type"] ?? "");
$resource_name = clean_input($_POST["resource_name"] ?? "");
$booking_date  = clean_input($_POST["booking_date"] ?? "");
$start_time    = clean_input($_POST["start_time"] ?? "");
$end_time      = clean_input($_POST["end_time"] ?? "");
$purpose       = clean_input($_POST["purpose"] ?? "");

if (
    empty($resource_type) ||
    empty($resource_name) ||
    empty($booking_date) ||
    empty($start_time) ||
    empty($end_time) ||
    empty($purpose)
) {
    die("All fields are required.");
}

if ($start_time >= $end_time) {
    die("End time must be greater than start time.");
}

if (strlen($purpose) < 10) {
    die("Purpose must be at least 10 characters.");
}

$student_id = $_SESSION["user_code"] ?? clean_input($_POST["student_id"] ?? "STU-1001");
$student_name = $_SESSION["full_name"] ?? "Student User";

$allowed_types = ["Classroom", "Computer Lab", "Seminar Hall", "Projector", "Equipment"];

if (!in_array($resource_type, $allowed_types)) {
    die("Invalid resource type.");
}

/*
|--------------------------------------------------------------------------
| Resource Conflict Check
|--------------------------------------------------------------------------
*/

$conflict_sql = "SELECT id FROM resource_bookings
WHERE resource_name = ?
AND booking_date = ?
AND status IN ('pending', 'approved')
AND (
    (? BETWEEN start_time AND end_time)
    OR (? BETWEEN start_time AND end_time)
    OR (start_time BETWEEN ? AND ?)
)";

$conflict_stmt = $conn->prepare($conflict_sql);
$conflict_stmt->bind_param(
    "ssssss",
    $resource_name,
    $booking_date,
    $start_time,
    $end_time,
    $start_time,
    $end_time
);
$conflict_stmt->execute();
$conflict_result = $conflict_stmt->get_result();

if ($conflict_result->num_rows > 0) {
    die("This resource is already booked at the selected time.");
}

$booking_id = "BOOK-" . time();
$status = "pending";

$insert_sql = "INSERT INTO resource_bookings
(booking_id, student_id, student_name, resource_type, resource_name, booking_date, start_time, end_time, purpose, status, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "ssssssssss",
    $booking_id,
    $student_id,
    $student_name,
    $resource_type,
    $resource_name,
    $booking_date,
    $start_time,
    $end_time,
    $purpose,
    $status
);

if ($stmt->execute()) {

    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Student submitted resource booking request " . $booking_id;

    $log_sql = "INSERT INTO system_logs 
    (user_name, role, activity, ip_address, status, created_at)
    VALUES (?, 'Student', ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $student_name, $activity, $ip_address);
    $log_stmt->execute();

    header("Location: ../../frontend/student/book_resource.html?success=booking_submitted");
    exit();

} else {
    die("Failed to submit booking request: " . $conn->error);
}
?>