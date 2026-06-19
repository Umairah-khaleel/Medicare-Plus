<?php
session_start();
include('includes/dbconnect.php');

/* ============================================================
   SESSION VALIDATION — ONLY ADMINS CAN ACCESS THIS PAGE
============================================================ */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

/* ============================================================
   HANDLE SEARCH
============================================================ */
$search = '';
$search_sql = '';
$params = [];

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = trim($_GET['search']);
    $search_sql = "WHERE (u.user_id LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?) AND u.role = 'patient'";
    $like_search = "%$search%";

    $stmt = $conn->prepare("
        SELECT u.user_id, u.full_name, u.email, u.phone, u.dob, u.address, u.status, u.profile_pic
        FROM users u
        $search_sql
        AND u.role = 'patient'
        ORDER BY u.user_id DESC
    ");
    $stmt->bind_param("sss", $like_search, $like_search, $like_search);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT u.user_id, u.full_name, u.email, u.phone, u.dob, u.address, u.status, u.profile_pic
        FROM users u
        WHERE u.role = 'patient'
        ORDER BY u.user_id DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Registered Patients | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>

/* ============================================================
   BASE PAGE STYLING
============================================================ */
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    display: flex;
    justify-content: center;
    padding: 40px 20px;
    min-height: 100vh;
}

/* Main container box */
.container {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    width: 100%;
    max-width: 1200px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: fadeIn 0.8s ease;
}

/* Fade animation */
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to   {opacity: 1; transform: translateY(0);}
}

/* Page heading */
h1 {
    text-align: center;
    margin-bottom: 25px;
    color: #023e8a;
}

/* ============================================================
   TABLE STYLING
============================================================ */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    opacity: 0;
    transform: translateY(30px);
    animation: tableFadeIn 1s ease forwards;
}

/* Table fade animation */
@keyframes tableFadeIn {
    to { opacity: 1; transform: translateY(0); }
}

/* Table cells */
table th, table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: center;
}

/* Table header */
table th {
    background: #0077b6;
    color: white;
}

/* Row hover effect */
table tr:hover {
    background: #f1f1f1;
}

/* ============================================================
   PROFILE PICTURE
============================================================ */
.profile-pic {
    width: 70px;
    height: 70px;
    border-radius: 50%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.profile-pic:hover {
    transform: scale(1.5);
}

/* ============================================================
   BACK BUTTON
============================================================ */
.back-link { margin-top: 20px; }

.btn-back {
    display: inline-block;
    padding: 8px 16px;
    background: #0077b6;
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: background 0.3s ease;
}

.btn-back:hover {
    background: #005f87;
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

/* ============================================================
   RESPONSIVE DESIGN
============================================================ */
@media screen and (max-width: 1024px) {
    table th, table td { font-size: 14px; padding: 10px; }
}

@media screen and (max-width: 768px) {
    .container { padding: 20px; }
    table th, table td { font-size: 12px; padding: 8px; }
}

</style>
</head>
<body>

<div class="container">

    <!-- PAGE HEADING -->
    <h1>All Registered Patients</h1>

    <!-- BACK BUTTON -->
    <div class="back-link">
        <a href="admin_dashboard.php" class="btn-back">⬅️ Back to Dashboard</a>
    </div>
    <!-- Search Form -->
    <form method="GET" class="search-form" style="margin-top: 15px;">
       <input type="text" 
           name="search" 
           placeholder="Search by User ID, Name or Email..." 
           value="<?php echo htmlspecialchars($search); ?>">
       <button type="submit" class="search-btn">Search</button>
    </form>

<!-- PATIENTS TABLE -->
<table>
    <tr>
        <th>Profile</th>
        <th>User ID</th>
        <th>Full Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>DOB</th>
        <th>Address</th>
        <th>Status</th>
    </tr>

    <?php if ($result && $result->num_rows > 0): ?>

        <!-- LOOP THROUGH EACH PATIENT RECORD -->
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>

                <!-- PROFILE PICTURE -->
                <td>
                    <?php if (!empty($row['profile_pic'])): ?>
                        <img src="<?= htmlspecialchars($row['profile_pic']); ?>" class="profile-pic">
                    <?php else: ?>
                        <span style="color:#999;">No Image</span>
                    <?php endif; ?>
                </td>

                <!-- USER INFORMATION -->
                <td><?= htmlspecialchars($row['user_id']); ?></td>
                <td><?= htmlspecialchars($row['full_name']); ?></td>
                <td><?= htmlspecialchars($row['email']); ?></td>
                <td><?= htmlspecialchars($row['phone']); ?></td>
                <td><?= htmlspecialchars($row['dob']); ?></td>
                <td><?= htmlspecialchars($row['address']); ?></td>

                <!-- ACCOUNT STATUS -->
                <td>
                    <?php if ($row['status'] == 'active'): ?>
                        <span style="color:green; font-weight:600;">Active</span>
                    <?php else: ?>
                        <span style="color:red; font-weight:600;">Inactive</span>
                    <?php endif; ?>
                </td>

            </tr>
        <?php endwhile; ?>

    <?php else: ?>

        <!-- SHOW MESSAGE IF NO PATIENTS OR NO SEARCH RESULTS -->
        <tr>
            <td colspan="8" style="text-align:center; font-weight:bold;">

                <?php
                    if (!empty($search)) {
                        // RED MESSAGE FOR NO SEARCH RESULTS
                        echo '<span style="color:#e63946;">No search results found for "<strong>' 
                             . htmlspecialchars($search) 
                             . '</strong>"</span>';
                    } else {
                        // BLUE MESSAGE FOR NO PATIENTS ASSIGNED
                        echo '<span style="color:#1d4ed8;">No patients assigned yet.</span>';
                    }
                ?>

            </td>
        </tr>

    <?php endif; ?>
</table>
</div>

</body>
</html>

<?php $conn->close(); ?>
