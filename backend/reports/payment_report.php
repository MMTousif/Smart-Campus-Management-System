<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

$payment_method = clean_input($_GET["payment_method"] ?? "");
$status         = clean_input($_GET["status"] ?? "");
$from_date      = clean_input($_GET["from_date"] ?? "");
$to_date        = clean_input($_GET["to_date"] ?? "");

$sql = "SELECT 
            payment_id,
            student_id,
            student_name,
            amount,
            payment_method,
            transaction_id,
            status,
            created_at,
            verified_at
        FROM payments
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($payment_method)) {
    $sql .= " AND payment_method = ?";
    $params[] = $payment_method;
    $types .= "s";
}

if (!empty($status)) {
    $sql .= " AND status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($from_date)) {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($to_date)) {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$total_amount = 0;
$verified_amount = 0;
$pending_amount = 0;
$rejected_amount = 0;

$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;

    $amount = (float)$row["amount"];
    $total_amount += $amount;

    if ($row["status"] === "verified") {
        $verified_amount += $amount;
    } elseif ($row["status"] === "pending") {
        $pending_amount += $amount;
    } elseif ($row["status"] === "rejected") {
        $rejected_amount += $amount;
    }
}

$admin_name = $_SESSION["full_name"] ?? "Admin User";
$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$activity = "Generated payment report";

$log_sql = "INSERT INTO system_logs 
(user_name, role, activity, ip_address, status, created_at)
VALUES (?, 'Admin', ?, ?, 'Success', NOW())";

$log_stmt = $conn->prepare($log_sql);
$log_stmt->bind_param("sss", $admin_name, $activity, $ip_address);
$log_stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Report | Smart Campus</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">

    <style>
        .report-page {
            margin-left: 0;
            width: 100%;
            padding: 30px;
        }

        @media print {
            .no-print {
                display: none;
            }

            .report-page {
                padding: 0;
            }
        }
    </style>
</head>
<body>

<div class="main-content report-page">

    <section class="dashboard-cards">
        <div class="stat-card">
            <div class="stat-icon blue">৳</div>
            <div class="stat-info">
                <h3>৳ <?php echo number_format($total_amount, 2); ?></h3>
                <p>Total Amount</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">✓</div>
            <div class="stat-info">
                <h3>৳ <?php echo number_format($verified_amount, 2); ?></h3>
                <p>Verified</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">!</div>
            <div class="stat-info">
                <h3>৳ <?php echo number_format($pending_amount, 2); ?></h3>
                <p>Pending</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">×</div>
            <div class="stat-info">
                <h3>৳ <?php echo number_format($rejected_amount, 2); ?></h3>
                <p>Rejected</p>
            </div>
        </div>
    </section>

    <section class="dashboard-box">

        <div class="box-header">
            <div>
                <h3>Payment Report</h3>
                <p>Student fee payment report</p>
            </div>

            <div class="no-print">
                <button onclick="window.print()" class="small-btn">Print</button>
                <a href="../../frontend/admin/admin_dashboard.html" class="small-btn">Back</a>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Transaction</th>
                    <th>Status</th>
                    <th>Payment Date</th>
                    <th>Verified Date</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                            $badge_class = "pending";

                            if ($row["status"] === "verified") {
                                $badge_class = "active";
                            } elseif ($row["status"] === "rejected") {
                                $badge_class = "danger";
                            }
                        ?>

                        <tr>
                            <td><?php echo htmlspecialchars($row["payment_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                            <td>৳ <?php echo number_format((float)$row["amount"], 2); ?></td>
                            <td><?php echo htmlspecialchars($row["payment_method"]); ?></td>
                            <td><?php echo htmlspecialchars($row["transaction_id"] ?? "N/A"); ?></td>
                            <td>
                                <span class="status-badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($row["status"]); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
                            <td><?php echo htmlspecialchars($row["verified_at"] ?? "N/A"); ?></td>
                        </tr>

                    <?php endforeach; ?>
                <?php else: ?>

                    <tr>
                        <td colspan="9">No payment report data found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>

    </section>

</div>

</body>
</html>