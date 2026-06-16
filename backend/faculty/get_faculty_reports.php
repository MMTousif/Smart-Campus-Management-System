<?php
require_once "../auth/session.php";
require_faculty();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

$report_type = clean_input($_GET["report_type"] ?? "");
$course_code = clean_input($_GET["course_code"] ?? "");
$section     = clean_input($_GET["section"] ?? "");
$from_date   = clean_input($_GET["from_date"] ?? "");
$to_date     = clean_input($_GET["to_date"] ?? "");

if (empty($report_type) || empty($from_date) || empty($to_date)) {
    die("Report type, from date and to date are required.");
}

$allowed_reports = ["attendance", "course", "student", "schedule"];

if (!in_array($report_type, $allowed_reports)) {
    die("Invalid report type.");
}

if ($from_date > $to_date) {
    die("From date cannot be greater than to date.");
}

$title = "Faculty Report";

if ($report_type === "attendance") {
    $title = "Attendance Report";
} elseif ($report_type === "course") {
    $title = "Course Report";
} elseif ($report_type === "student") {
    $title = "Student Performance Report";
} elseif ($report_type === "schedule") {
    $title = "Schedule Report";
}

/*
|--------------------------------------------------------------------------
| Attendance Report Query
|--------------------------------------------------------------------------
*/

if ($report_type === "attendance") {

    $sql = "SELECT 
                course_code,
                section,
                COUNT(*) AS total_records,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_count,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_count
            FROM attendance
            WHERE attendance_date BETWEEN ? AND ?";

    $params = [$from_date, $to_date];
    $types = "ss";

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

    $sql .= " GROUP BY course_code, section ORDER BY course_code ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
}

/*
|--------------------------------------------------------------------------
| Schedule Report Query
|--------------------------------------------------------------------------
*/

elseif ($report_type === "schedule") {

    $sql = "SELECT 
                course_code,
                course_name,
                faculty_id,
                department,
                class_day,
                room,
                start_time,
                end_time,
                status
            FROM schedules
            WHERE 1=1";

    $params = [];
    $types = "";

    if (!empty($course_code)) {
        $sql .= " AND course_code = ?";
        $params[] = $course_code;
        $types .= "s";
    }

    $sql .= " ORDER BY class_day ASC, start_time ASC";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
}

/*
|--------------------------------------------------------------------------
| Course / Student Report Query
|--------------------------------------------------------------------------
*/

else {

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
            WHERE attendance_date BETWEEN ? AND ?";

    $params = [$from_date, $to_date];
    $types = "ss";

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

    $sql .= " GROUP BY student_id, student_name, course_code, section ORDER BY student_name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
}

$faculty_name = $_SESSION["full_name"] ?? "Faculty User";
$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$activity = "Faculty generated " . $title;

$log_sql = "INSERT INTO system_logs 
(user_name, role, activity, ip_address, status, created_at)
VALUES (?, 'Faculty', ?, ?, 'Success', NOW())";

$log_stmt = $conn->prepare($log_sql);
$log_stmt->bind_param("sss", $faculty_name, $activity, $ip_address);
$log_stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?> | Smart Campus</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>

<div class="main-content" style="margin-left:0; width:100%;">

    <section class="dashboard-box">
        <div class="box-header">
            <div>
                <h3><?php echo htmlspecialchars($title); ?></h3>
                <p>
                    From <?php echo htmlspecialchars($from_date); ?> 
                    to <?php echo htmlspecialchars($to_date); ?>
                </p>
            </div>

            <a href="../../frontend/faculty/faculty_reports.html" class="small-btn">Back</a>
        </div>

        <?php if ($report_type === "attendance"): ?>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Section</th>
                        <th>Total Records</th>
                        <th>Present</th>
                        <th>Late</th>
                        <th>Absent</th>
                        <th>Attendance %</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                                $total = (int)$row["total_records"];
                                $present = (int)$row["present_count"];
                                $late = (int)$row["late_count"];
                                $percentage = $total > 0 ? round((($present + $late) / $total) * 100, 2) : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row["course_code"]); ?></td>
                                <td><?php echo htmlspecialchars($row["section"]); ?></td>
                                <td><?php echo $total; ?></td>
                                <td><?php echo $present; ?></td>
                                <td><?php echo $late; ?></td>
                                <td><?php echo htmlspecialchars($row["absent_count"]); ?></td>
                                <td>
                                    <span class="status-badge active">
                                        <?php echo $percentage; ?>%
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No report data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php elseif ($report_type === "schedule"): ?>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Faculty ID</th>
                        <th>Department</th>
                        <th>Day</th>
                        <th>Room</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row["course_code"]); ?></td>
                                <td><?php echo htmlspecialchars($row["course_name"]); ?></td>
                                <td><?php echo htmlspecialchars($row["faculty_id"]); ?></td>
                                <td><?php echo htmlspecialchars($row["department"]); ?></td>
                                <td><?php echo htmlspecialchars($row["class_day"]); ?></td>
                                <td><?php echo htmlspecialchars($row["room"]); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($row["start_time"]); ?> -
                                    <?php echo htmlspecialchars($row["end_time"]); ?>
                                </td>
                                <td>
                                    <span class="status-badge active">
                                        <?php echo htmlspecialchars($row["status"]); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">No schedule data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php else: ?>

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
                        <th>Percentage</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                                $total = (int)$row["total_classes"];
                                $present = (int)$row["present_count"];
                                $late = (int)$row["late_count"];
                                $percentage = $total > 0 ? round((($present + $late) / $total) * 100, 2) : 0;

                                $badge_class = "active";
                                if ($percentage < 70) {
                                    $badge_class = "danger";
                                } elseif ($percentage < 80) {
                                    $badge_class = "pending";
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
                                <td><?php echo htmlspecialchars($row["absent_count"]); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $badge_class; ?>">
                                        <?php echo $percentage; ?>%
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">No report data found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </section>

</div>

</body>
</html>