<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =====================================================
//                  SESSION CHECK
// =====================================================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role']; // doctor or patient

// =====================================================
//              HANDLE SENDING MESSAGE
// =====================================================
if (isset($_POST['send_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $message_text = trim($_POST['message']);

    if (!empty($message_text)) {
        $stmt = $conn->prepare("
            INSERT INTO messages (sender_id, receiver_id, message, time, is_read)
            VALUES (?, ?, ?, NOW(), 0)
        ");
        $stmt->bind_param("iis", $user_id, $receiver_id, $message_text);
        $stmt->execute();
    }
}

// =====================================================
//                 FETCH CONTACTS LIST
// =====================================================
$contacts = [];

if ($role == 'doctor') {
    // Get doctor_id from doctors table
    $doc = $conn->query("SELECT doctor_id FROM doctors WHERE user_id = $user_id")->fetch_assoc();
    $doctor_id = $doc['doctor_id'];

    // Fetch all patients who have appointments with this doctor
    $stmt = $conn->prepare("
        SELECT DISTINCT 
            u.user_id,
            u.full_name,
            u.phone,
            u.email,
            u.address,
            u.dob,
            u.profile_pic
        FROM appointments a
        INNER JOIN users u ON u.user_id = a.user_id
        WHERE a.doctor_id = ?
    ");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

} elseif ($role == 'patient') {
    // Fetch all doctors the patient has appointments with
    $stmt = $conn->prepare("
        SELECT DISTINCT
            d.doctor_id,
            d.name,
            d.experience,
            d.speciality,
            d.qualification,
            d.hospital_name,
            d.profile,
            u.user_id AS doc_user_id,
            u.profile_pic,
            u.phone,
            u.email,
            u.address,
            u.dob
        FROM appointments a
        INNER JOIN doctors d ON d.doctor_id = a.doctor_id
        INNER JOIN users u ON u.user_id = d.user_id
        WHERE a.user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $contacts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// =====================================================
// ⭐ BACK BUTTON LINK
// =====================================================
$dashboard_link = ($role == 'doctor') ? "doctor_dashboard.php" : "patient_dashboard.php";

// =====================================================
//             MARK MESSAGES AS READ
// =====================================================
if (isset($_GET['chat_with'])) {
    $chat_with = intval($_GET['chat_with']);
    $conn->query("
        UPDATE messages 
        SET is_read = 1 
        WHERE sender_id = $chat_with AND receiver_id = $user_id AND is_read = 0
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Messages | Medicare Plus</title>

<!-- FONT + FAVICON -->
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
/* ===================== GLOBAL STYLES ===================== */
body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    color: #023e8a;
}
.container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 20px;
}
h1 {
    text-align: center;
    color: white;
    margin-bottom: 25px;
}

/* ===================== BACK BUTTON ===================== */
.back-btn {
    display: inline-block;
    margin-bottom: 15px;
    padding: 10px 15px;
    background: #023e8a;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 600;
    transition: 0.3s;
}
.back-btn:hover { background: #0096c7; }

/* ===================== LAYOUT ===================== */
.messages-wrapper {
    display: flex;
    gap: 20px;
}

/* ===================== CONTACT LIST PANEL ===================== */
.contacts {
    width: 30%;
    background: white;
    padding: 20px;
    border-radius: 15px;
    height: 600px;
    overflow-y: auto;
    box-shadow: 0px 10px 35px rgba(0,0,0,0.2);
}
.contacts h3 { margin-bottom: 15px; color: #023e8a; }
.contact-item {
    padding: 12px;
    border-bottom: 1px solid #ccc;
    cursor: pointer;
    display: flex;
    gap: 10px;
    align-items: center;
}
.contact-item:hover { background: #0096c7; color: white; }
.contact-item img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    transition: 0.3s;
}
.contact-item img:hover { transform: scale(1.5); }

/* ===================== CHAT BOX ===================== */
.chat-box {
    width: 70%;
    background: white;
    padding: 20px;
    border-radius: 15px;
    height: 600px;
    display: flex;
    flex-direction: column;
    box-shadow: 0px 10px 35px rgba(0,0,0,0.2);
}

/* CHAT HISTORY */
.chat-history {
    flex: 1;
    overflow-y: auto;
    padding-bottom: 10px;
}

/* MESSAGES */
.message {
    padding: 10px;
    margin-bottom: 10px;
    border-radius: 10px;
    width: fit-content;
    max-width: 70%;
    position: relative;
}
.sent { background: #0077b6; color: white; margin-left: auto; }
.received { background: #00b4d8; color: white; margin-right: auto; }
.message-time { font-size: 10px; color: #fff; display: block; margin-top: 3px; }
.message-status { font-size: 10px; color: #fff; text-align: right; margin-top: 2px; font-weight: 600; }

/* CHAT FORM */
.chat-form {
    display: flex;
    gap: 10px;
}
.chat-form input {
    flex: 1;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
}
.chat-form button {
    padding: 10px 15px;
    border: none;
    border-radius: 8px;
    background: #0096c7;
    color: white;
    cursor: pointer;
}
.chat-form button:hover { background: #00b4d8; }
.contact-item.active {
    background-color: #0096c7; /* highlight color */
    color: white;
}
.contact-item.active img {
    transform: scale(1.2); /* optional: slightly enlarge profile pic */
}

</style>
</head>

<body>
<div class="container">

    <!-- BACK BUTTON -->
    <a href="<?= $dashboard_link ?>" class="back-btn">⬅ Back to Dashboard</a>

    <h1>Messages</h1>

    <div class="messages-wrapper">

        <!-- CONTACT LIST -->
        <div class="contacts">
            <h3>Your Contacts</h3>
<?php foreach ($contacts as $c): 
    $contact_id = ($role == 'doctor') ? $c['user_id'] : $c['doc_user_id'];
    $is_active = (isset($_GET['chat_with']) && $_GET['chat_with'] == $contact_id) ? 'active' : '';
?>
    <div class="contact-item <?= $is_active ?>" 
         onclick="window.location='messages.php?chat_with=<?= $contact_id ?>'">
        <img src="<?= htmlspecialchars($c['profile_pic']) ?>" alt="Profile">
        <div>
            <strong>
                <?= ($role == 'doctor') ? htmlspecialchars($c['full_name']) : htmlspecialchars($c['name']) ?>
            </strong>
            <?php if ($role == 'patient'): ?>
                <div style="font-size:12px;">
                    <?= htmlspecialchars($c['speciality']) ?><br>
                    <?= htmlspecialchars($c['qualification']) ?><br>
                    <?= htmlspecialchars($c['hospital_name']) ?><br>
                    Experience: <?= htmlspecialchars($c['experience']) ?> years
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
        </div>

        <!-- CHAT WINDOW -->
        <div class="chat-box">
            <div class="chat-history">
            <?php
            if (isset($_GET['chat_with'])) {
                $chat_with = intval($_GET['chat_with']);

                // Fetch messages between current user and selected contact
                $stmt = $conn->prepare("
                    SELECT *
                    FROM messages
                    WHERE (sender_id = ? AND receiver_id = ?)
                       OR (sender_id = ? AND receiver_id = ?)
                    ORDER BY time ASC
                ");
                $stmt->bind_param("iiii", $user_id, $chat_with, $chat_with, $user_id);
                $stmt->execute();
                $messages = $stmt->get_result();

                // Track last sent message for status display
                $last_sent_index = null;
                $all_msgs = [];
                foreach ($messages as $idx => $m) {
                    $all_msgs[] = $m;
                    if ($m['sender_id'] == $user_id) $last_sent_index = $idx;
                }

                // Display messages
                foreach ($all_msgs as $idx => $m):
                    $class = ($m['sender_id'] == $user_id) ? 'sent' : 'received';
                    echo "<div class='message $class'>".htmlspecialchars($m['message']);
                    echo "<span class='message-time'>".date('d M H:i', strtotime($m['time']))."</span>";

                    // Show read/sent status for last sent message
                    if ($idx == $last_sent_index && $m['sender_id'] == $user_id) {
                        $status_text = ($m['is_read'] == 1) ? 'Read' : 'Sent';
                        echo "<span class='message-status'>$status_text</span>";
                    }
                    echo "</div>";
                endforeach;
            } else {
                echo "<p>Select a contact to view messages.</p>";
            }
            ?>
            </div>

            <!-- SEND MESSAGE FORM -->
            <?php if (isset($_GET['chat_with'])): ?>
            <form method="POST" class="chat-form">
                <input type="text" name="message" placeholder="Type a message..." required>
                <input type="hidden" name="receiver_id" value="<?= $chat_with ?>">
                <button type="submit" name="send_message">Send</button>
            </form>
            <?php endif; ?>
        </div>

    </div>
</div>
</body>
</html>
