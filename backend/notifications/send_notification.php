<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/admin/admin_dashboard.html");
    exit();
}

$title = clean_input($_POST["title"] ?? "");
$message = clean_input($_POST["message"] ?? "");
$receiver_role = clean_input($_POST["receiver_role"] ?? "");
$notification_type = clean_input($_POST["notification_type"] ?? "general");

if (empty($title) || empty($message) || empty($receiver_role)) {
    die("Title, message and receiver role are required.");
}

$allowed_roles = ["student", "faculty", "admin", "all"];
$allowed_types = ["general", "schedule", "payment", "attendance", "resource", "urgent"];

if (!in_array($receiver_role, $allowed_roles)) {
    die("Invalid receiver role.");
}

if (!in_array($notification_type, $allowed_types)) {
    die("Invalid notification type.");
}

$sender_name = $_SESSION["full_name"] ?? "System Admin";
$sender_role = $_SESSION["role"] ?? "admin";

$notification_id = "NOT-" . time();

$insert_sql = "INSERT INTO notifications 
(notification_id, title, message, sender_name, sender_role, receiver_role, notification_type, status, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, 'unread', NOW())";

$stmt = $conn->prepare($insert_sql);

$stmt->bind_param(
    "sssssss",
    $notification_id,
    $title,
    $message,
    $sender_name,
    $sender_role,
    $receiver_role,
    $notification_type
);

if ($stmt->execute()) {

    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Sent notification: " . $title;

    $log_sql = "INSERT INTO system_logs 
    (user_name, role, activity, ip_address, status, created_at)
    VALUES (?, ?, ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("ssss", $sender_name, $sender_role, $activity, $ip_address);
    $log_stmt->execute();

    header("Location: ../../frontend/admin/admin_dashboard.html?success=notification_sent");
    exit();

} else {
    die("Failed to send notification: " . $conn->error);
}
?>