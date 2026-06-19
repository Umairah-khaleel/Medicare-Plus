<?php
// ================================
// START SESSION & DB CONNECTION
// ================================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ================================
// ADMIN ACCESS CHECK
// ================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>
        alert("Access denied. Admins only.");
        window.location.href="login.php";
    </script>';
    exit;
}
// ================================
// Initialize Search
// ================================
$search = "";

// Check if search term exists
if (isset($_GET['search']) && trim($_GET['search']) !== "") {
    $search = trim($_GET['search']);

    // ================================
    // Prepare statement for search
    // Search by appointment_id, patient_user_id, doctor_id, patient_name, doctor_name, appointment_type
    // ================================
    $stmt = $conn->prepare("
        SELECT 
            a.appointment_id, 
            u.user_id AS patient_user_id, 
            u.full_name AS patient_name, 
            d.doctor_id, 
            d.name AS doctor_name, 
            a.appointment_type, 
            a.appointment_date, 
            a.appointment_time, 
            a.status, 
            a.created_at, 
            a.updated_at
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.user_id
        LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
        WHERE a.appointment_id LIKE ? 
           OR u.user_id LIKE ? 
           OR d.doctor_id LIKE ? 
           OR u.full_name LIKE ? 
           OR d.name LIKE ? 
           OR a.appointment_type LIKE ?
        ORDER BY a.appointment_date DESC, a.appointment_time ASC
    ");
    $like_search = "%$search%";
    $stmt->bind_param("ssssss", $like_search, $like_search, $like_search, $like_search, $like_search, $like_search);

} else {
    // ================================
    // Default: fetch all appointments
    // ================================
    $stmt = $conn->prepare("
        SELECT 
            a.appointment_id, 
            u.user_id AS patient_user_id, 
            u.full_name AS patient_name, 
            d.doctor_id, 
            d.name AS doctor_name, 
            a.appointment_type, 
            a.appointment_date, 
            a.appointment_time, 
            a.status, 
            a.created_at, 
            a.updated_at
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.user_id
        LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
        ORDER BY a.appointment_date DESC, a.appointment_time ASC
    ");
}
// ================================
// Execute statement and get result
// ================================
$stmt->execute();
$result = $stmt->get_result();

// =======================
// SPECIALITY COLORS
// =======================
$speciality_colors = [
    'cardiology'                  => '#660000',
    'pediatrics'                  => '#ffb703',
    'radiology'                   => '#8ac926',
    'dermatology'                 => '#f77f00',
    'dental'                      => '#264653',
    'psychiatry'                  => '#2a9d8f',
    'neurology'                   => '#6a4c93',
    'emergency medicine'          => '#D32F2F',
    'general surgery'             => '#1e3d59',
    'orthopedics'                 => '#1abc9c',
    'obstetrics & gynecology (obgyn)' => '#4da6ff',
    'internal medicine'           => '#8B4513',
];

// =======================
// STATUS COLORS
// =======================
$status_colors = [
    'pending'   => '#f4a261',
    'confirmed' => '#28a745',
    'cancelled' => '#dc3545',
    'completed' => '#6a0dad'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Appointments | Admin</title>

<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
/* =========================
   BODY & CONTAINER STYLING
   ========================= */
body {
    font-family: 'Roboto', sans-serif;                  /* Set main font */
    background: linear-gradient(90deg, #0077b6, #0096c7); /* Gradient background */
    padding: 20px;                                      /* Page padding */
    display: flex;                                      /* Flex for centering container */
    justify-content: center;                             /* Center horizontally */
}

.container {
    max-width: 1300px;                                  /* Maximum width of content */
    width: 100%;                                        /* Full width for smaller screens */
    background: #fff;                                   /* White background */
    padding: 25px;                                      /* Inner padding */
    border-radius: 15px;                                /* Rounded corners */
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);           /* Shadow for depth */
    position: relative;                                  /* Position relative for internal elements */
}

h1 {
    text-align: center;                                 /* Center heading text */
    margin-bottom: 20px;                                /* Space below heading */
    color: #023e8a;                                     /* Dark blue text color */
}

/* =========================
   TOP BUTTONS STYLING
   ========================= */
.top-buttons {
    display: flex;                                      /* Flexbox layout */
    justify-content: space-between;                     /* Space between buttons */
    margin-bottom: 15px;                                /* Space below buttons */
}

.top-buttons a {
    padding: 10px 15px;                                 /* Inner padding */
    color: #fff;                                        /* White text */
    text-decoration: none;                              /* Remove underline */
    border-radius: 5px;                                 /* Rounded corners */
    transition: 0.3s;                                   /* Smooth hover effect */
}

/* BACK BUTTON */
.back-btn {
    background: #0077b6;                                /* Base background color */
}

.back-btn:hover {
    background: #0096c7;                                /* Hover background color */
}

/* UPDATE STATUS BUTTON */
.update-status-btn {
    background: #0096c7;                                /* Base background color */
}

.update-status-btn:hover {
    background: #0077b6;                                /* Hover background color */
}

/* =========================
   TABLE STYLING
   ========================= */
table {
    width: 100%;                                        /* Full width table */
    border-collapse: collapse;                          /* Remove double borders */
    margin-top: 10px;                                   /* Space above table */
    opacity: 0;                                         /* Start hidden for fade-in */
    transform: translateY(20px);                        /* Start slightly down */
    animation: tableFadeIn 0.8s ease forwards;         /* Fade-in animation */
}

@keyframes tableFadeIn {
    to {
        opacity: 1;                                     /* Fade in to fully visible */
        transform: translateY(0);                       /* Move to original position */
    }
}

th, td {
    padding: 12px;                                      /* Cell padding */
    border-bottom: 1px solid #ddd;                      /* Bottom border */
    text-align: center;                                 /* Center text in cells */
    background: #fff;                                   /* White background for cells */
    transition: background 0.3s;                        /* Smooth background change on hover */
}

th {
    background: #0077b6;                                /* Table header color */
    color: #fff;                                        /* White text */
    font-weight: 500;                                   /* Medium font weight */
}

tr:hover td {
    background: #f1f1f1;                                /* Light grey on row hover */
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

<div class="container">
    <h1>All Appointments</h1>

    <!-- Top buttons -->
    <div class="top-buttons">
        <a class="back-btn" href="admin_dashboard.php">⬅️ Back to Dashboard</a>
        <a class="update-status-btn" href="manage_appointments.php">Update Status</a>
    </div>
    <!-- Search Form -->
    <form method="GET" class="search-form" style="margin-top: 15px;">
       <input type="text" 
           name="search" 
           placeholder="Search by Appointment ID, Appointment Type, Patient Name, Patient User ID, Doctor Name or Doctor ID" 
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="search-btn">Search</button>
    </form>

<!-- ================================
     Appointments Table
================================ -->
<table>
    <thead>
        <tr>
            <th>Appointment ID</th>
            <th>Patient User ID</th>
            <th>Patient Name</th>
            <th>Doctor ID</th>
            <th>Doctor Name</th>
            <th>Type</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>Created At</th>
            <th>Updated At</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['appointment_id']); ?></td>
                    <td><?= htmlspecialchars($row['patient_user_id'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['patient_name'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['doctor_id'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['doctor_name'] ?? 'Unknown'); ?></td>
            <?php
            // Ensure all keys are lowercase
            $speciality_colors = array_change_key_case($speciality_colors, CASE_LOWER);
            ?>
                    <td style="color: <?= $speciality_colors[strtolower($row['appointment_type'])] ?? '#000'; ?>; font-weight:600;">
                       <?= htmlspecialchars($row['appointment_type']); ?>
                    </td>
                    <td><?= htmlspecialchars($row['appointment_date']); ?></td>
                    <td><?= htmlspecialchars($row['appointment_time']); ?></td>
            <?php
            // Ensure all keys are lowercase
            $status_colors = array_change_key_case($status_colors, CASE_LOWER);
             ?>
                   <td style="color: <?= $status_colors[strtolower($row['status'])] ?? '#000'; ?>; font-weight:600;">
                        <?= htmlspecialchars($row['status']); ?>
                   </td>

                    <td><?= htmlspecialchars($row['created_at']); ?></td>
                    <td><?= htmlspecialchars($row['updated_at'] ?? '—'); ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <!-- ================================
                 No Appointments / No Search Results
            ================================= -->
            <tr>
                <td colspan="11" style="text-align:center; font-weight:bold;">
                    <?php
                        if (!empty($search)) {
                            // RED message if search yields nothing
                            echo '<span style="color:#e63946;">No search results found for "<strong>' . htmlspecialchars($search) . '</strong>"</span>';
                        } else {
                            // BLUE message if there are no appointments at all
                            echo '<span style="color:#1d4ed8;">No appointments found.</span>';
                        }
                    ?>
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<!-- =========================
     TABLE ANIMATION SCRIPT
     ========================= -->
<script>
window.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('appointmentsTable');
    table.classList.add('show'); // Trigger fade-in animation
});
</script>

</body>
</html>

<?php
// Close database connection
$conn->close();
?>
