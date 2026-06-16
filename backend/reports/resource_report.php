<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

$resource_type = clean_input($_GET["resource_type"] ?? "");
$status        = clean_input($_GET["status"] ?? "");
$from_date     = clean_input($_GET["from_date"] ?? "");
$to_date       = clean_input($_GET["to_date"] ?? "");

$sql = "SELECT 
            b.booking_id,
            b.student_id,
            b.student_name,
            b.resource_type,
            b.resource_name,
            b.booking_date,
            b.start_time,
            b.end_time,
            b.purpose,
            b.status
        FROM resource_bookings b
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($resource_type)) {
    $sql .= " AND b.resource_type = ?";
    $params[] = $resource_type;
    $types .= "s";
}

if (!empty($status)) {
    $sql .= " AND b.status = ?";
    $params[] = $status;
    $types .= "s";
}

if (!empty($from_date)) {
    $sql .= " AND b.booking_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($to_date)) {
    $sql .= " AND b.booking_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY b.booking_date DESC, b.start_time DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$total_bookings = 0;
$approved_count = 0;
$pending_count = 0;
$rejected_count = 0;

$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
    $total_bookings++;

    if ($row["status"] === "approved") {
        $approved_count++;
    } elseif ($row["status"] === "pending") {
        $pending_count++;
    } elseif ($row["status"] === "rejected") {
        $rejected_count++;
    }
}

$admin_name = $_SESSION["full_name"] ?? "Admin User";
$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$activity = "Generated resource report";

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
    <title>Resource Report | Smart Campus</title>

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
            <div class="stat-icon blue">R</div>
            <div class="stat-info">
                <h3><?php echo $total_bookings; ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">A</div>
            <div class="stat-info">
                <h3><?php echo $approved_count; ?></h3>
                <p>Approved</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">P</div>
            <div class="stat-info">
                <h3><?php echo $pending_count; ?></h3>
                <p>Pending</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">X</div>
            <div class="stat-info">
                <h3><?php echo $rejected_count; ?></h3>
                <p>Rejected</p>
            </div>
        </div>
    </section>

    <section class="dashboard-box">

        <div class="box-header">
            <div>
                <h3>Resource Booking Report</h3>
                <p>Resource utilization and booking information</p>
            </div>

            <div class="no-print">
                <button onclick="window.print()" class="small-btn">Print</button>
                <a href="../../frontend/admin/admin_dashboard.html" class="small-btn">Back</a>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Resource Type</th>
                    <th>Resource Name</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Purpose</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                            $badge_class = "pending";

                            if ($row["status"] === "approved") {
                                $badge_class = "active";
                            } elseif ($row["status"] === "rejected") {
                                $badge_class = "danger";
                            }
                        ?>

                        <tr>
                            <td><?php echo htmlspecialchars($row["booking_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                            <td><?php echo htmlspecialchars($row["resource_type"]); ?></td>
                            <td><?php echo htmlspecialchars($row["resource_name"]); ?></td>
                            <td><?php echo htmlspecialchars($row["booking_date"]); ?></td>
                            <td>
                                <?php echo htmlspecialchars($row["start_time"]); ?> -
                                <?php echo htmlspecialchars($row["end_time"]); ?>
                            </td>
                            <td><?php echo htmlspecialchars($row["purpose"]); ?></td>
                            <td>
                                <span class="status-badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($row["status"]); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                <?php else: ?>

                    <tr>
                        <td colspan="9">No resource booking report data found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>

    </section>

</div>

</body>
</html>