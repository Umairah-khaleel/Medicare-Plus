<?php
session_start();
include('includes/dbconnect.php');

// ====== ERROR REPORTING ======
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ====== SESSION CHECK ======
// Only allow admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied."); window.location.href="login.php";</script>';
    exit;
}

$admin_id = $_SESSION['user_id'];
$message_status = "";

// ====== HANDLE FORM SUBMISSION ======
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Get form inputs
    $type = $_POST['send_type'] ?? ''; // 'individual' or 'role'
    $receiver_id = $_POST['receiver_id'] ?? null;
    $role_receiver = $_POST['role_receiver'] ?? null;
    $message = trim($_POST['message'] ?? '');

    // Validate message
    if (empty($message)) {
        $message_status = '<div class="message-card" style="background:red;">Message cannot be empty!</div>';
    } else {

        if ($type == 'individual' && $receiver_id) {
            // ====== SEND TO INDIVIDUAL USER ======
            $stmt = $conn->prepare("INSERT INTO admin_messages (admin_id, receiver_id, reciever_role, admin_message) VALUES (?, ?, NULL, ?)");
            $stmt->bind_param("iis", $admin_id, $receiver_id, $message);

            if ($stmt->execute()) {
                $message_status = '<div class="message-card">Message sent to selected user successfully.</div>';
            } else {
                $message_status = '<div class="message-card" style="background:red;">Error sending message: '.$stmt->error.'</div>';
            }
            $stmt->close();

        } elseif ($type == 'role' && $role_receiver) {
            // ====== BROADCAST MESSAGE TO ROLE ======
            $stmt = $conn->prepare("INSERT INTO admin_messages (admin_id, receiver_id, reciever_role, admin_message) VALUES (?, NULL, ?, ?)");
            $stmt->bind_param("iss", $admin_id, $role_receiver, $message);

            if ($stmt->execute()) {
                $message_status = '<div class="message-card">Message broadcasted to all '.$role_receiver.'s successfully.</div>';
            } else {
                $message_status = '<div class="message-card" style="background:red;">Error sending message: '.$stmt->error.'</div>';
            }
            $stmt->close();

        } else {
            $message_status = '<div class="message-card" style="background:red;">Please select a valid receiver or role!</div>';
        }
    }
}

// ====== FETCH USERS FOR DROPDOWN ======
// Patients dropdown
$patients = $conn->query("SELECT user_id, full_name FROM users WHERE role='patient' ORDER BY full_name ASC");

// Doctors dropdown
$doctors = $conn->query("
    SELECT u.user_id, u.full_name, d.doctor_id 
    FROM users u 
    JOIN doctors d ON u.user_id = d.user_id 
    WHERE u.role='doctor' 
    ORDER BY u.full_name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Send Message | Admin</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 20px;
    display: flex;
    justify-content: center;
}

.container {
    max-width: 900px;
    width: 100%;
    background: #fff;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: slideIn 0.7s ease forwards;
}

@keyframes slideIn {
    0% { transform: translateX(-100%); opacity: 0; }
    100% { transform: translateX(0); opacity: 1; }
}

h1 {
    text-align: center;
    margin-bottom: 20px;
    color: #023e8a;
}

.back-btn {
    display: inline-block;
    margin-bottom: 15px;
    padding: 10px 15px;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    transition: 0.3s;
}

