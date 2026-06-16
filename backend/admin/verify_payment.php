<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/admin/payment_verification.html");
    exit();
}

$payment_id = clean_input($_POST["payment_id"] ?? "");
$status = clean_input($_POST["status"] ?? "");

if (empty($payment_id) || empty($status)) {
    die("Payment ID and status are required.");
}

$allowed_status = ["verified", "rejected", "pending"];

if (!in_array($status, $allowed_status)) {
    die("Invalid status selected.");
}

// Fetch payment record
$sql = "SELECT * FROM payments WHERE payment_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $payment_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Payment record not found.");
}

$payment = $result->fetch_assoc();

// Update payment status
$update_sql = "UPDATE payments SET status = ?, verified_at = NOW() WHERE payment_id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("ss", $status, $payment_id);

if ($update_stmt->execute()) {
    // Log the activity
    $admin_name = $_SESSION["full_name"] ?? "Admin";
    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Payment " . $payment_id . " verified with status: " . $status;

    $log_sql = "INSERT INTO system_logs 
    (user_name, role, activity, ip_address, status, created_at)
    VALUES (?, 'Admin', ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $admin_name, $activity, $ip_address);
    $log_stmt->execute();

    header("Location: ../../frontend/admin/payment_verification.html?success=payment_verified&payment_id=" . $payment_id);
    exit();
} else {
    die("Failed to update payment status: " . $conn->error);
}
?>