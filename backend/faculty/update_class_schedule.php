<?php
require_once "../auth/session.php";
require_faculty();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/faculty/class_schedule.html");
    exit();
}

$course_code = clean_input($_POST["course_code"] ?? "");
$new_date    = clean_input($_POST["new_date"] ?? "");
$new_time    = clean_input($_POST["new_time"] ?? "");
$reason      = clean_input($_POST["reason"] ?? "");

if (empty($course_code) || empty($new_date) || empty($new_time) || empty($reason)) {
    die("All fields are required.");
}

if (strlen($reason) < 10) {
    die("Reason must be at least 10 characters.");
}

$faculty_id = $_SESSION["user_code"] ?? "FAC-2001";
$faculty_name = $_SESSION["full_name"] ?? "Faculty User";

$request_id = "REQ-" . time();
$status = "pending";

$insert_sql = "INSERT INTO schedule_change_requests 
(request_id, faculty_id, faculty_name, course_code, requested_date, requested_time, reason, status, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "ssssssss",
    $request_id,
    $faculty_id,
    $faculty_name,
    $course_code,
    $new_date,
    $new_time,
    $reason,
    $status
);

if ($stmt->execute()) {

    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Faculty requested schedule change for course " . $course_code;

    $log_sql = "INSERT INTO system_logs 
    (user_name, role, activity, ip_address, status, created_at)
    VALUES (?, 'Faculty', ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $faculty_name, $activity, $ip_address);
    $log_stmt->execute();

    header("Location: ../../frontend/faculty/class_schedule.html?success=request_submitted");
    exit();

} else {
    die("Failed to submit schedule change request: " . $conn->error);
}
?>