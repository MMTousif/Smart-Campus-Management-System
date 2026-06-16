<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

$course_code = clean_input($_GET["course_code"] ?? "");
$section     = clean_input($_GET["section"] ?? "");
$from_date   = clean_input($_GET["from_date"] ?? "");
$to_date     = clean_input($_GET["to_date"] ?? "");

$sql = "SELECT 
            student_id,
            student_name,
            course_code,
            section,
            COUNT(*) AS total_classes,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_count,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_count,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_count
        FROM attendance
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($course_code)) {
    $sql .= " AND course_code = ?";
    $params[] = $course_code;
    $types .= "s";
}

if (!empty($section)) {
    $sql .= " AND section = ?";
    $params[] = $section;
    $types .= "s";
}

if (!empty($from_date)) {
    $sql .= " AND attendance_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($to_date)) {
    $sql .= " AND attendance_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " GROUP BY student_id, student_name, course_code, section 
          ORDER BY course_code ASC, student_name ASC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$admin_name = $_SESSION["full_name"] ?? "Admin User";
$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$activity = "Generated attendance report";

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
    <title>Attendance Report | Smart Campus</title>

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
                <h3>Attendance Report</h3>
                <p>
                    <?php if (!empty($from_date) && !empty($to_date)): ?>
                        From <?php echo htmlspecialchars($from_date); ?> 
                        to <?php echo htmlspecialchars($to_date); ?>
                    <?php else: ?>
                        All attendance records
                    <?php endif; ?>
                </p>
            </div>

            <div class="no-print">
                <button onclick="window.print()" class="small-btn">Print</button>
                <a href="../../frontend/admin/admin_dashboard.html" class="small-btn">Back</a>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Total Classes</th>
                    <th>Present</th>
                    <th>Late</th>
                    <th>Absent</th>
                    <th>Attendance %</th>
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
                            <td><?php echo htmlspecialchars($row["student_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                            <td><?php echo htmlspecialchars($row["course_code"]); ?></td>
                            <td><?php echo htmlspecialchars($row["section"]); ?></td>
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
                        <td colspan="10">No attendance report data found.</td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>

    </section>

</div>

</body>
</html>