<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host='localhost'; $user='root'; $pass='tousif5232#@'; $db='smart_campus_db';
try {
    $conn = new mysqli($host,$user,$pass,$db);
    $stmt = $conn->prepare("SELECT password FROM users WHERE email = ? LIMIT 1");
    $email = 'admin@smartcampus.com';
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows !== 1) { echo "Admin not found\n"; exit; }
    $row = $res->fetch_assoc();
    $hash = $row['password'];
    $candidates = ['Password123','admin123'];
    foreach ($candidates as $p) {
        echo $p . ': ' . (password_verify($p, $hash) ? 'MATCH' : 'NO') . PHP_EOL;
    }
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
}
?>