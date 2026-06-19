<?php
// =========================
// Start session and include DB
// =========================
session_start();
include('includes/dbconnect.php');

// =========================
// SESSION CHECK: Admin only
// =========================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// =========================
// INITIALIZE MESSAGE
// =========================
$message = "";

// =========================
// DELETE USER
// =========================
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // Prevent admin from deleting self
    if ($delete_id == $_SESSION['user_id']) {
        $message = "<div class='message error'>You cannot delete your own account.</div>";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $message = "<div class='message success'>User deleted successfully!</div>";
        } else {
            $message = "<div class='message error'>Error deleting user. Please try again.</div>";
        }
        $stmt->close();
    }
}

// =========================
// UPDATE ROLE OR STATUS
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $newRole = $_POST['role'] ?? null;
    $newStatus = $_POST['status'] ?? null;

    // Prevent admin from changing own role to non-admin
    if ($user_id == $_SESSION['user_id'] && $newRole && $newRole != 'admin') {
        $message = "<div class='message error'>You cannot change your own role from admin.</div>";
    } else {
        if ($newRole) {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->bind_param("si", $newRole, $user_id);
            $stmt->execute();
            $stmt->close();
        }

        if ($newStatus) {
            $stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
            $stmt->bind_param("si", $newStatus, $user_id);
            $stmt->execute();
            $stmt->close();
        }

        if (!$message) {
            $message = "<div class='message success'>User updated successfully!</div>";
        }
    }
}

// =========================
// Initialize Search
// =========================
$search = "";

// Check if search term exists
if (isset($_GET['search']) && trim($_GET['search']) !== "") {
    $search = trim($_GET['search']);

    // =========================
    // Prepared statement for search
    // Search by user_id (partial match) or full_name
    // =========================
    $stmt = $conn->prepare("
        SELECT user_id, full_name, email, role, status 
        FROM users 
        WHERE user_id LIKE ? OR full_name LIKE ? 
        ORDER BY user_id DESC
    ");
    $like_search = "%$search%";
    $stmt->bind_param("ss", $like_search, $like_search);

} else {
    // =========================
    // Default: fetch all users
    // =========================
    $stmt = $conn->prepare("
        SELECT user_id, full_name, email, role, status 
        FROM users 
        ORDER BY user_id DESC
    ");
}

// =========================
// Execute query and get result
// =========================
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
/* =========================
   BODY & CONTAINER
========================= */
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    display: flex;
    justify-content: center;
    padding: 40px 20px;
    min-height: 100vh;
}
.container {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    width: 100%;
    max-width: 1000px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: fadeIn 0.8s ease;
}
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
}

/* =========================
   HEADINGS & BUTTONS
========================= */
h1 {
    text-align: center;
    margin-bottom: 25px;
    color: #023e8a;
}
.buttons-wrapper {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
    align-items: flex-start;
}
.add-btn {
    display: inline-block;
    padding: 10px 20px;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: 0.3s;
}
.add-btn:hover { 
    background: linear-gradient(90deg, #0096c7, #00b4d8); 
}
.right-buttons {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* =========================
   TABLE STYLING
========================= */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    opacity: 0;
    transform: translateY(30px);
    animation: tableFadeIn 1s ease forwards;
}
@keyframes tableFadeIn {
    to { opacity: 1; transform: translateY(0);}
}
table th, table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: center;
}
table th { background: #0077b6; color: white; }
table tr:hover { background: #f1f1f1; }

/* Role colors */
.role.admin { color: #6a0dad; font-weight: bold; }
.role.doctor { color: #006400; font-weight: bold; }
.role.patient { color: #0077b6; font-weight: bold; }

/* Action buttons */
.action-btn {
    padding: 6px 12px;
    border-radius: 6px;
    color: white;
    text-decoration: none;
    margin: 2px;
    display: inline-block;
    font-size: 14px;
}
.update-btn { background: #00b4d8; }
.update-btn:hover { background: #0096c7; }
.delete-btn { background: #e63946; }
.delete-btn:hover { background: #d62828; }

.message {
    text-align: center;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 15px;
    font-size: 16px;
}
.success { background: linear-gradient(90deg, #0077b6, #0096c7); color: #fff; }
.error { background: linear-gradient(90deg, #e63946, #f06543); color: #fff; }

select { padding: 5px 8px; border-radius: 6px; }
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
</style>
</head>
<body>

<div class="container">
    <h1>Manage User Accounts</h1>
    <?php echo $message; ?>

    <div class="buttons-wrapper">
        <a href="admin_dashboard.php" class="add-btn">⬅️ Go Back to Dashboard</a>
        <div class="right-buttons">
            <a href="add_patient.php" class="add-btn">➕ Add New Patient</a>
            <a href="add_admin.php" class="add-btn">➕ Add New Admin</a>
        </div>
    </div>

<!-- Search Form (below the back button) -->
<form method="GET" class="search-form" style="margin-top: 15px;">
    <input type="text" 
           name="search" 
           placeholder="Search by User ID, Name" 
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="search-btn">Search</button>
</form>

    <!-- =========================
         USERS TABLE
    ========================= -->
<table>
    <tr>
        <th>User ID</th>
        <th>Full Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>

    <?php if ($result && $result->num_rows > 0): ?>

        <!-- LOOP THROUGH EACH USER RECORD -->
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <!-- USER ID -->
                <td><?= htmlspecialchars($row['user_id']); ?></td>

                <!-- FULLNAME -->
                <td><?= htmlspecialchars($row['full_name']); ?></td>

                <!-- EMAIL -->
                <td><?= htmlspecialchars($row['email']); ?></td>

                <!-- UPDATE FORM FOR ROLE AND STATUS -->
                <form method="post">
                    <input type="hidden" name="user_id" value="<?= $row['user_id']; ?>">

                    <!-- ROLE SELECTION -->
                    <td>
                        <select name="role" required>
                            <option value="admin" <?= $row['role']=='admin'?'selected':''; ?>>Admin</option>
                            <option value="doctor" <?= $row['role']=='doctor'?'selected':''; ?>>Doctor</option>
                            <option value="patient" <?= $row['role']=='patient'?'selected':''; ?>>Patient</option>
                        </select>
                    </td>

                    <!-- STATUS SELECTION -->
                    <td>
                        <select name="status" required>
                            <option value="active" <?= $row['status']=='active'?'selected':''; ?>>Active</option>
                            <option value="inactive" <?= $row['status']=='inactive'?'selected':''; ?>>Inactive</option>
                        </select>
                    </td>

                    <!-- ACTION BUTTONS -->
                    <td>
                        <button type="submit" class="action-btn update-btn">Update</button>
                        <?php if($row['user_id'] != $_SESSION['user_id']): ?>
                            <a href="manage_users.php?delete_id=<?= $row['user_id']; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                        <?php endif; ?>
                    </td>
                </form>
            </tr>
        <?php endwhile; ?>

    <?php else: ?>

        <!-- SHOW MESSAGE IF NO USERS OR NO SEARCH RESULTS -->
        <tr>
            <td colspan="6" style="text-align:center; font-weight:bold;">

                <?php
                    if (!empty($search)) {
                        // RED MESSAGE FOR NO SEARCH RESULTS
                        echo '<span style="color:#e63946;">No search results found for "<strong>' 
                             . htmlspecialchars($search) 
                             . '</strong>"</span>';
                    } else {
                        // BLUE MESSAGE FOR NO USERS FOUND
                        echo '<span style="color:#1d4ed8;">No users found.</span>';
                    }
                ?>

            </td>
        </tr>

    <?php endif; ?>
</table>
</div>
<?php $conn->close(); ?>
</body>
</html>
