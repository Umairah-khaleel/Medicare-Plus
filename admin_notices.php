<?php
session_start();
include('includes/dbconnect.php');

// ==================== SESSION CHECK ====================
if (!isset($_SESSION['user_id'])) {
    echo '<script>alert("Access denied."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// ==================== FETCH ADMIN MESSAGES ====================
$sql = "
    SELECT 
        am.admin_message_id,
        am.admin_id,
        am.receiver_id,
        am.reciever_role,
        am.admin_message,
        am.created_at,
        u.full_name AS sender_name
    FROM admin_messages am
    JOIN users u ON am.admin_id = u.user_id
    WHERE (am.reciever_role = ? OR am.receiver_id = ?)
    ORDER BY am.created_at ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $user_role, $user_id);
$stmt->execute();
$result = $stmt->get_result();

// ==================== HELPER FUNCTION ====================
/**
 * Formats a datetime string for display
 * If the year is the current year, format: 'M j H:i' (e.g., Nov 9 14:35)
 * Otherwise include year: 'M j Y H:i' (e.g., Nov 9 2024 14:35)
 */
function formatDate($datetime) {
    $date = new DateTime($datetime);
    $now = new DateTime();
    
    // Basic format
    $format = 'M j';
    
    // Include year if different from current year
    if ($date->format('Y') != $now->format('Y')) {
        $format .= ' Y';
    }
    
    // Append time
    return $date->format($format) . ' ' . $date->format('H:i');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Notices</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Poppins:wght@500;600&display=swap" rel="stylesheet">
<style>
/* =========================
   GLOBAL STYLES
========================= */
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #0096c7, #00b4d8);
    margin: 0;
    padding: 20px;
    display: flex;
    justify-content: center;
}

.container {
    max-width: 800px;
    width: 100%;
    margin-top: 20px;
}

/* =========================
   HEADING CARD
========================= */
.heading-card {
    background: #fff;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    text-align: center;
}

.heading-card h1 {
    color: #d90429; /* Red heading */
    font-size: 2rem;
    margin: 0;
}

/* =========================
   MESSAGE CARD STYLING
========================= */
.message-card {
    background: #fff;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    transition: transform 0.3s ease, box-shadow 0.3s ease, opacity 0.6s ease;
    position: relative;
    overflow: hidden;
}

.message-card:hover {
    transform: scale(1.05); /* Zoom effect */
    box-shadow: 0 12px 25px rgba(0,0,0,0.3);
}

/* Sender styling */
.sender {
    font-weight: 600;
    color: #0077b6;
    margin-bottom: 8px;
}

/* Timestamp styling */
.timestamp {
    font-size: 0.85rem;
    color: #555;
    position: absolute;
    top: 15px;
    right: 20px;
}

/* Message content */
.message-content {
    font-size: 1rem;
    color: #000; /* Black text */
    line-height: 1.5;
    font-weight: 500;
}

/* =========================
   ANIMATIONS
========================= */

/* First/top message pops up */
.message-card:first-child {
    animation: popUp 0.5s ease forwards;
}

@keyframes popUp {
    0% {
        transform: scale(0.6) translateY(-50px);
        opacity: 0;
    }
    100% {
        transform: scale(1) translateY(0);
        opacity: 1;
    }
}

/* Older messages fade in */
.message-card:not(:first-child) {
    animation: fadeIn 0.8s ease forwards;
}

@keyframes fadeIn {
    0% {
        opacity: 0;
        transform: translateY(20px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

/* =========================
   NO MESSAGES STATE
========================= */
.no-messages {
    text-align: center;
    font-size: 1.2rem;
    color: #fff;
    margin-top: 50px;
    text-shadow: 1px 1px 5px rgba(0,0,0,0.3);
}
</style>
</head>
<body>
    <div class="container">

        <!-- =========================
             HEADING CARD
        ========================== -->
        <div class="heading-card">
            <h1>Admin Notices</h1>
        </div>

        <!-- =========================
             MESSAGES LIST
        ========================== -->
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="message-card">
                    <!-- Sender Name -->
                    <div class="sender"><?= htmlspecialchars($row['sender_name']); ?></div>

                    <!-- Timestamp -->
                    <div class="timestamp"><?= formatDate($row['created_at']); ?></div>

                    <!-- Message Content -->
                    <div class="message-content"><?= htmlspecialchars($row['admin_message']); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <!-- No Messages -->
            <div class="no-messages">You have no admin messages yet.</div>
        <?php endif; ?>

    </div>
</body>
</html>
