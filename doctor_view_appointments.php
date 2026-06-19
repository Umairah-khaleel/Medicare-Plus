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
$username = $_SESSION['username'];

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

if (isset($_GET['search']) && trim($_GET['search']) !== "") {
    $search = trim($_GET['search']);
}

// ===== FETCH APPOINTMENTS FOR THIS DOCTOR =====
$query = "SELECT 
            a.appointment_id,
            u.user_id AS patient_user_id,
            u.full_name AS patient_name,
            u.dob AS patient_dob,
            u.phone AS patient_phone,
            u.profile_pic AS patient_pic,
            a.appointment_type,
            a.appointment_date,
            a.appointment_time,
            a.status AS appointment_status,
            a.created_at,
            a.updated_at
          FROM appointments a
          LEFT JOIN users u ON a.user_id = u.user_id
          WHERE a.doctor_id = ?";   // <-- FIXED, no ORDER BY here

$params = [$doctor_id];
$types = "i";

// Add search condition
if (!empty($search)) {
    $query .= " AND (
                    u.full_name LIKE ? OR
                    u.user_id LIKE ? OR
                    a.status LIKE ? OR
                    a.appointment_time LIKE ? OR
                    a.appointment_date LIKE ?
                )";

    $like_search = "%$search%";

    $params = array_merge($params, [
        $like_search,
        $like_search,
        $like_search,
        $like_search,
        $like_search
    ]);

    $types .= "sssss";
}

// ADD ORDER BY ONLY ONCE
$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

