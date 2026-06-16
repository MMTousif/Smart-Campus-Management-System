<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host='localhost'; $user='root'; $pass='tousif5232#@'; $db='smart_campus_db';
try {
    $conn = new mysqli($host,$user,$pass,$db);
    $email = 'admin@smartcampus.com';
    $newHash = '$2y$10$OT7v4z.TEVYcBgkojfgyxOk8pjlTHMjGNOPSpt5gwXxyVbKPEJUAK';
    $stmt = $conn->prepare("UPDATE users SET password = ?, status = 'active' WHERE email = ? AND role = 'admin'");
    $stmt->bind_param('ss', $newHash, $email);
    $stmt->execute();
    echo "Updated rows: " . $stmt->affected_rows . PHP_EOL;
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
}
?>