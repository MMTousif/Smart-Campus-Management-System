<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/admin/manage_users.html");
    exit();
}

$full_name  = clean_input($_POST["full_name"] ?? "");
$user_code  = clean_input($_POST["user_code"] ?? "");
$email      = clean_input($_POST["email"] ?? "");
$phone      = clean_input($_POST["phone"] ?? "");
$role       = clean_input($_POST["role"] ?? "");
$department = clean_input($_POST["department"] ?? "");
$status     = clean_input($_POST["status"] ?? "pending");

if (empty($full_name) || empty($user_code) || empty($email) || empty($role) || empty($department)) {
    die("Required fields are missing.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Invalid email address.");
}

$allowed_roles = ["student", "faculty", "admin"];
if (!in_array($role, $allowed_roles)) {
    die("Invalid user role.");
}

$allowed_status = ["active", "pending", "inactive"];
if (!in_array($status, $allowed_status)) {
    die("Invalid account status.");
}

$default_password = password_hash("123456", PASSWORD_DEFAULT);

$check_sql = "SELECT id FROM users WHERE email = ? OR user_code = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ss", $email, $user_code);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    die("User already exists with this email or user ID.");
}

$insert_sql = "INSERT INTO users 
(full_name, user_code, email, phone, role, department, password, status, created_at) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "ssssssss",
    $full_name,
    $user_code,
    $email,
    $phone,
    $role,
    $department,
    $default_password,
    $status
);

if ($stmt->execute()) {
    header("Location: ../../frontend/admin/manage_users.html?success=user_added");
    exit();
} else {
    die("Failed to add user: " . $conn->error);
}
?>