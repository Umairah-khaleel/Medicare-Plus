<?php
session_start();
include('includes/dbconnect.php');

// ====== SESSION CHECK ======
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied."); window.location.href="login.php";</script>';
    exit;
}

$admin_id = $_SESSION['user_id'];

// ====== FETCH ALL MESSAGES ======
$sql = "SELECT am.admin_message_id, am.admin_id, am.receiver_id, am.reciever_role, am.admin_message, am.created_at, u.full_name AS sender_name
        FROM admin_messages am
        JOIN users u ON am.admin_id = u.user_id
        ORDER BY am.created_at DESC";
$result = $conn->query($sql);

// ====== FETCH USER NAME FUNCTION ======
function getUserName($conn, $user_id) {
    if (!$user_id) return '-';
    $stmt = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($name);
    $stmt->fetch();
    $stmt->close();
    return $name ?: '-';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Sent Messages | Admin</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* ===== BODY STYLING ===== */
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 20px;
    display: flex;
    justify-content: center;
}

/* ===== MAIN CONTAINER ===== */
.container {
    max-width: 1000px;
    width: 100%;
    background: #fff;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: slideIn 0.7s ease forwards;
}

/* ===== SLIDE-IN ANIMATION ===== */
@keyframes slideIn {
    0% { transform: translateX(-100%); opacity: 0; }
    100% { transform: translateX(0); opacity: 1; }
}

/* ===== PAGE TITLE ===== */
h1 {
    text-align: center;
    margin-bottom: 20px;
    color: #023e8a;
}

/* ===== BACK BUTTON ===== */
.back-btn {
    display: inline-block;
    margin-bottom: 20px;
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

/* ===== TABLE STYLING ===== */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
table th, table td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #ddd;
    font-size: 14px;
}
table th {
    background-color: #0077b6;
    color: #fff;
    font-weight: 500;
}
table tr:hover {
    background-color: #f0f0f0;
}

/* ===== SEARCH FORM ===== */
.search-form {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
}
.search-form input[type="text"] {
    padding: 10px;
    border-radius: 8px 0 0 8px;
    border:1px solid #ccc;
    font-size:16px;
    flex:1;
}
.search-form button {
    border-radius: 0 8px 8px 0;
    font-size:16px;
    border:none;
    cursor:pointer;
    padding:10px 20px;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color:#fff;
}
.search-form button:hover {
    background: linear-gradient(90deg, #0096c7, #00b4d8);
}

/* ===== MESSAGE CONTENT ===== */
.message-content {
    max-width: 400px;
    word-wrap: break-word;
}
</style>
</head>
<body>
<div class="container">

    <!-- ===== BACK BUTTON ===== -->
    <a href="admin_dashboard.php" class="back-btn">⬅️ Back to Dashboard</a>

    <!-- ===== PAGE TITLE ===== -->
    <h1>All Sent Messages</h1>

    <!-- ===== SEARCH FORM ===== -->
    <form class="search-form" id="searchForm">
        <input type="text" id="searchBox" placeholder="Search by Message ID or Sender Name">
        <button type="submit">Search</button>
    </form>

    <!-- ===== MESSAGES TABLE ===== -->
    <table>
        <thead>
            <tr>
                <th>Admin Message ID</th>
                <th>Sender</th>
                <th>Receiver</th>
                <th>Role</th>
                <th>Message</th>
                <th>Sent At</th>
            </tr>
        </thead>
        <tbody id="messagesBody">
            <?php if($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['admin_message_id']; ?></td>
                        <td><?= htmlspecialchars($row['sender_name']); ?></td>
                        <td><?= $row['receiver_id'] ? htmlspecialchars(getUserName($conn, $row['receiver_id'])) : '-'; ?></td>
                        <td><?= $row['reciever_role'] ?? '-'; ?></td>
                        <td class="message-content"><?= htmlspecialchars($row['admin_message']); ?></td>
                        <td><?= $row['created_at']; ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; font-weight:bold; color:#1d4ed8;">No messages found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

<script>
// ===== FILTER MESSAGES ON CLIENT SIDE =====
const searchForm = document.getElementById('searchForm');
const searchBox = document.getElementById('searchBox');
const tbody = document.getElementById('messagesBody');
const rows = Array.from(tbody.getElementsByTagName('tr'));

searchForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const searchValue = searchBox.value.trim().toLowerCase();

    let anyVisible = false;

    rows.forEach(row => {
        const cells = row.getElementsByTagName('td');
        const messageId = cells[0].textContent.toLowerCase();
        const senderName = cells[1].textContent.toLowerCase();
        if (messageId.includes(searchValue) || senderName.includes(searchValue)) {
            row.style.display = '';
            anyVisible = true;
        } else {
            row.style.display = 'none';
        }
    });

    // Show "No results" row if nothing matches
    let messageRow = document.getElementById('noResultsRow');
    if (!messageRow) {
        messageRow = document.createElement('tr');
        messageRow.id = 'noResultsRow';
        const messageCell = document.createElement('td');
        messageCell.colSpan = 6;
        messageCell.style.textAlign = 'center';
        messageCell.style.fontWeight = 'bold';
        messageRow.appendChild(messageCell);
        tbody.appendChild(messageRow);
    }

    const messageCell = messageRow.children[0];
    if (!anyVisible) {
        messageCell.innerHTML = searchValue
            ? `<span style="color:#e63946;">No search results found for "<strong>${searchValue}</strong>"</span>`
            : `<span style="color:#1d4ed8;">No messages found.</span>`;
        messageRow.style.display = '';
    } else {
        messageRow.style.display = 'none';
    }
});
</script>
</body>
</html>
