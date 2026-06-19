<?php
// =========================
// Start session and include DB
// =========================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =========================
// SESSION CHECK: Admin only
// =========================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
} 

// =======================
// Initialize Search
// =======================
$search = "";
$search_sql = "";

// Handle search input
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    // Add WHERE clause for prepared statement
    $search_sql = " WHERE user_id LIKE ? OR full_name LIKE ?";
}

// =======================
// Prepare SQL statement
// =======================
$sql = "SELECT * FROM users" . $search_sql . " ORDER BY user_id DESC";
$stmt = $conn->prepare($sql);

// Bind parameters if search is active
if ($search_sql) {
    $like_search = "%$search%";
    $stmt->bind_param("ss", $like_search, $like_search);
}

// Execute query
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Users | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* =======================
   General Styles
======================= */
body { 
    min-height:100vh; 
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    display:flex; 
    justify-content:center; 
    align-items:flex-start; 
    padding:40px 20px;
    font-family:'Roboto', sans-serif;
}

.container {
    max-width:1200px;
    width:100%;
    background:#fff;
    padding:40px 30px;
    border-radius:15px;
    box-shadow:0 15px 40px rgba(0,0,0,0.3);
}

h1 { 
    text-align:center; 
    color:#333; 
    margin-bottom:20px; 
}

/* =======================
   Buttons
======================= */
.buttons-wrapper { 
    display: flex; 
    justify-content: space-between; 
    align-items:center; 
    margin-bottom: 20px; 
}

.add-btn, .search-btn { 
    display: inline-block; 
    padding: 10px 20px; 
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    color: #fff; 
    border-radius: 8px; 
    text-decoration: none; 
    font-weight: 600; 
    transition: 0.3s; 
    border:none; 
    cursor:pointer; 
}

.add-btn:hover, .search-btn:hover { 
    background: linear-gradient(90deg, #0096c7, #00b4d8); 
}

/* Search form styling */
.search-form { 
    display: flex; 
    align-items:center; 
    flex:1; 
    margin-left: 10px; 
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

/* =======================
   Table Styles
======================= */
table { 
    width:100%; 
    border-collapse: collapse; 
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

table tr:hover { 
    background:#f1f1f1; 
}

/* Role styling */
.role.admin { color: #6a0dad; font-weight: bold; }
.role.doctor { color: #006400; font-weight: bold; }
.role.patient { color: #0077b6; font-weight: bold; }

/* Status styling */
.status.active { color: #28a745; font-weight: bold; }
.status.inactive { color: #dc3545; font-weight: bold; }

/* Profile image styling */
.profile-pic { 
    width:70px; 
    height:70px; 
    border-radius:50%; 
    object-fit:cover; 
    transition: transform 0.3s ease; 
}
.profile-pic:hover { transform: scale(1.5); }

/* No users message */
.no-users { 
    text-align:center; 
    padding:40px 20px; 
    font-size:20px; 
    color:#555; 
    border:2px dashed #0077b6; 
    border-radius:15px; 
    background: #f0f8ff; 
    margin-bottom:20px; 
}

/* Responsive */
@media(max-width:1024px){ 
    table th, table td { font-size:14px; padding:8px; } 
}
</style>
</head>
<body>

<div class="container">
    <h1>All Registered Users</h1>

    <!-- Buttons: Back & Search -->
    <div class="buttons-wrapper">
        <a href="admin_dashboard.php" class="add-btn">⬅️ Go Back to Dashboard</a>

        <!-- Search Form -->
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Search by User ID or Name..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">Search</button>
        </form>
    </div>

    <!-- =======================
         Users Table
    ======================= -->
<?php if ($result && $result->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Profile</th>
                <th>User ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>DOB</th>
                <th>Address</th>
                <th>Role</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while($user = $result->fetch_assoc()): ?>
                <tr>
                    <!-- Profile picture -->
                    <td>
                        <?php if(!empty($user['profile_pic'])): ?>
                            <img src="<?= htmlspecialchars($user['profile_pic']); ?>" class="profile-pic" alt="Profile">
                        <?php else: ?>
                            <span style="color:#999;">No Image</span>
                        <?php endif; ?>
                    </td>

                    <td><?= htmlspecialchars($user['user_id']); ?></td>
                    <td><?= htmlspecialchars($user['full_name']); ?></td>
                    <td><?= htmlspecialchars($user['email']); ?></td>
                    <td><?= htmlspecialchars($user['phone']); ?></td>
                    <td><?= htmlspecialchars($user['dob']); ?></td>
                    <td><?= htmlspecialchars($user['address']); ?></td>
                    <td><span class="role <?= strtolower($user['role']); ?>"><?= ucfirst($user['role']); ?></span></td>
                    <td><span class="status <?= strtolower($user['status']); ?>"><?= ucfirst($user['status']); ?></span></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <table>
        <tr>
            <td colspan="9" style="text-align:center; font-weight:bold;">
                <?php
                    if (!empty($search)) {
                        echo '<span style="color:#e63946;">No search results found for "<strong>' 
                             . htmlspecialchars($search) 
                             . '</strong>"</span>';
                    } else {
                        echo '<span style="color:#1d4ed8;">No users registered yet.</span>';
                    }
                ?>
            </td>
        </tr>
    </table>
<?php endif; ?>
</div>

<?php
// Close statement and connection
$stmt->close();
$conn->close();
?>
</body>
</html>
