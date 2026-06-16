<?php
require_once "../auth/session.php";
require_student();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

$report_type = clean_input($_GET["report_type"] ?? "");
$from_date   = clean_input($_GET["from_date"] ?? "");
$to_date     = clean_input($_GET["to_date"] ?? "");

$student_id = $_SESSION["user_code"] ?? clean_input($_GET["student_id"] ?? "STU-1001");
$student_name = $_SESSION["full_name"] ?? "Student User";

if (empty($report_type) || empty($from_date) || empty($to_date)) {
    die("Report type, from date and to date are required.");
}

if ($from_date > $to_date) {
    die("From date cannot be greater than to date.");
}

$allowed_reports = ["attendance", "booking", "payment"];

if (!in_array($report_type, $allowed_reports)) {
    die("Invalid report type.");
}

$title = "Student Report";

if ($report_type === "attendance") {
    $title = "Student Attendance Report";

    $sql = "SELECT 
                course_code,
                COUNT(*) AS total_classes,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_count,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_count
            FROM attendance
            WHERE student_id = ?
            AND attendance_date BETWEEN ? AND ?
            GROUP BY course_code
            ORDER BY course_code ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $student_id, $from_date, $to_date);
    $stmt->execute();
    $result = $stmt->get_result();

} elseif ($report_type === "booking") {
    $title = "Student Resource Booking Report";

    $sql = "SELECT 
                booking_id,
                resource_type,
                resource_name,
                booking_date,
                start_time,
                end_time,
                purpose,
                status
            FROM resource_bookings
            WHERE student_id = ?
            AND booking_date BETWEEN ? AND ?
            ORDER BY booking_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $student_id, $from_date, $to_date);
    $stmt->execute();
    $result = $stmt->get_result();

} else {
    $title = "Student Payment Report";

    $sql = "SELECT 
                payment_id,
                amount,
                payment_method,
                transaction_id,
                payment_slip,
                status,
                created_at,
                verified_at
            FROM payments
            WHERE student_id = ?
            AND DATE(created_at) BETWEEN ? AND ?
            ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $student_id, $from_date, $to_date);
    $stmt->execute();
    $result = $stmt->get_result();
}

$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$activity = "Student generated " . $title;

$log_sql = "INSERT INTO system_logs
(user_name, role, activity, ip_address, status, created_at)
VALUES (?, 'Student', ?, ?, 'Success', NOW())";

$log_stmt = $conn->prepare($log_sql);
$log_stmt->bind_param("sss", $student_name, $activity, $ip_address);
$log_stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($title); ?> | Smart Campus</title>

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

    <section class="dashboard-box">

        <div class="box-header">
            <div>
                <h3><?php echo htmlspecialchars($title); ?></h3>
                <p>
                    Student ID: <?php echo htmlspecialchars($student_id); ?> |
                    From <?php echo htmlspecialchars($from_date); ?>
                    to <?php echo htmlspecialchars($to_date); ?>
                </p>
            </div>

            <div class="no-print">
                <button onclick="window.print()" class="small-btn">Print</button>
                <a href="../../frontend/student/students_reports.html" class="small-btn">Back</a>
            </div>
        </div>

        <?php if ($report_type === "attendance"): ?>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Total Classes</th>
                        <th>Present</th>
                        <th>Late</th>
                        <th>Absent</th>
                        <th>Percentage</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                                $total = (int)$row["total_classes"];
                                $present = (int)$row["present_count"];
                                $late = (int)$row["late_count"];
                                $absent = (int)$row["absent_count"];
                                $percentage = $total > 0 ? round((($present + $late) / $total) * 100, 2) : 0;

                                $badge_class = "active";
                                $status_text = "Good";

                                if ($percentage < 70) {
                                    $badge_class = "danger";
                                    $status_text = "Low";
                                } elseif ($percentage < 80) {
                                    $badge_class = "pending";
                                    $status_text = "Average";
                                }
                            ?>

                            <tr>
                                <td><?php echo htmlspecialchars($row["course_code"]); ?></td>
                                <td><?php echo $total; ?></td>
                                <td><?php echo $present; ?></td>
                                <td><?php echo $late; ?></td>
                                <td><?php echo $absent; ?></td>
                                <td><?php echo $percentage; ?>%</td>
                                <td>
                                    <span class="status-badge <?php echo $badge_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No attendance report data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($report_type === "booking"): ?>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Resource Type</th>
                        <th>Resource Name</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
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
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No booking report data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php else: ?>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Transaction</th>
                        <th>Slip</th>
                        <th>Status</th>
                        <th>Payment Date</th>
                        <th>Verified Date</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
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
                                <td>৳ <?php echo number_format((float)$row["amount"], 2); ?></td>
                                <td><?php echo htmlspecialchars($row["payment_method"]); ?></td>
                                <td><?php echo htmlspecialchars($row["transaction_id"] ?? "N/A"); ?></td>
                                <td>
                                    <?php if (!empty($row["payment_slip"])): ?>
                                        <a href="../../<?php echo htmlspecialchars($row["payment_slip"]); ?>" target="_blank">View Slip</a>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars($row["status"]); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
                                <td><?php echo htmlspecialchars($row["verified_at"] ?? "N/A"); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No payment report data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </section>

</div>

</body>
</html>