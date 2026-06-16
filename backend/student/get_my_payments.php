<?php
require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

$response = [
    "success" => false,
    "data" => [],
    "timestamp" => date("Y-m-d H:i:s")
];

try {
    $student_id = $_SESSION["user_code"] ?? null;
    
    if (!$student_id) {
        http_response_code(401);
        $response["message"] = "Unauthorized";
        echo json_encode($response);
        exit();
    }

    // Get payment filter
    $status_filter = $_GET["status"] ?? "all";
    $allowed_statuses = ["all", "pending", "verified", "rejected"];
    
    if (!in_array($status_filter, $allowed_statuses)) {
        $status_filter = "all";
    }

    $sql = "SELECT 
        id, payment_id, student_id, student_name, course_code, amount, 
        payment_method, transaction_id, status, remarks, created_at, updated_at
        FROM payments 
        WHERE student_id = ?";

    if ($status_filter !== "all") {
        $sql .= " AND status = ?";
    }

    $sql .= " ORDER BY created_at DESC LIMIT 100";

    $stmt = $conn->prepare($sql);

    if ($status_filter !== "all") {
        $stmt->bind_param("ss", $student_id, $status_filter);
    } else {
        $stmt->bind_param("s", $student_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = [
            "id" => $row["id"],
            "payment_id" => $row["payment_id"],
            "student_id" => $row["student_id"],
            "student_name" => htmlspecialchars($row["student_name"]),
            "course_code" => htmlspecialchars($row["course_code"] ?? ""),
            "amount" => floatval($row["amount"]),
            "payment_method" => $row["payment_method"],
            "transaction_id" => htmlspecialchars($row["transaction_id"]),
            "status" => $row["status"],
            "remarks" => htmlspecialchars($row["remarks"] ?? ""),
            "created_at" => $row["created_at"],
            "updated_at" => $row["updated_at"]
        ];
    }

    http_response_code(200);
    $response["success"] = true;
    $response["data"] = $payments;

} catch (Exception $e) {
    http_response_code(500);
    $response["message"] = "Server error: " . $e->getMessage();
}

echo json_encode($response);
?>
