<?php
/**
 * ========================================================
 * PROFESSIONAL FACULTY ATTENDANCE API
 * Smart Campus Management System
 * ========================================================
 * 
 * Purpose: Faculty verification, statistics, and bulk operations
 * Features: Get pending records, approve/reject, attendance stats
 */

require_once "../auth/session.php";
require_faculty();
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

$action = clean_input($_GET["action"] ?? "");

// GET - Retrieve pending attendance records with statistics
if ($_SERVER["REQUEST_METHOD"] === "GET" && $action === "pending") {
    
    $course_filter = clean_input($_GET["course"] ?? "");
    $date_filter = clean_input($_GET["date"] ?? "");
    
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
                verification_status,
                created_at
            FROM attendance
            WHERE verification_status = 'pending'";
    
    $params = [];
    $types = "";
    
    if (!empty($course_filter)) {
        $sql .= " AND course_code = ?";
        $params[] = $course_filter;
        $types .= "s";
    }
    
    if (!empty($date_filter)) {
        $sql .= " AND attendance_date = ?";
        $params[] = $date_filter;
        $types .= "s";
    }
    
    $sql .= " ORDER BY attendance_date DESC, attendance_time DESC LIMIT 200";
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $records = [];
    $late_count = 0;
    $present_count = 0;
    
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
        if ($row["status"] === "late") $late_count++;
        if ($row["status"] === "present") $present_count++;
    }
    
    $stats = [
        "total_pending" => count($records),
        "present_count" => $present_count,
        "late_count" => $late_count
    ];
    
    sendResponse(true, count($records) . " pending records found", 200, [
        "stats" => $stats,
        "records" => $records
    ]);
}

// GET - Get attendance statistics
if ($_SERVER["REQUEST_METHOD"] === "GET" && $action === "stats") {
    
    $course_code = clean_input($_GET["course"] ?? "");
    $date_filter = clean_input($_GET["date"] ?? date("Y-m-d"));
    
    if (empty($course_code)) {
        sendResponse(false, "Course code required", 400);
    }
    
    $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified,
                SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected
            FROM attendance
            WHERE course_code = ? AND attendance_date = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $course_code, $date_filter);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    
    $attendance_rate = 0;
    if ($stats["total"] > 0) {
        $attendance_rate = round(($stats["present"] + $stats["late"]) / $stats["total"] * 100, 2);
    }
    
    $stats["attendance_rate"] = $attendance_rate;
    
    sendResponse(true, "Statistics retrieved", 200, $stats);
}

// POST - Approve/Reject attendance
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    $attendance_id = clean_input($_POST["attendance_id"] ?? "");
    $action_type = clean_input($_POST["action_type"] ?? "");  // "approve" or "reject"
    $remarks = clean_input($_POST["remarks"] ?? "");
    
    if (empty($attendance_id) || empty($action_type)) {
        sendResponse(false, "attendance_id and action_type required", 400);
    }
    
    if (!in_array($action_type, ["approve", "reject"])) {
        sendResponse(false, "Invalid action type", 400);
    }
    
    // Get attendance record
    $get_sql = "SELECT * FROM attendance WHERE attendance_id = ? LIMIT 1";
    $get_stmt = $conn->prepare($get_sql);
    $get_stmt->bind_param("s", $attendance_id);
    $get_stmt->execute();
    $record = $get_stmt->get_result()->fetch_assoc();
    
    if (!$record) {
        sendResponse(false, "Attendance record not found", 404);
    }
    
    // Update verification status
    $new_status = ($action_type === "approve") ? "verified" : "rejected";
    
    $update_sql = "UPDATE attendance 
                   SET verification_status = ?, updated_at = NOW()
                   WHERE attendance_id = ?";
    
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ss", $new_status, $attendance_id);
    
    if (!$update_stmt->execute()) {
        sendResponse(false, "Update failed: " . $conn->error, 500);
    }
    
    // Log activity
    $faculty_name = $_SESSION["full_name"] ?? "Faculty";
    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $action_text = ucfirst($action_type);
    $activity = "{$action_text}d attendance for {$record['student_name']} ({$record['student_id']}) in {$record['course_code']}";
    if (!empty($remarks)) {
        $activity .= " - Remarks: {$remarks}";
    }
    
    $log_sql = "INSERT INTO system_logs (user_name, role, activity, ip_address, status, created_at)
                VALUES (?, 'Faculty', ?, ?, 'Success', NOW())";
    
    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $faculty_name, $activity, $ip_address);
    $log_stmt->execute();
    
    sendResponse(true, 
        "Attendance {$action_type}d successfully",
        200,
        [
            "attendance_id" => $attendance_id,
            "student_name" => $record["student_name"],
            "course_code" => $record["course_code"],
            "previous_status" => $record["verification_status"],
            "new_status" => $new_status,
            "updated_at" => date("Y-m-d H:i:s")
        ]
    );
}

sendResponse(false, "Invalid request", 400);
?>
