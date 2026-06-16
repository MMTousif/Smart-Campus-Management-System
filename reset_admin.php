<?php
require_once "backend/config/db_connect.php";

$new_password_hash = '$2y$10$mnGDX80sOigzDM9hUID.vewAwrZDJ8imsD.861gc23Un9WLwwVMXu';

$sql = "UPDATE users SET password = ? WHERE email = 'admin@smartcampus.com' AND role = 'admin'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $new_password_hash);

if ($stmt->execute()) {
    echo "Admin password updated successfully!<br>";
    echo "Email: admin@smartcampus.com<br>";
    echo "Password: password<br>";
    echo "<a href='login.html'>Go to Login</a>";
} else {
    echo "Error updating password: " . $conn->error;
}
?>
