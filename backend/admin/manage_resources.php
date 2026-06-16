<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/admin/manage_resources.html");
    exit();
}

$resource_name = clean_input($_POST["resource_name"] ?? "");
$resource_type = clean_input($_POST["resource_type"] ?? "");
$capacity      = clean_input($_POST["capacity"] ?? "");
$location      = clean_input($_POST["location"] ?? "");
$status        = clean_input($_POST["status"] ?? "available");

if (empty($resource_name) || empty($resource_type) || empty($location) || empty($status)) {
    die("Required fields are missing.");
}

$allowed_types = ["Classroom", "Computer Lab", "Seminar Hall", "Projector", "Equipment"];
if (!in_array($resource_type, $allowed_types)) {
    die("Invalid resource type.");
}

$allowed_status = ["available", "booked", "maintenance"];
if (!in_array($status, $allowed_status)) {
    die("Invalid resource status.");
}

if ($capacity === "" || strtolower($capacity) === "n/a") {
    $capacity = null;
} else {
    $capacity = (int)$capacity;
}

$check_sql = "SELECT id FROM resources WHERE resource_name = ? AND location = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ss", $resource_name, $location);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    die("This resource already exists.");
}

$insert_sql = "INSERT INTO resources 
(resource_name, resource_type, capacity, location, status, created_at) 
VALUES (?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($insert_sql);
$stmt->bind_param(
    "ssiss",
    $resource_name,
    $resource_type,
    $capacity,
    $location,
    $status
);

if ($stmt->execute()) {
    header("Location: ../../frontend/admin/manage_resources.html?success=resource_added");
    exit();
} else {
    die("Failed to add resource: " . $conn->error);
}
?>