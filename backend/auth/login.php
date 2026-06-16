<?php
session_start();
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../login.html");
    exit();
}

$email    = clean_input($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$role     = clean_input($_POST["role"] ?? "");

if (empty($email) || empty($password) || empty($role)) {
    die("Email, password and role are required.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Invalid email address.");
}

$allowed_roles = ["student", "faculty", "admin"];

if (!in_array($role, $allowed_roles)) {
    die("Invalid role selected.");
}

$sql = "SELECT id, full_name, user_code, email, role, department, password, status 
        FROM users 
        WHERE email = ? AND role = ? 
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $email, $role);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Invalid email, password or role.");
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user["password"])) {
    die("Invalid email, password or role.");
}

if ($user["status"] !== "active") {
    die("Your account is not active. Please contact admin.");
}

$_SESSION["user_id"]    = $user["id"];
$_SESSION["full_name"]  = $user["full_name"];
$_SESSION["user_code"]  = $user["user_code"];
$_SESSION["email"]      = $user["email"];
$_SESSION["role"]       = $user["role"];
$_SESSION["department"] = $user["department"];
$_SESSION["logged_in"]  = true;

$ip_address = $_SERVER["REMOTE_ADDR"] ?? "Unknown";
$activity = "User logged in";

$log_sql = "INSERT INTO system_logs 
(user_name, role, activity, ip_address, status, created_at) 
VALUES (?, ?, ?, ?, 'Success', NOW())";

$log_stmt = $conn->prepare($log_sql);
$log_stmt->bind_param(
    "ssss",
    $user["full_name"],
    $user["role"],
    $activity,
    $ip_address
);
$log_stmt->execute();

if ($user["role"] === "admin") {
    header("Location: ../../frontend/admin/admin_dashboard.html");
    exit();
}

if ($user["role"] === "faculty") {
    header("Location: ../../frontend/faculty/faculty_dashboard.html");
    exit();
}

if ($user["role"] === "student") {
    header("Location: ../../frontend/student/student_dashboard.html");
    exit();
}

header("Location: ../../dashboard.html");
exit();
?>