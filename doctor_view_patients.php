<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ===== SESSION CHECK =====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    echo '<script>alert("Access denied."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];

// ===== FIND DOCTOR ID =====
$doctorQuery = $conn->query("SELECT doctor_id FROM doctors WHERE user_id = $user_id");
if ($doctorQuery->num_rows == 0) {
    echo '<script>alert("Doctor profile not found."); window.location.href="login.php";</script>';
    exit;
}
$doctor = $doctorQuery->fetch_assoc();
$doctor_id = $doctor['doctor_id'];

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
// ===== FETCH PATIENTS ASSOCIATED WITH THIS DOCTOR =====
// Base query for this doctor
$query = "SELECT DISTINCT
            u.user_id,
            u.full_name,
            u.dob,
            u.phone,
            u.email,
            u.address,
            u.profile_pic
          FROM appointments a
          INNER JOIN users u ON a.user_id = u.user_id
          WHERE a.doctor_id = ?";

// If search is present, add WHERE conditions
if (!empty($search)) {
    $query .= " AND (u.user_id LIKE ? OR u.full_name LIKE ?)";
}

$query .= " ORDER BY u.full_name DESC";

// Prepare statement
$stmt = $conn->prepare($query);

if (!empty($search)) {
    $like_search = "%$search%";
    $stmt->bind_param("iss", $doctor_id, $like_search, $like_search);
} else {
    $stmt->bind_param("i", $doctor_id);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Patients | Doctor</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* ===================== BODY STYLING ===================== */
body {
    font-family: 'Roboto', sans-serif;               /* Use Roboto font */
    background: linear-gradient(90deg, #0077b6, #0096c7); /* Gradient background */
    padding: 20px;                                   /* Page padding */
    display: flex;                                   /* Flex layout to center container */
    justify-content: center;                         /* Center horizontally */
}

/* ===================== MAIN CONTAINER ===================== */
.container {
    max-width: 1300px;                               /* Max width of content */
    width: 100%;                                     /* Full width up to max-width */
    background: #fff;                                /* White background */
    padding: 25px;                                   /* Inner padding */
    border-radius: 15px;                             /* Rounded corners */
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);        /* Drop shadow for 3D effect */
}

/* ===================== PAGE TITLE ===================== */
h1 {
    text-align: center;                              /* Center heading */
    margin-bottom: 20px;                             /* Space below heading */
    color: #023e8a;                                  /* Dark blue text */
}

/* ===================== BACK BUTTON ===================== */
.back-btn {
    display: inline-block;                           /* Inline button */
    margin-bottom: 15px;                             /* Space below button */
    padding: 10px 15px;                              /* Button padding */
    background: #0077b6;                             /* Blue background */
    color: #fff;                                     /* White text */
    text-decoration: none;                           /* Remove underline */
    border-radius: 5px;                              /* Rounded corners */
    transition: 0.3s;                                /* Smooth hover transition */
}

.back-btn:hover {
    background: #0096c7;                             /* Lighter blue on hover */
}
/* ===================== TABLE STYLING ===================== */
table {
    width: 100%;                                     /* Full width of container */
    border-collapse: collapse;                       /* Remove spacing between cells */
    margin-top: 10px;                                /* Space above table */
    opacity: 0;                                      /* Start hidden for fade-in animation */
    transform: translateY(20px);                     /* Initial downward offset */
    animation: tableFadeIn 0.8s ease forwards;      /* Fade-in and slide up */
}

/* ===================== TABLE ANIMATION ===================== */
@keyframes tableFadeIn {
    to { 
        opacity: 1;                                  /* Fade in to full opacity */
        transform: translateY(0);                    /* Move to final position */
    }
}

/* ===================== TABLE CELLS ===================== */
th, td {
    padding: 12px;                                   /* Cell padding */
    border-bottom: 1px solid #ddd;                  /* Light bottom border */
    text-align: center;                              /* Center text in cells */
    background: #fff;                                /* White background */
    transition: background 0.3s;                    /* Smooth hover transition */
}

/* TABLE HEADERS */
th {
    background: #0077b6;                             /* Blue header background */
    color: #fff;                                     /* White header text */
    font-weight: 500;                                /* Medium font weight */
}

/* ROW HOVER EFFECT */
tr:hover td {
    background: #f1f1f1;                             /* Light gray background on hover */
}

/* ===================== PROFILE PICTURE ===================== */
.profile-pic {
    width: 70px;                                     /* Fixed width */
    height: 70px;                                    /* Fixed height */
    border-radius: 50%;                               /* Circular image */
    object-fit: cover;                                /* Maintain aspect ratio, cover box */
    transition: transform 0.3s;                       /* Smooth scaling on hover */
}

.profile-pic:hover {
    transform: scale(1.5);                           /* Grow image when hovered */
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
</style>
</head>
<body>

<!-- ===================== MAIN CONTAINER ===================== -->
<div class="container">
    <h1>My Patients</h1>

    <!-- Back Button (on its own row) -->
    <a href="doctor_dashboard.php" class="back-btn">⬅️ Go Back to Dashboard</a>

    <!-- Search Form (below the back button) -->
    <form method="GET" class="search-form" style="margin-top: 15px;">
        <input type="text" name="search" placeholder="Search by User ID or Name..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="search-btn">Search</button>
    </form>

    <!-- PATIENTS TABLE -->
    <table id="patientsTable">
        <thead>
            <tr>
                <th>Profile</th>          <!-- Patient profile picture -->
                <th>Patient User ID</th>  <!-- Unique user ID -->
                <th>Full Name</th>        <!-- Patient's full name -->
                <th>DOB</th>              <!-- Date of birth -->
                <th>Phone</th>            <!-- Phone number -->
                <th>Email</th>            <!-- Email address -->
                <th>Address</th>          <!-- Residential address -->
            </tr>
        </thead>
        <tbody>
            <?php if($result && $result->num_rows > 0): ?>
                <!-- LOOP THROUGH EACH PATIENT RECORD -->
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <!-- PROFILE PICTURE -->
                        <td>
                            <img src="<?= htmlspecialchars($row['profile_pic']); ?>" 
                                 alt="Profile" class="profile-pic">
                        </td>
                        <!-- USER ID -->
                        <td><?= htmlspecialchars($row['user_id']); ?></td>
                        <!-- FULL NAME -->
                        <td><?= htmlspecialchars($row['full_name']); ?></td>
                        <!-- DATE OF BIRTH -->
                        <td><?= htmlspecialchars($row['dob']); ?></td>
                        <!-- PHONE -->
                        <td><?= htmlspecialchars($row['phone']); ?></td>
                        <!-- EMAIL -->
                        <td><?= htmlspecialchars($row['email']); ?></td>
                        <!-- ADDRESS -->
                        <td><?= htmlspecialchars($row['address']); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <!-- NO PATIENTS FOUND -->
                <tr>
                    <td colspan="7">No patients found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ===================== TABLE ANIMATION ===================== -->
<script>
window.addEventListener('DOMContentLoaded', () => {
    // Add 'show' class to trigger table fade-in animation
    document.getElementById('patientsTable').classList.add('show');
});
</script>

</body>
</html>

<?php
// CLOSE DATABASE CONNECTION
$conn->close();
?>

