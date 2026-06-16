<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host='localhost'; $user='root'; $pass='tousif5232#@'; $db='smart_campus_db';
try {
    $conn = new mysqli($host,$user,$pass,$db);
    $res = $conn->query("SELECT id, full_name, email, role, status FROM users WHERE role='admin'");
    while($r = $res->fetch_assoc()){
        echo implode('|', [$r['id'], $r['full_name'], $r['email'], $r['role'], $r['status']]) . PHP_EOL;
    }
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
}
?>