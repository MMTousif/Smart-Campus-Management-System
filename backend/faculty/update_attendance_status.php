<?php
/**
 * Update Attendance Verification Status
 * Faculty approves or rejects pending attendance records
 */

require_once "../auth/session.php";
require_faculty();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
    exit();
}

$attendance_id = clean_input($_POST["attendance_id"] ?? "");
$action = clean_input($_POST["action"] ?? "");  // "approve" or "reject"

if (empty($attendance_id) || empty($action)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "attendance_id and action are required"]);
    exit();
}

if (!in_array($action, ["approve", "reject"])) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "action must be 'approve' or 'reject'"]);
    exit();
}

$new_status = ($action === "approve") ? "verified" : "rejected";

// Get attendance record details for logging
$select_sql = "SELECT student_id, student_name, course_code, attendance_date 
               FROM attendance 
               WHERE attendance_id = ? 
               LIMIT 1";

$select_stmt = $conn->prepare($select_sql);
$select_stmt->bind_param("s", $attendance_id);
$select_stmt->execute();
$record = $select_stmt->get_result()->fetch_assoc();

if (!$record) {
    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Attendance record not found"]);
    exit();
}

// Update attendance verification status
$update_sql = "UPDATE attendance 
               SET verification_status = ?, updated_at = NOW()
               WHERE attendance_id = ?";

$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("ss", $new_status, $attendance_id);

if (!$update_stmt->execute()) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Failed to update attendance: " . $conn->error]);
    exit();
}

// Log the activity
$faculty_name = $_SESSION["full_name"] ?? "Faculty User";
$action_text = ($action === "approve") ? "approved" : "rejected";
$activity = "Faculty {$action_text} attendance for student {$record['student_id']} in {$record['course_code']}";
$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";

$log_sql = "INSERT INTO system_logs 
           (user_name, role, activity, ip_address, status, created_at)
           VALUES (?, 'Faculty', ?, ?, 'Success', NOW())";

$log_stmt = $conn->prepare($log_sql);
$log_stmt->bind_param("sss", $faculty_name, $activity, $ip_address);
$log_stmt->execute();

echo json_encode([
    "success" => true,
    "message" => "Attendance {$action_text} successfully",
    "attendance_id" => $attendance_id,
    "new_status" => $new_status,
    "student_name" => $record['student_name'],
    "course_code" => $record['course_code']
]);
?>
