<?php
/**
 * ========================================================
 * PROFESSIONAL ATTENDANCE API - Student Module
 * Smart Campus Management System
 * ========================================================
 * 
 * Purpose: Handle all student attendance submission
 * Features: QR scanning, manual code entry, validation
 * Response Format: JSON with proper error codes
 */

require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

function sendResponse($success, $message, $code = 200, $data = null) {
    http_response_code($code);
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data,
        "timestamp" => date("Y-m-d H:i:s")
    ]);
    exit();
}

// Validate request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(false, "Invalid request method", 405);
}

// Get student info from session
$student_id = $_SESSION["user_code"] ?? "";
$student_name = $_SESSION["full_name"] ?? "";
$student_email = $_SESSION["email"] ?? "";
$department = $_SESSION["department"] ?? "";

if (empty($student_id)) {
    sendResponse(false, "Student not authenticated", 401);
}

// Get submission method and data
$submission_type = clean_input($_POST["type"] ?? "");  // "qr" or "manual"
$course_code = clean_input($_POST["course_code"] ?? "");
$qr_data = clean_input($_POST["qr_data"] ?? "");
$class_code = clean_input($_POST["class_code"] ?? "");
$attendance_date = clean_input($_POST["attendance_date"] ?? "");

// Validate inputs
if (empty($course_code)) {
    sendResponse(false, "Course code is required", 400);
}

if (!in_array($submission_type, ["qr", "manual"])) {
    sendResponse(false, "Invalid submission type", 400);
}

if (empty($attendance_date)) {
    $attendance_date = date("Y-m-d");
}

// Validate date is not in future
if (strtotime($attendance_date) > time()) {
    sendResponse(false, "Cannot mark attendance for future dates", 400);
}

// Check if already marked for today
$check_sql = "SELECT id, status, verification_status, attendance_method, attendance_time 
              FROM attendance 
              WHERE student_id = ? 
              AND course_code = ? 
              AND attendance_date = ?";

$check_stmt = $conn->prepare($check_sql);
if (!$check_stmt) {
    sendResponse(false, "Database error: " . $conn->error, 500);
}

$check_stmt->bind_param("sss", $student_id, $course_code, $attendance_date);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    $existing = $check_result->fetch_assoc();
    sendResponse(false, 
        "Already marked for this course today at " . $existing['attendance_time'] . ". Status: " . ucfirst($existing['status']),
        409,
        ["existing_record" => $existing]
    );
}

// Get course schedule to determine time window
$course_sql = "SELECT id, course_name FROM schedules WHERE course_code = ? LIMIT 1";
$course_stmt = $conn->prepare($course_sql);
if (!$course_stmt) {
    sendResponse(false, "Database error", 500);
}

$course_stmt->bind_param("s", $course_code);
$course_stmt->execute();
$course_result = $course_stmt->get_result();

if ($course_result->num_rows === 0) {
    sendResponse(false, "Course not found", 404);
}

$course = $course_result->fetch_assoc();
$course_name = $course["course_name"];

// Determine attendance method and validate
$attendance_method = "Manual Code";
$status = "present";
$now = new DateTime();
$current_time = $now->format("H:i:s");

if ($submission_type === "qr") {
    if (empty($qr_data)) {
        sendResponse(false, "QR data is required for QR submission", 400);
    }
    $attendance_method = "QR Code";
    
    // Parse QR data (format: COURSE_CODE|TIME_LIMIT)
    $qr_parts = explode("|", $qr_data);
    if (count($qr_parts) >= 1 && $qr_parts[0] !== $course_code) {
        sendResponse(false, "QR code does not match the selected course", 400);
    }
} else {
    // Manual code submission
    if (empty($class_code) || strlen($class_code) < 4) {
        sendResponse(false, "Invalid class attendance code (minimum 4 characters)", 400);
    }
}

// Check if late (class code or QR time limit validation could be added)
$hour = intval(substr($current_time, 0, 2));
$minute = intval(substr($current_time, 3, 2));

// Example: Mark as late if submitted after 15 minutes from typical class start
if ($hour > 10 && $minute > 15) {  // Assuming classes at 10:00
    $status = "late";
}

// Generate attendance ID
$attendance_id = "ATT-" . date("YmdHis") . "-" . substr($student_id, -4);

// Get section from course schedule
$section = "A";  // Default, can be enhanced

// Insert attendance record
$insert_sql = "INSERT INTO attendance 
(attendance_id, student_id, student_name, course_code, section, attendance_date, attendance_time, attendance_method, status, verification_status, class_code, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())";

$insert_stmt = $conn->prepare($insert_sql);
if (!$insert_stmt) {
    sendResponse(false, "Database error: " . $conn->error, 500);
}

$insert_stmt->bind_param(
    "ssssssssss",
    $attendance_id,
    $student_id,
    $student_name,
    $course_code,
    $section,
    $attendance_date,
    $current_time,
    $attendance_method,
    $status,
    $class_code
);

if (!$insert_stmt->execute()) {
    sendResponse(false, "Failed to mark attendance: " . $conn->error, 500);
}

// Log the activity
$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$method_log = $submission_type === "qr" ? "QR Code" : "Manual Code";
$activity = "Marked attendance for {$course_code} ({$method_log}) - Status: {$status}";

$log_sql = "INSERT INTO system_logs 
(user_name, role, activity, ip_address, status, created_at)
VALUES (?, 'Student', ?, ?, 'Success', NOW())";

$log_stmt = $conn->prepare($log_sql);
if ($log_stmt) {
    $log_stmt->bind_param("sss", $student_name, $activity, $ip_address);
    $log_stmt->execute();
}

// Return success response
sendResponse(true, 
    "Attendance marked successfully for {$course_name}",
    201,
    [
        "attendance_id" => $attendance_id,
        "course_code" => $course_code,
        "course_name" => $course_name,
        "submission_time" => $current_time,
        "submission_date" => $attendance_date,
        "submission_method" => $attendance_method,
        "status" => ucfirst($status),
        "verification_status" => "Pending Faculty Review",
        "message" => $status === "late" ? "Marked as LATE - submitted after class time" : "On time"
    ]
);
?>
