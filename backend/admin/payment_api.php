<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

$response = [
    "success" => false,
    "message" => "",
    "data" => null,
    "timestamp" => date("Y-m-d H:i:s")
];

try {
    $action = $_GET["action"] ?? $_POST["action"] ?? null;

    if (!$action) {
        http_response_code(400);
        $response["message"] = "Action parameter required";
        echo json_encode($response);
        exit();
    }

    /*
    |--------------------------------------------------------------------------
    | GET: Fetch Pending Payments
    |--------------------------------------------------------------------------
    */
    if ($action === "pending" && $_SERVER["REQUEST_METHOD"] === "GET") {
        $course_filter = $_GET["course"] ?? "";
        $date_filter = $_GET["date"] ?? "";

        $sql = "SELECT 
            id, payment_id, student_id, student_name, course_code, amount,
            payment_method, transaction_id, status, remarks, created_at
            FROM payments 
            WHERE status = 'pending'";

        if (!empty($course_filter)) {
            $sql .= " AND course_code = ?";
        }

        if (!empty($date_filter)) {
            $sql .= " AND DATE(created_at) = ?";
        }

        $sql .= " ORDER BY created_at ASC LIMIT 500";

        $stmt = $conn->prepare($sql);

        if (!empty($course_filter) && !empty($date_filter)) {
            $stmt->bind_param("ss", $course_filter, $date_filter);
        } elseif (!empty($course_filter)) {
            $stmt->bind_param("s", $course_filter);
        } elseif (!empty($date_filter)) {
            $stmt->bind_param("s", $date_filter);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $payments = [];
        $total_amount = 0;
        $verified_count = 0;
        $rejected_count = 0;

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
                "created_at" => $row["created_at"]
            ];
            $total_amount += floatval($row["amount"]);
        }

        // Get statistics
        $stats_sql = "SELECT 
            COUNT(*) as total_pending,
            SUM(amount) as total_amount,
            COUNT(CASE WHEN status = 'verified' THEN 1 END) as verified_count,
            COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count
            FROM payments 
            WHERE status = 'pending'";

        if (!empty($course_filter)) {
            $stats_sql .= " AND course_code = ?";
        }

        $stats_stmt = $conn->prepare($stats_sql);
        if (!empty($course_filter)) {
            $stats_stmt->bind_param("s", $course_filter);
        }
        $stats_stmt->execute();
        $stats = $stats_stmt->get_result()->fetch_assoc();

        http_response_code(200);
        $response["success"] = true;
        $response["data"] = [
            "payments" => $payments,
            "statistics" => [
                "total_pending" => intval($stats["total_pending"] ?? 0),
                "total_amount" => floatval($stats["total_amount"] ?? 0),
                "verified_count" => intval($stats["verified_count"] ?? 0),
                "rejected_count" => intval($stats["rejected_count"] ?? 0)
            ]
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GET: Fetch Payment Statistics
    |--------------------------------------------------------------------------
    */
    elseif ($action === "stats" && $_SERVER["REQUEST_METHOD"] === "GET") {
        $date_from = $_GET["date_from"] ?? date("Y-m-d", strtotime("-30 days"));
        $date_to = $_GET["date_to"] ?? date("Y-m-d");

        $sql = "SELECT 
            status,
            COUNT(*) as count,
            SUM(amount) as total_amount,
            AVG(amount) as avg_amount
            FROM payments 
            WHERE DATE(created_at) BETWEEN ? AND ?
            GROUP BY status";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $date_from, $date_to);
        $stmt->execute();
        $result = $stmt->get_result();

        $stats = [];
        $total_verified = 0;
        $total_rejected = 0;
        $total_pending = 0;
        $total_collected = 0;

        while ($row = $result->fetch_assoc()) {
            $status = $row["status"];
            $count = intval($row["count"]);
            $total_amount = floatval($row["total_amount"] ?? 0);

            if ($status === "verified") {
                $total_verified = $count;
                $total_collected = $total_amount;
            } elseif ($status === "rejected") {
                $total_rejected = $count;
            } elseif ($status === "pending") {
                $total_pending = $count;
            }

            $stats[$status] = [
                "count" => $count,
                "total_amount" => $total_amount,
                "avg_amount" => floatval($row["avg_amount"] ?? 0)
            ];
        }

        http_response_code(200);
        $response["success"] = true;
        $response["data"] = [
            "date_range" => ["from" => $date_from, "to" => $date_to],
            "statistics" => $stats,
            "summary" => [
                "total_verified" => $total_verified,
                "total_rejected" => $total_rejected,
                "total_pending" => $total_pending,
                "total_collected" => $total_collected
            ]
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | POST: Approve/Reject Payment
    |--------------------------------------------------------------------------
    */
    elseif (($action === "approve" || $action === "reject") && $_SERVER["REQUEST_METHOD"] === "POST") {
        $input = json_decode(file_get_contents("php://input"), true);

        $payment_id = trim($input["payment_id"] ?? "");
        $remarks = trim($input["remarks"] ?? "");

        if (empty($payment_id)) {
            http_response_code(400);
            $response["message"] = "Payment ID required";
            echo json_encode($response);
            exit();
        }

        // Get payment record
        $check_sql = "SELECT id, student_id, student_name, amount FROM payments WHERE payment_id = ? LIMIT 1";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $payment_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows === 0) {
            http_response_code(404);
            $response["message"] = "Payment record not found";
            echo json_encode($response);
            exit();
        }

        $payment = $check_result->fetch_assoc();
        $new_status = ($action === "approve") ? "verified" : "rejected";

        // Update status
        $update_sql = "UPDATE payments 
            SET status = ?, remarks = ?, updated_at = NOW() 
            WHERE payment_id = ?";

        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sss", $new_status, $remarks, $payment_id);

        if (!$stmt->execute()) {
            http_response_code(500);
            $response["message"] = "Failed to update payment";
            echo json_encode($response);
            exit();
        }

        // Log activity
        $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
        $admin_name = $_SESSION["full_name"] ?? "Admin";
        $activity = "Payment " . htmlspecialchars($payment_id) . " (" . htmlspecialchars($payment["student_name"]) . ") has been " . $new_status;

        $log_sql = "INSERT INTO system_logs 
            (user_name, role, activity, ip_address, status, created_at)
            VALUES (?, 'Admin', ?, ?, 'Success', NOW())";

        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("sss", $admin_name, $activity, $ip_address);
        $log_stmt->execute();

        http_response_code(200);
        $response["success"] = true;
        $response["message"] = "Payment " . $new_status . " successfully";
        $response["data"] = [
            "payment_id" => $payment_id,
            "status" => $new_status,
            "amount" => floatval($payment["amount"]),
            "updated_at" => date("Y-m-d H:i:s")
        ];
    }

    else {
        http_response_code(400);
        $response["message"] = "Invalid action or method";
    }

} catch (Exception $e) {
    http_response_code(500);
    $response["message"] = "Server error: " . $e->getMessage();
}

echo json_encode($response);
?>
