<?php
/*
|--------------------------------------------------------------------------
| Smart Campus Management System - Setup & Initialization
|--------------------------------------------------------------------------
| This file initializes the database and ensures all tables are created.
| Visit http://localhost/Smart_Campus_Management_System2/setup.php to initialize.
*/

error_reporting(E_ALL);
ini_set('display_errors', '1');

$host = "localhost";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASS") ?: "tousif5232#@";
$database = "smart_campus_db";

// Try to establish connection
$conn = new mysqli($host, $username, $password);

if ($conn->connect_error) {
    die("❌ Database connection failed: " . htmlspecialchars($conn->connect_error));
}

echo "✓ Connected to MySQL Server<br>";

// Create database
$create_db_query = "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!$conn->query($create_db_query)) {
    die("❌ Database creation failed: " . htmlspecialchars($conn->error));
}

echo "✓ Database '" . htmlspecialchars($database) . "' created/exists<br>";

// Select database
if (!$conn->select_db($database)) {
    die("❌ Database selection failed: " . htmlspecialchars($conn->error));
}

echo "✓ Database selected<br>";

// Read and execute create_tables.sql
$sqlPath = __DIR__ . '/database/create_tables.sql';
if (!file_exists($sqlPath)) {
    die("❌ SQL file not found: " . htmlspecialchars($sqlPath));
}

$sql = file_get_contents($sqlPath);
if (substr($sql, 0, 3) === "\xEF\xBB\xBF") {
    $sql = substr($sql, 3);
}
$sql = str_replace(["\r\n", "\r"], "\n", $sql);
$sql = preg_replace('/^DELIMITER .*$/m', '', $sql);
$sql = str_replace('$$', ';', $sql);

if (!$conn->multi_query($sql)) {
    die("❌ Failed to create tables: " . htmlspecialchars($conn->error));
}

// Clear result sets
do {
    if ($result = $conn->store_result()) {
        $result->free();
    }
} while ($conn->more_results() && $conn->next_result());

echo "✓ All tables created<br>";

// Seed data if no users exist
$result = $conn->query("SELECT COUNT(*) AS c FROM users");
if ($result) {
    $row = $result->fetch_assoc();
    $count = intval($row['c'] ?? 0);
    
    if ($count === 0) {
        // Read and execute seed_data.sql
        $seedPath = __DIR__ . '/database/seed_data.sql';
        if (file_exists($seedPath)) {
            $seed_sql = file_get_contents($seedPath);
            if (substr($seed_sql, 0, 3) === "\xEF\xBB\xBF") {
                $seed_sql = substr($seed_sql, 3);
            }
            $seed_sql = str_replace(["\r\n", "\r"], "\n", $seed_sql);
            $seed_sql = preg_replace('/^DELIMITER .*$/m', '', $seed_sql);
            $seed_sql = str_replace('$$', ';', $seed_sql);
            
            if ($conn->multi_query($seed_sql)) {
                do {
                    if ($result = $conn->store_result()) {
                        $result->free();
                    }
                } while ($conn->more_results() && $conn->next_result());
                echo "✓ Sample data seeded<br>";
            }
        }
    } else {
        echo "✓ Database already contains " . htmlspecialchars($count) . " user(s)<br>";
    }
}

// Check test credentials
echo "<hr>";
echo "<h3>Test Credentials:</h3>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Role</th><th>Email</th><th>Password</th></tr>";
echo "<tr><td>Admin</td><td>admin@smartcampus.com</td><td>Password123</td></tr>";
echo "<tr><td>Faculty</td><td>karim@faculty.com</td><td>Password123</td></tr>";
echo "<tr><td>Student</td><td>rahim@student.com</td><td>Password123</td></tr>";
echo "</table>";

echo "<hr>";
echo "<h3>✓ Setup completed successfully!</h3>";
echo "<p><a href='index.html'>Go to Home</a> | <a href='login.html'>Go to Login</a></p>";

$conn->close();
?>