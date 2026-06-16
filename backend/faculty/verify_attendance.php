<?php
require_once "../auth/session.php";
require_faculty();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

/*
|--------------------------------------------------------------------------
| GET Request
| Used for filtering attendance records
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $course_code     = clean_input($_GET["course_code"] ?? "");
    $section         = clean_input($_GET["section"] ?? "");
    $attendance_date = clean_input($_GET["attendance_date"] ?? "");

    $sql = "SELECT 
                attendance_id,
                student_id,
                student_name,
                course_code,
                section,
                attendance_date,
                attendance_time,
                attendance_method,
                status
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

    if (!empty($attendance_date)) {
        $sql .= " AND attendance_date = ?";
        $params[] = $attendance_date;
        $types .= "s";
    }

    $sql .= " ORDER BY attendance_date DESC, attendance_time DESC";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Records</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>

<div class="main-content" style="margin-left:0; width:100%;">
    <section class="dashboard-box">
        <div class="box-header">
            <h3>Filtered Attendance Records</h3>
            <a href="../../frontend/faculty/attendance_verification.html" class="small-btn">Back</a>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Attendance ID</th>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Method</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["attendance_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                            <td><?php echo htmlspecialchars($row["course_code"]); ?></td>
                            <td><?php echo htmlspecialchars($row["section"]); ?></td>
                            <td><?php echo htmlspecialchars($row["attendance_date"]); ?></td>
                            <td><?php echo htmlspecialchars($row["attendance_time"]); ?></td>
                            <td><?php echo htmlspecialchars($row["attendance_method"]); ?></td>
                            <td>
                                <span class="status-badge active">
                                    <?php echo htmlspecialchars($row["status"]); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9">No attendance records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>

</body>
</html>

<?php
    exit();
}

/*
|--------------------------------------------------------------------------
| POST Request
| Used for manual attendance entry
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $student_id        = clean_input($_POST["student_id"] ?? "");
    $course_code       = clean_input($_POST["course_code"] ?? "");
    $attendance_status = clean_input($_POST["attendance_status"] ?? "");

    if (empty($student_id) || empty($course_code) || empty($attendance_status)) {
        die("Student ID, course code and attendance status are required.");
    }

    $allowed_status = ["present", "late", "absent"];

    if (!in_array($attendance_status, $allowed_status)) {
        die("Invalid attendance status.");
    }

    $student_sql = "SELECT full_name FROM users WHERE user_code = ? AND role = 'student' LIMIT 1";
    $student_stmt = $conn->prepare($student_sql);
    $student_stmt->bind_param("s", $student_id);
    $student_stmt->execute();
    $student_result = $student_stmt->get_result();

    if ($student_result->num_rows === 0) {
        die("Student not found.");
    }

    $student = $student_result->fetch_assoc();
    $student_name = $student["full_name"];

    $attendance_id = "ATT-" . time();
    $section = "A";
    $attendance_date = date("Y-m-d");
    $attendance_time = date("H:i:s");
    $attendance_method = "Manual";
    $verification_status = "verified";

    $check_sql = "SELECT id FROM attendance 
                  WHERE student_id = ? 
                  AND course_code = ? 
                  AND attendance_date = ?";

    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("sss", $student_id, $course_code, $attendance_date);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        die("Attendance already exists for this student today.");
    }

    $insert_sql = "INSERT INTO attendance 
    (attendance_id, student_id, student_name, course_code, section, attendance_date, attendance_time, attendance_method, status, verification_status, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param(
        "ssssssssss",
        $attendance_id,
        $student_id,
        $student_name,
        $course_code,
        $section,
        $attendance_date,
        $attendance_time,
        $attendance_method,
        $attendance_status,
        $verification_status
    );

    if ($stmt->execute()) {

        $faculty_name = $_SESSION["full_name"] ?? "Faculty User";
        $ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
        $activity = "Faculty added manual attendance for student " . $student_id;

        $log_sql = "INSERT INTO system_logs 
        (user_name, role, activity, ip_address, status, created_at)
        VALUES (?, 'Faculty', ?, ?, 'Success', NOW())";

        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("sss", $faculty_name, $activity, $ip_address);
        $log_stmt->execute();

        header("Location: ../../frontend/faculty/attendance_verification.html?success=attendance_added");
        exit();

    } else {
        die("Failed to add attendance: " . $conn->error);
    }
}

header("Location: ../../frontend/faculty/attendance_verification.html");
exit();
?>