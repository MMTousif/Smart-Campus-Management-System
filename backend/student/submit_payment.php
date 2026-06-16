<?php
require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

$response = [
    "success" => false,
    "message" => "",
    "data" => null,
    "timestamp" => date("Y-m-d H:i:s")
];

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        $response["message"] = "Method not allowed";
        echo json_encode($response);
        exit();
    }

    $student_id = $_SESSION["user_code"] ?? null;
    if (!$student_id) {
        http_response_code(401);
        $response["message"] = "Unauthorized access";
        echo json_encode($response);
        exit();
    }

    $input = json_decode(file_get_contents("php://input"), true);
    
    $payment_method = trim($input["payment_method"] ?? "");
    $amount = isset($input["amount"]) ? (float)$input["amount"] : 0;
    $course_code = trim($input["course_code"] ?? "");
    $transaction_id = trim($input["transaction_id"] ?? "");
    $remarks = trim($input["remarks"] ?? "");

    // Validation
    if (empty($payment_method)) {
        http_response_code(400);
        $response["message"] = "Payment method is required";
        echo json_encode($response);
        exit();
    }

    $allowed_methods = ["bkash", "nagad", "rocket", "card", "bank_transfer"];
    if (!in_array($payment_method, $allowed_methods)) {
        http_response_code(400);
        $response["message"] = "Invalid payment method";
        echo json_encode($response);
        exit();
    }

    if ($amount <= 0) {
        http_response_code(400);
        $response["message"] = "Amount must be greater than zero";
        echo json_encode($response);
        exit();
    }

    if (strlen($transaction_id) < 3) {
        http_response_code(400);
        $response["message"] = "Transaction ID must be at least 3 characters";
        echo json_encode($response);
        exit();
    }

    if (!empty($course_code) && strlen($course_code) < 3) {
        http_response_code(400);
        $response["message"] = "Course code must be at least 3 characters";
        echo json_encode($response);
        exit();
    }

    // Get student info
    $student_sql = "SELECT full_name FROM users WHERE user_code = ? AND role = 'student' LIMIT 1";
    $student_stmt = $conn->prepare($student_sql);
    $student_stmt->bind_param("s", $student_id);
    $student_stmt->execute();
    $student_result = $student_stmt->get_result();

    if ($student_result->num_rows === 0) {
        http_response_code(404);
        $response["message"] = "Student not found";
        echo json_encode($response);
        exit();
    }

    $student = $student_result->fetch_assoc();
    $student_name = $student["full_name"];

    // Check for duplicate payment (same amount, method, transaction within 1 hour)
    $duplicate_sql = "SELECT id FROM payments 
        WHERE student_id = ? AND amount = ? AND payment_method = ? AND transaction_id = ? 
        AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
    $dup_stmt = $conn->prepare($duplicate_sql);
    $dup_stmt->bind_param("sdss", $student_id, $amount, $payment_method, $transaction_id);
    $dup_stmt->execute();
    $dup_result = $dup_stmt->get_result();

    if ($dup_result->num_rows > 0) {
        http_response_code(409);
        $response["message"] = "Duplicate payment submission detected. Please wait a moment before submitting again.";
        echo json_encode($response);
        exit();
    }

    // Insert payment record
    $payment_id = "PAY-" . strtoupper(substr(md5(uniqid()), 0, 8));
    $status = "pending";

    $insert_sql = "INSERT INTO payments 
        (payment_id, student_id, student_name, course_code, amount, payment_method, transaction_id, remarks, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

    $stmt = $conn->prepare($insert_sql);
    if (!$stmt) {
        http_response_code(500);
        $response["message"] = "Database error: " . $conn->error;
        echo json_encode($response);
        exit();
    }

    $stmt->bind_param("sssdsdsss", 
        $payment_id, $student_id, $student_name, $course_code,
        $amount, $payment_method, $transaction_id, $remarks, $status
    );

    if (!$stmt->execute()) {
        http_response_code(500);
        $response["message"] = "Failed to submit payment: " . $conn->error;
        echo json_encode($response);
        exit();
    }

    // Log activity
    $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
    $activity = "Student submitted payment " . $payment_id . " (" . $payment_method . " - " . htmlspecialchars($transaction_id) . ")";

    $log_sql = "INSERT INTO system_logs 
        (user_name, role, activity, ip_address, status, created_at)
        VALUES (?, 'Student', ?, ?, 'Success', NOW())";

    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("sss", $student_name, $activity, $ip_address);
    $log_stmt->execute();

    http_response_code(201);
    $response["success"] = true;
    $response["message"] = "Payment submitted successfully. Awaiting admin verification.";
    $response["data"] = [
        "payment_id" => $payment_id,
        "status" => $status,
        "amount" => $amount,
        "payment_method" => $payment_method,
        "created_at" => date("Y-m-d H:i:s")
    ];

} catch (Exception $e) {
    http_response_code(500);
    $response["message"] = "Server error: " . $e->getMessage();
}

echo json_encode($response);
?>
