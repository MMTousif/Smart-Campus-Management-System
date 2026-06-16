<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

/*
    This file filters system logs.
    It can return logs in simple HTML table format.
*/

$log_type  = clean_input($_GET["log_type"] ?? "");
$from_date = clean_input($_GET["from_date"] ?? "");
$to_date   = clean_input($_GET["to_date"] ?? "");

$sql = "SELECT log_id, user_name, role, activity, ip_address, status, created_at 
        FROM system_logs 
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($log_type)) {
    $sql .= " AND activity LIKE ?";
    $params[] = "%" . $log_type . "%";
    $types .= "s";
}

if (!empty($from_date)) {
    $sql .= " AND DATE(created_at) >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($to_date)) {
    $sql .= " AND DATE(created_at) <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Filtered System Logs</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
</head>
<body>

<div class="main-content" style="margin-left:0; width:100%;">
    <section class="dashboard-box">
        <div class="box-header">
            <h3>Filtered System Logs</h3>
            <a href="../../frontend/admin/system_logs.html" class="small-btn">Back</a>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Log ID</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Activity</th>
                    <th>IP Address</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["log_id"]); ?></td>
                            <td><?php echo htmlspecialchars($row["user_name"]); ?></td>
                            <td><?php echo htmlspecialchars($row["role"]); ?></td>
                            <td><?php echo htmlspecialchars($row["activity"]); ?></td>
                            <td><?php echo htmlspecialchars($row["ip_address"]); ?></td>
                            <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
                            <td>
                                <span class="status-badge active">
                                    <?php echo htmlspecialchars($row["status"]); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No logs found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
</div>

</body>
</html>