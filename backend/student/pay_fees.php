<?php
require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/student/payment.html");
    exit();
}

$amount = isset($_POST["amount"]) ? (float)$_POST["amount"] : 0;
$payment_method = clean_input($_POST["payment_method"] ?? "");
$transaction_id = clean_input($_POST["transaction_id"] ?? "");
$course_code = clean_input($_POST["course_code"] ?? "");

if (empty($payment_method) || $amount <= 0 || empty($transaction_id)) {
    die("All required fields must be filled.");
}

$allowed_methods = ["bkash", "nagad", "rocket", "card", "bank_transfer", "offline"];

if (!in_array($payment_method, $allowed_methods)) {
    die("Invalid payment method selected.");
}

if (strlen($transaction_id) < 3) {
    die("Transaction ID must be at least 3 characters.");
}

$student_id = $_SESSION["user_code"] ?? "";
$student_name = $_SESSION["full_name"] ?? "Student User";

if (empty($student_id)) {
    die("User session not valid.");
}

// Verify student exists
$student_sql = "SELECT full_name FROM users WHERE user_code = ? AND role = 'student' LIMIT 1";
$student_stmt = $conn->prepare($student_sql);
$student_stmt->bind_param("s", $student_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();

if ($student_result->num_rows === 0) {
    die("Student not found in system.");
}

$student = $student_result->fetch_assoc();
$student_name = $student["full_name"];

// Check for duplicate submission
$duplicate_sql = "SELECT id FROM payments 
    WHERE student_id = ? 
    AND amount = ? 
    AND payment_method = ? 
    AND transaction_id = ? 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";

$dup_stmt = $conn->prepare($duplicate_sql);
$dup_stmt->bind_param("sdss", $student_id, $amount, $payment_method, $transaction_id);
$dup_stmt->execute();
$dup_result = $dup_stmt->get_result();

if ($dup_result->num_rows > 0) {
    die("Duplicate payment detected. Please try again later.");
}

// Generate payment ID
$payment_id = "PAY-" . time();

// Insert payment record
$insert_sql = "INSERT INTO payments 
(payment_id, student_id, student_name, course_code, amount, payment_method, transaction_id, status, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "ssssdss",
    $payment_id,
    $student_id,
    $student_name,
    $course_code,
    $amount,
    $payment_method,
    $transaction_id
);

if ($stmt->execute()) {
    // Log the activity
    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Student submitted payment - " . $payment_method . " - Amount: " . $amount;

    $log_sql = "INSERT INTO system_logs 
    (user_name, role, activity, ip_address, status, created_at)
    VALUES (?, 'Student', ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $student_name, $activity, $ip_address);
    $log_stmt->execute();

    header("Location: ../../frontend/student/payment.html?success=payment_submitted&payment_id=" . $payment_id);
    exit();
} else {
    die("Payment submission failed: " . $conn->error);
}
?>