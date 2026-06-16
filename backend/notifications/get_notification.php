<?php
require_once "../auth/session.php";
require_admin();
require_once "../config/db_connect.php";

header("Content-Type: text/html; charset=UTF-8");

function clean_input($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, "UTF-8");
}

$user_role = $_SESSION["role"] ?? clean_input($_GET["role"] ?? "student");

$allowed_roles = ["student", "faculty", "admin"];

if (!in_array($user_role, $allowed_roles)) {
    $user_role = "student";
}

$sql = "SELECT 
            id,
            notification_id,
            title,
            message,
            sender_name,
            sender_role,
            receiver_role,
            notification_type,
            status,
            created_at
        FROM notifications
        WHERE receiver_role = ? OR receiver_role = 'all'
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_role);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications | Smart Campus</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/responsive.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        .notification-page {
            margin-left: 0;
            width: 100%;
            padding: 30px;
        }

        .notification-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 8px 25px rgba(15, 23, 42, 0.06);
        }

        .notification-card.unread {
            border-left: 5px solid #2563eb;
        }

        .notification-card.read {
            border-left: 5px solid #16a34a;
        }

        .notification-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 10px;
        }

        .notification-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notification-title i {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: #dbeafe;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-title h3 {
            color: #0f172a;
            font-size: 18px;
            margin-bottom: 2px;
        }

        .notification-title small {
            color: #64748b;
        }

        .notification-message {
            color: #334155;
            margin-top: 12px;
            line-height: 1.7;
        }

        .notification-meta {
            margin-top: 14px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>

<div class="main-content notification-page">

    <section class="dashboard-box">

        <div class="box-header">
            <div>
                <h3>Notifications</h3>
                <p>All important campus updates and alerts.</p>
            </div>

            <a href="../../dashboard.html" class="small-btn">Back</a>
        </div>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <?php
                    $icon = "fa-bell";

                    if ($row["notification_type"] === "schedule") {
                        $icon = "fa-calendar-days";
                    } elseif ($row["notification_type"] === "payment") {
                        $icon = "fa-credit-card";
                    } elseif ($row["notification_type"] === "attendance") {
                        $icon = "fa-user-check";
                    } elseif ($row["notification_type"] === "resource") {
                        $icon = "fa-door-open";
                    } elseif ($row["notification_type"] === "urgent") {
                        $icon = "fa-triangle-exclamation";
                    }

                    $card_class = ($row["status"] === "unread") ? "unread" : "read";
                ?>

                <div class="notification-card <?php echo $card_class; ?>">

                    <div class="notification-top">
                        <div class="notification-title">
                            <i class="fa-solid <?php echo $icon; ?>"></i>

                            <div>
                                <h3><?php echo htmlspecialchars($row["title"]); ?></h3>
                                <small>
                                    From:
                                    <?php echo htmlspecialchars($row["sender_name"]); ?>
                                    |
                                    <?php echo htmlspecialchars($row["created_at"]); ?>
                                </small>
                            </div>
                        </div>

                        <span class="status-badge <?php echo $row["status"] === "unread" ? "pending" : "active"; ?>">
                            <?php echo htmlspecialchars($row["status"]); ?>
                        </span>
                    </div>

                    <p class="notification-message">
                        <?php echo htmlspecialchars($row["message"]); ?>
                    </p>

                    <div class="notification-meta">
                        <span class="status-badge active">
                            <?php echo htmlspecialchars($row["notification_type"]); ?>
                        </span>

                        <span class="status-badge pending">
                            Receiver: <?php echo htmlspecialchars($row["receiver_role"]); ?>
                        </span>
                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="notification-card">
                <h3>No notifications found.</h3>
                <p class="notification-message">You do not have any notification right now.</p>
            </div>

        <?php endif; ?>

    </section>

</div>

</body>
</html>