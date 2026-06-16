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
    header("Location: ../../register.html");
    exit();
}

$full_name        = clean_input($_POST["full_name"] ?? "");
$user_code        = clean_input($_POST["user_id"] ?? "");
$email            = clean_input($_POST["email"] ?? "");
$department       = clean_input($_POST["department"] ?? "");
$role             = clean_input($_POST["role"] ?? "");
$password         = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";

if (
    empty($full_name) ||
    empty($user_code) ||
    empty($email) ||
    empty($department) ||
    empty($role) ||
    empty($password) ||
    empty($confirm_password)
) {
    die("All fields are required.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Invalid email address.");
}

$allowed_roles = ["student", "faculty"];

if (!in_array($role, $allowed_roles)) {
    die("Invalid role selected.");
}

if (strlen($password) < 6) {
    die("Password must be at least 6 characters.");
}

if ($password !== $confirm_password) {
    die("Password and confirm password do not match.");
}

$check_sql = "SELECT id FROM users WHERE email = ? OR user_code = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ss", $email, $user_code);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    die("Account already exists with this email or ID.");
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// New registered users are activated immediately so they can log in.
$status = "active";

$insert_sql = "INSERT INTO users 
(full_name, user_code, email, department, role, password, status, created_at) 
VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($insert_sql);

$stmt->bind_param(
    "sssssss",
    $full_name,
    $user_code,
    $email,
    $department,
    $role,
    $hashed_password,
    $status
);

if ($stmt->execute()) {
    header("Location: ../../login.html?registered=success");
    exit();
} else {
    die("Registration failed: " . $conn->error);
}
?>