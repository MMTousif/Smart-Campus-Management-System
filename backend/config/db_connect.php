<?php
/*
|--------------------------------------------------------------------------
| Smart Campus Management System
| Database Connection File
| XAMPP + MySQL
|--------------------------------------------------------------------------
*/

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$host = "localhost";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASS") ?: "tousif5232#@";
$database = getenv("DB_NAME") ?: "smart_campus_db";

/*
|--------------------------------------------------------------------------
| Enable mysqli errors and create MySQL connection
|--------------------------------------------------------------------------
*/

function read_sql_file(string $sqlPath): string
{
    if (!file_exists($sqlPath)) {
        throw new RuntimeException("SQL file not found: " . $sqlPath);
    }

    $sql = file_get_contents($sqlPath);
    if (substr($sql, 0, 3) === "\xEF\xBB\xBF") {
        $sql = substr($sql, 3);
    }
    $sql = str_replace(["\r\n", "\r"], "\n", $sql);
    $sql = preg_replace('/^DELIMITER .*$/m', '', $sql);
    $sql = str_replace('$$', ';', $sql);

    return $sql;
}

function import_sql_file(mysqli $conn, string $sqlPath): void
{
    $sql = read_sql_file($sqlPath);

    if (!$conn->multi_query($sql)) {
        throw new RuntimeException("Failed to import SQL file: " . $conn->error);
    }

    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

function ensure_schema(mysqli $conn, string $sqlPath): void
{
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if (!$result || $result->num_rows === 0) {
        import_sql_file($conn, $sqlPath);
    }
}

function ensure_seed_data(mysqli $conn, string $seedPath): void
{
    $result = $conn->query("SELECT COUNT(*) AS c FROM users");
    if ($result) {
        $row = $result->fetch_assoc();
        $count = intval($row['c'] ?? 0);
        if ($count === 0) {
            import_sql_file($conn, $seedPath);
        }
    }
}

function normalize_seed_passwords(mysqli $conn): void
{
    $legacyHash = '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.';
    $newHash = password_hash('Password123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE password = ?");
    if ($stmt) {
        $stmt->bind_param('ss', $newHash, $legacyHash);
        $stmt->execute();
        $stmt->close();
    }
}

function ensure_default_admin(mysqli $conn): void
{
    $result = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'admin'");
    if ($result) {
        $row = $result->fetch_assoc();
        $count = intval($row['c'] ?? 0);
        if ($count === 0) {
            $password_hash = password_hash('Password123', PASSWORD_DEFAULT);
            $conn->query("INSERT INTO users (full_name, user_code, email, role, password, status, created_at) VALUES ('Default Admin', 'ADM-0001', 'admin.local@smartcampus.com', 'admin', '{$password_hash}', 'active', NOW())");
        }
    }
}

$sqlPath = __DIR__ . '/../../database/create_tables.sql';
$seedPath = __DIR__ . '/../../database/seed_data.sql';

/*
|--------------------------------------------------------------------------
| Create connection WITHOUT selecting a database first
|--------------------------------------------------------------------------
*/
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

/*
|--------------------------------------------------------------------------
| Create database and select it (handle errors properly)
|--------------------------------------------------------------------------
*/
$create_db_query = "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!$conn->query($create_db_query)) {
    die("Database creation failed: " . $conn->error);
}

// Now enable strict error reporting and select database
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!$conn->select_db($database)) {
    die("Database select failed: " . $conn->error);
}

/*
|--------------------------------------------------------------------------
| Set Character Encoding
|--------------------------------------------------------------------------
*/

$conn->set_charset("utf8mb4");
ensure_schema($conn, $sqlPath);
ensure_seed_data($conn, $seedPath);
normalize_seed_passwords($conn);
ensure_default_admin($conn);
?>