.back-btn:hover {
    background: linear-gradient(90deg, #0096d6, #00b4ff);
}

/* New button for viewing all messages */
.view-messages-btn {
    display: inline-block;
    padding: 10px 15px;
    margin-bottom: 20px;
    background: #0096c7;
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    transition: 0.3s;
}

.view-messages-btn:hover {
    background: #00b4ff;
}

.message-card {
    background: #0077b6;
    color: #fff;
    font-weight: bold;
    font-family: 'Roboto', sans-serif;
    padding: 12px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
}

form {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

select, textarea, input[type="submit"] {
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-family: 'Roboto', sans-serif;
    font-weight: 500;
    font-size: 14px;
}

input[type="submit"] {
    cursor: pointer;
    color: #fff;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    border: none;
    transition: 0.3s;
}

input[type="submit"]:hover {
    background: linear-gradient(90deg, #0096d6, #00b4ff);
}
</style>
<script>
function toggleReceiverType() {
    const type = document.querySelector('input[name="send_type"]:checked').value;
    if(type === 'individual') {
        document.getElementById('individualSelect').style.display = 'block';
        document.getElementById('roleSelect').style.display = 'none';
        document.querySelector('select[name="role_receiver"]').removeAttribute('required');
        document.querySelector('select[name="receiver_id"]').setAttribute('required', 'required');
    } else {
        document.getElementById('individualSelect').style.display = 'none';
        document.getElementById('roleSelect').style.display = 'block';
        document.querySelector('select[name="receiver_id"]').removeAttribute('required');
        document.querySelector('select[name="role_receiver"]').setAttribute('required', 'required');
    }
}
</script>
<body>
<div class="container">

    <!-- ⭐ BACK & VIEW BUTTONS -->
    <a href="admin_dashboard.php" class="back-btn">⬅️ Back to Dashboard</a>
    <a href="view_admin_messages.php" class="view-messages-btn">View All Sent Messages</a>

    <!-- ===== PAGE TITLE ===== -->
    <h1>Send Message</h1>

    <!-- ===== STATUS MESSAGE ===== -->
    <?= $message_status; ?>

    <!-- ===== MESSAGE FORM ===== -->
    <form method="POST">

        <!-- ===== SELECT SEND TYPE ===== -->
        <label>
            <input type="radio" name="send_type" value="individual" checked onclick="toggleReceiverType()"> Send to Individual
        </label>
        <label>
            <input type="radio" name="send_type" value="role" onclick="toggleReceiverType()"> Send to Role
        </label>

        <!-- ===== INDIVIDUAL USER DROPDOWN ===== -->
        <div id="individualSelect">
            <select name="receiver_id" required>
                <option value="" disabled selected>Select User</option>
                <optgroup label="Doctors">
                    <?php while($doc = $doctors->fetch_assoc()): ?>
                        <option value="<?= $doc['user_id']; ?>">
                            <?= htmlspecialchars($doc['full_name'] . " (UserID: " . $doc['user_id'] . ", DoctorID: " . $doc['doctor_id'] . ")"); ?>
                        </option>
                    <?php endwhile; ?>
                </optgroup>
                <optgroup label="Patients">
                    <?php while($pat = $patients->fetch_assoc()): ?>
                        <option value="<?= $pat['user_id']; ?>">
                            <?= htmlspecialchars($pat['full_name'] . " (UserID: " . $pat['user_id'] . ")"); ?>
                        </option>
                    <?php endwhile; ?>
                </optgroup>
            </select>
        </div>

        <!-- ===== ROLE DROPDOWN ===== -->
        <div id="roleSelect" style="display:none;">
            <select name="role_receiver">
                <option value="" disabled selected>Select Role</option>
                <option value="doctor">All Doctors</option>
                <option value="patient">All Patients</option>
            </select>
        </div>

        <!-- ===== MESSAGE TEXTAREA ===== -->
        <textarea name="message" rows="5" placeholder="Type your message here..." required></textarea>

        <!-- ===== SUBMIT BUTTON ===== -->
        <input type="submit" value="Send Message">
    </form>
</div>

<script>
/* ===== TOGGLE BETWEEN INDIVIDUAL & ROLE ===== */
function toggleReceiverType() {
    const type = document.querySelector('input[name="send_type"]:checked').value;

    const individualSelect = document.getElementById('individualSelect');
    const roleSelect = document.getElementById('roleSelect');
    const receiverInput = document.querySelector('select[name="receiver_id"]');
    const roleInput = document.querySelector('select[name="role_receiver"]');

    if(type === 'individual') {
        individualSelect.style.display = 'block';
        roleSelect.style.display = 'none';
        roleInput.removeAttribute('required');
        receiverInput.setAttribute('required', 'required');
    } else {
        individualSelect.style.display = 'none';
        roleSelect.style.display = 'block';
        receiverInput.removeAttribute('required');
        roleInput.setAttribute('required', 'required');
    }
}
</script>
</body>
</html>

