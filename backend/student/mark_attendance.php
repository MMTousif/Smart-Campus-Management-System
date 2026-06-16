<?php
require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/student/attendance.html");
    exit();
}

$student_id      = clean_input($_POST["student_id"] ?? "");
$course_code     = clean_input($_POST["course_code"] ?? "");
$class_code      = clean_input($_POST["class_code"] ?? "");
$attendance_date = clean_input($_POST["attendance_date"] ?? "");

if (empty($student_id) || empty($course_code) || empty($class_code) || empty($attendance_date)) {
    die("All fields are required.");
}

if (strlen($class_code) < 4) {
    die("Invalid class attendance code.");
}

$student_sql = "SELECT full_name FROM users WHERE user_code = ? AND role = 'student' LIMIT 1";
$student_stmt = $conn->prepare($student_sql);
$student_stmt->bind_param("s", $student_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();

if ($student_result->num_rows === 0) {
    die("Student not found.");
}

$student = $student_result->fetch_assoc();
$student_name = $student["full_name"];

$check_sql = "SELECT id FROM attendance 
              WHERE student_id = ? 
              AND course_code = ? 
              AND attendance_date = ?";

$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("sss", $student_id, $course_code, $attendance_date);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    die("Attendance already submitted for this course today.");
}

$attendance_id = "ATT-" . time();
$attendance_time = date("H:i:s");
$attendance_method = "Manual Code";
$status = "present";
$verification_status = "pending";
$section = "A";

$insert_sql = "INSERT INTO attendance
(attendance_id, student_id, student_name, course_code, section, attendance_date, attendance_time, attendance_method, status, verification_status, class_code, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "sssssssssss",
    $attendance_id,
    $student_id,
    $student_name,
    $course_code,
    $section,
    $attendance_date,
    $attendance_time,
    $attendance_method,
    $status,
    $verification_status,
    $class_code
);

if ($stmt->execute()) {

    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Student marked attendance for course " . $course_code;

    $log_sql = "INSERT INTO system_logs 
    (user_name, role, activity, ip_address, status, created_at)
    VALUES (?, 'Student', ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $student_name, $activity, $ip_address);
    $log_stmt->execute();

    header("Location: ../../frontend/student/attendance.html?success=attendance_marked");
    exit();

} else {
    die("Failed to mark attendance: " . $conn->error);
}
?>