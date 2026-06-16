<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/admin/manage_schedule.html");
    exit();
}

$course_name = clean_input($_POST["course_name"] ?? "");
$course_code = clean_input($_POST["course_code"] ?? "");
$faculty_id  = clean_input($_POST["faculty_id"] ?? "");
$department  = clean_input($_POST["department"] ?? "");
$class_day   = clean_input($_POST["class_day"] ?? "");
$room        = clean_input($_POST["room"] ?? "");
$start_time  = clean_input($_POST["start_time"] ?? "");
$end_time    = clean_input($_POST["end_time"] ?? "");

if (
    empty($course_name) ||
    empty($course_code) ||
    empty($faculty_id) ||
    empty($department) ||
    empty($class_day) ||
    empty($room) ||
    empty($start_time) ||
    empty($end_time)
) {
    die("Required fields are missing.");
}

if ($start_time >= $end_time) {
    die("End time must be greater than start time.");
}

$allowed_days = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday"];
if (!in_array($class_day, $allowed_days)) {
    die("Invalid class day.");
}

/*
    Conflict check:
    Same day + same room + overlapping time = conflict
*/
$conflict_sql = "SELECT id FROM schedules 
WHERE class_day = ? 
AND room = ? 
AND (
    (? BETWEEN start_time AND end_time)
    OR (? BETWEEN start_time AND end_time)
    OR (start_time BETWEEN ? AND ?)
)";

$conflict_stmt = $conn->prepare($conflict_sql);
$conflict_stmt->bind_param(
    "ssssss",
    $class_day,
    $room,
    $start_time,
    $end_time,
    $start_time,
    $end_time
);
$conflict_stmt->execute();
$conflict_result = $conflict_stmt->get_result();

if ($conflict_result->num_rows > 0) {
    die("Schedule conflict detected. This room is already booked at this time.");
}

/*
    Faculty conflict check:
    Same faculty cannot take two classes at same time.
*/
$faculty_conflict_sql = "SELECT id FROM schedules 
WHERE class_day = ? 
AND faculty_id = ? 
AND (
    (? BETWEEN start_time AND end_time)
    OR (? BETWEEN start_time AND end_time)
    OR (start_time BETWEEN ? AND ?)
)";

$faculty_conflict_stmt = $conn->prepare($faculty_conflict_sql);
$faculty_conflict_stmt->bind_param(
    "ssssss",
    $class_day,
    $faculty_id,
    $start_time,
    $end_time,
    $start_time,
    $end_time
);
$faculty_conflict_stmt->execute();
$faculty_conflict_result = $faculty_conflict_stmt->get_result();

if ($faculty_conflict_result->num_rows > 0) {
    die("Faculty conflict detected. This faculty already has a class at this time.");
}

$insert_sql = "INSERT INTO schedules 
(course_name, course_code, faculty_id, department, class_day, room, start_time, end_time, status, created_at) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "ssssssss",
    $course_name,
    $course_code,
    $faculty_id,
    $department,
    $class_day,
    $room,
    $start_time,
    $end_time
);

if ($stmt->execute()) {
    header("Location: ../../frontend/admin/manage_schedule.html?success=schedule_created");
    exit();
} else {
    die("Failed to create schedule: " . $conn->error);
}
?>