// Prepare
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Prepare failed: " . $conn->error . "<br><br>Query:<br>$query");
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Appointments | Doctor</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* ===================== BODY & GLOBAL STYLING ===================== */
body {
    font-family: 'Roboto', sans-serif; /* Use Roboto font for clean modern look */
    background: linear-gradient(90deg, #0077b6, #0096c7); /* Blue gradient background */
    padding: 20px; /* Space around content */
    display: flex; /* Use flexbox to center container */
    justify-content: center; /* Center container horizontally */
}

/* ===================== MAIN CONTAINER ===================== */
.container {
    max-width: 1300px; /* Maximum width for large screens */
    width: 100%; /* Full width on smaller screens */
    background: #fff; /* White background for contrast */
    padding: 25px; /* Inner padding */
    border-radius: 15px; /* Rounded corners */
    box-shadow: 0 15px 40px rgba(0,0,0,0.3); /* Drop shadow for depth */
}

/* ===================== HEADING ===================== */
h1 {
    text-align: center; /* Center heading text */
    margin-bottom: 20px; /* Space below heading */
    color: #023e8a; /* Dark blue text color */
}

/* ===================== BACK BUTTON ===================== */
.back-btn {
    display: inline-block; /* Allows padding and margin */
    margin-bottom: 15px; /* Space below button */
    padding: 10px 15px; /* Button padding */
    background: #0077b6; /* Blue background */
    color: #fff; /* White text */
    text-decoration: none; /* Remove underline */
    border-radius: 5px; /* Rounded corners */
    transition: 0.3s; /* Smooth hover effect */
}

.back-btn:hover {
    background: #0096c7; /* Lighter blue on hover */
}

/* ===================== TABLE STYLING ===================== */
table {
    width: 100%; /* Full width table */
    border-collapse: collapse; /* Remove gaps between cells */
    margin-top: 10px; /* Space above table */
    opacity: 0; /* Start invisible for animation */
    transform: translateY(20px); /* Start slightly lower */
    animation: tableFadeIn 0.8s ease forwards; /* Fade in animation */
}

/* ===================== TABLE ANIMATION ===================== */
@keyframes tableFadeIn {
    to { 
        opacity: 1; /* Fade in to visible */
        transform: translateY(0); /* Move to original position */
    }
}

/* ===================== TABLE CELLS ===================== */
th, td {
    padding: 12px; /* Space inside cells */
    border-bottom: 1px solid #ddd; /* Light grey border at bottom */
    text-align: center; /* Center text */
    background: #fff; /* White background for cells */
    transition: background 0.3s; /* Smooth hover background transition */
}

/* ===================== TABLE HEADERS ===================== */
th {
    background: #0077b6; /* Blue background for header */
    color: #fff; /* White text */
    font-weight: 500; /* Slightly bold */
}

/* ===================== ROW HOVER EFFECT ===================== */
tr:hover td {
    background: #f1f1f1; /* Light grey when hovering over row */
}

/* ===================== PROFILE PICTURE ===================== */
.profile-pic {
    width: 70px; /* Fixed width */
    height: 70px; /* Fixed height */
    border-radius: 50%; /* Circle shape */
    object-fit: cover; /* Ensure image covers container */
    transition: transform 0.3s; /* Smooth hover scaling */
}

.profile-pic:hover {
    transform: scale(1.5); /* Enlarge image on hover */
}

/* ===================== APPOINTMENT STATUS COLORS ===================== */
.status-completed {
    color: darkgreen; /* Green for completed */
    font-weight: bold;
}

.status-confirmed {
    color: lightgreen; /* Light green for confirmed */
    font-weight: bold;
}

.status-pending {
    color: darkorange; /* Orange for pending */
    font-weight: bold;
}

.status-cancelled {
    color: red; /* Red for cancelled */
    font-weight: bold;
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

    <!-- BACK BUTTON -->
    <!-- Navigates the doctor back to their dashboard -->
    <a href="doctor_dashboard.php" class="back-btn">⬅️ Back to Dashboard</a>

    <!-- PAGE TITLE -->
    <h1>My Appointments</h1>

<!-- Search Form -->
<form method="GET" class="search-form" style="margin-top: 15px;">
    <input type="text" 
           name="search" 
           placeholder="Search by User ID, Name, Date, Time or Status..." 
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="search-btn">Search</button>
</form>


    <!-- ===================== APPOINTMENTS TABLE ===================== -->
    <table id="appointmentsTable">
        <thead>
            <tr>
                <!-- Table headers for patient and appointment info -->
                <th>Profile</th>
                <th>Patient User ID</th>
                <th>Patient Name</th>
                <th>DOB</th>
                <th>Phone</th>
                <th>Appointment Type</th>
                <th>Appointment Date</th>
                <th>Appointment Time</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Updated At</th>
            </tr>
        </thead>

        <tbody>
            <?php if($result && $result->num_rows > 0): ?>
                <!-- Loop through each appointment row -->
                <?php while($row = $result->fetch_assoc()): ?>
                    <?php
                        // Determine status class for coloring (completed, confirmed, pending, cancelled)
                        $statusClass = '';
                        switch(strtolower($row['appointment_status'])) {
                            case 'completed': $statusClass = 'status-completed'; break;
                            case 'confirmed': $statusClass = 'status-confirmed'; break;
                            case 'pending': $statusClass = 'status-pending'; break;
                            case 'cancelled': $statusClass = 'status-cancelled'; break;
                        }
                    ?>
                    <tr>
                        <!-- Patient profile picture -->
                        <td><img src="<?= htmlspecialchars($row['patient_pic']); ?>" alt="Profile" class="profile-pic"></td>

                        <!-- Patient details -->
                        <td><?= htmlspecialchars($row['patient_user_id']); ?></td>
                        <td><?= htmlspecialchars($row['patient_name']); ?></td>
                        <td><?= htmlspecialchars($row['patient_dob']); ?></td>
                        <td><?= htmlspecialchars($row['patient_phone']); ?></td>

                        <!-- Appointment details -->
                        <td><?= htmlspecialchars($row['appointment_type']); ?></td>
                        <td><?= htmlspecialchars($row['appointment_date']); ?></td>
                        <td><?= htmlspecialchars($row['appointment_time']); ?></td>

                        <!-- Appointment status with color coding -->
                        <td class="<?= $statusClass ?>"><?= htmlspecialchars($row['appointment_status']); ?></td>

                        <!-- Timestamps -->
                        <td><?= htmlspecialchars($row['created_at']); ?></td>
                        <td><?= htmlspecialchars($row['updated_at'] ?? '—'); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <!-- Show this row if no appointments exist -->
                <tr>
                    <td colspan="11">No appointments found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ===================== TABLE ANIMATION SCRIPT ===================== -->
<script>
window.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('appointmentsTable');
    // Add 'show' class to trigger CSS animation (fade-in)
    table.classList.add('show');
});
</script>

</body>
</html>

<?php
// Close database connection
$conn->close();
?>
