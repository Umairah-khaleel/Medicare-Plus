<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ==== SESSION CHECK ====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// ==== FETCH SEARCH TERM ====
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ==== FETCH CONTACT MESSAGES BASED ON SEARCH ====
if (!empty($search)) {
    // Prepared statement to prevent SQL injection
    $search_param = "%$search%";
    $stmt = $conn->prepare("SELECT * FROM contact_messages WHERE id LIKE ? ORDER BY id ASC");
    $stmt->bind_param("s", $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    // No search, fetch all messages
    $sql = "SELECT * FROM contact_messages ORDER BY id ASC";
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Contact Messages | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* Basic Reset */
* { margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif; }

/* Body Styling */
body { 
    min-height:100vh; 
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    display:flex; 
    justify-content:center; 
    align-items:flex-start; 
    padding:40px 20px;
}

/* Container */
.container {
    background:#fff; 
    padding:40px 30px; 
    border-radius:15px; 
    width:100%; 
    max-width:1200px; 
    box-shadow:0 15px 40px rgba(0,0,0,0.3);
    animation:slideIn 0.8s ease;
}
@keyframes slideIn {
    from {opacity:0; transform: translateY(-20px);}
    to {opacity:1; transform: translateY(0);}
}

/* Headings */
h1 { text-align:center; color:#333; margin-bottom:20px; }

/* Back button */
.buttons-wrapper {
    display:flex;
    justify-content:flex-start;
    margin-bottom:20px;
}
.add-btn {
    display:inline-block;
    padding:10px 20px;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color:#fff;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
    transition:0.3s;
}
.add-btn:hover {
    background: linear-gradient(90deg, #0096c7, #00b4d8);
}

/* Table Styling */
table {
    width:100%;
    border-collapse:collapse;
    margin-bottom:20px;
}
table th, table td {
    padding:12px 10px;
    text-align:center;
    border-bottom:1px solid #ddd;
}
table th {
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color:#fff;
    font-weight:500;
}
table tr:hover { background:#f1f1f1; }

/* No messages */
.no-messages {
    text-align:center;
    padding:40px 20px;
    font-size:20px;
    color:#555;
    border:2px dashed #0077b6;
    border-radius:15px;
    background:#f0f8ff;
    margin-bottom:20px;
}
/* Search form styling */
.search-form { 
    display: flex; 
    align-items:center; 
    flex:1; 
    margin-left: 10px; 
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
@media(max-width:1024px){
    table th, table td { font-size:14px; padding:8px; }
}
</style>
</head>
<body>

<div class="container">
    <h1>All Contact Messages</h1>

    <!-- ===== BACK BUTTON ===== -->
    <!-- Allows admin to go back to the dashboard -->
    <div class="buttons-wrapper">
        <a href="admin_dashboard.php" class="add-btn">⬅️ Go Back to Dashboard</a>
    </div>

        <!-- Search Form (below the back button) -->
    <form method="GET" class="search-form" style="margin-top: 15px;">
       <input type="text" 
           name="search" 
           placeholder="Search by ID" 
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="search-btn">Search</button>
    </form>
<!-- ===== CHECK IF THERE ARE MESSAGES ===== -->
<?php if ($result->num_rows > 0): ?>
    <!-- ===== MESSAGES TABLE ===== -->
    <table>
        <thead>
            <tr>
                <th>ID</th> <!-- Unique message ID -->
                <th>User ID</th> <!-- ID of the user who sent the message, if any -->
                <th>Name</th> <!-- Sender's name -->
                <th>Email</th> <!-- Sender's email -->
                <th>Message</th> <!-- Message content -->
                <th>Sent At</th> <!-- Timestamp of when message was sent -->
            </tr>
        </thead>
        <tbody>
            <?php while($msg = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($msg['id']); ?></td>
                    <td>
                        <?= !empty($msg['user_id']) ? htmlspecialchars($msg['user_id']) : '<span style="color:#999;">N/A</span>'; ?>
                    </td>
                    <td><?= htmlspecialchars($msg['name']); ?></td>
                    <td><?= htmlspecialchars($msg['email']); ?></td>
                    <td style="text-align:left;"><?= nl2br(htmlspecialchars($msg['message'])); ?></td>
                    <td><?= htmlspecialchars($msg['sent_at']); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <table>
        <tbody>
            <tr>
                <td colspan="6" style="text-align:center; font-weight:bold;">
                    <?php
                        if (!empty($search)) {
                            // RED message if search yields nothing
                            echo '<span style="color:#e63946;">No search results found for "<strong>' . htmlspecialchars($search) . '</strong>"</span>';
                        } else {
                            // BLUE message if there are no messages at all
                            echo '<span style="color:#1d4ed8;">No contact messages found.</span>';
                        }
                    ?>
                </td>
            </tr>
        </tbody>
    </table>
<?php endif; ?>
</div>
<!-- ===== CLOSE DATABASE CONNECTION ===== -->
<?php
$conn->close();
?>
</body>
</html>

