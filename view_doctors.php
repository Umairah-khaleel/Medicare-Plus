<?php
session_start();
include('includes/dbconnect.php');

/* ============================================================
   SESSION VALIDATION — ALLOW ONLY ADMIN USERS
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

if (isset($_GET['search']) && trim($_GET['search']) !== '') {
    $search = trim($_GET['search']);
    // Use prepared statements for safety
    $search_sql = "WHERE d.doctor_id LIKE ? OR d.name LIKE ? OR da.day_of_week LIKE ?";
    $like_search = "%$search%";
    $stmt = $conn->prepare("
        SELECT d.doctor_id, d.user_id, d.name, d.speciality, d.qualification, 
               d.hospital_name, d.experience, u.profile_pic
        FROM doctors d
        LEFT JOIN users u ON d.user_id = u.user_id
        LEFT JOIN doctor_availability da ON d.doctor_id = da.doctor_id
        $search_sql
        GROUP BY d.doctor_id
        ORDER BY d.doctor_id DESC
    ");
    $stmt->bind_param("sss", $like_search, $like_search, $like_search);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT d.doctor_id, d.user_id, d.name, d.speciality, d.qualification, 
               d.hospital_name, d.experience, u.profile_pic
        FROM doctors d
        LEFT JOIN users u ON d.user_id = u.user_id
        ORDER BY d.doctor_id DESC
    ");
}

/* ============================================================
   SPECIALITY COLOR TAGS
============================================================ */
$speciality_colors = [
    'cardiology specialist'                => '#660000',
    'senior cardiologist'                  => '#660000',
    'consultant pediatrician'              => '#ffb703',
    'senior radiologist'                   => '#8ac926',
    'consultant dermatologist'             => '#f77f00',
    'dental specialist'                    => '#264653',
    'mental health specialist'             => '#2a9d8f',
    'brain & nerve specialist'             => '#6a4c93',
    'emergency medicine specialist'        => '#D32F2F',
    'specialist general surgeon'           => '#1e3d59',
    'orthopedic & trauma surgeon'          => '#1abc9c',
    'specialist in obstetrics & gynecology'=> '#4da6ff',
    'specialist in internal medicine'      => '#8B4513',
    'consultant physician'                 => '#8B4513',
];

/* ============================================================
   DAY COLOR TAGS
============================================================ */
$day_colors = [
    'Monday'    => '#FF69B4',
    'Tuesday'   => '#FFC107',
    'Wednesday' => '#7CFC00',
    'Thursday'  => '#00BFFF',
    'Friday'    => '#FF6347',
    'Saturday'  => '#BA55D3',
    'Sunday'    => '#FF8C00',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>All Registered Doctors | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>

/* ============================================================
   PAGE BASE STYLING
============================================================ */
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    display: flex;
    justify-content: center;
    padding: 40px 20px;
    min-height: 100vh;
}

/* Main Container */
.container {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    width: 100%;
    max-width: 1200px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: fadeIn 0.8s ease;
}

/* Fade-in animation */
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to   {opacity: 1; transform: translateY(0);}
}

/* Page Heading */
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
    vertical-align: middle;
}

/* Table heading row */
table th {
    background: #0077b6;
    color: white;
}

/* Row hover */
table tr:hover {
    background: #f1f1f1;
}

/* ============================================================
   PROFILE IMAGE STYLING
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
.back-link { margin-bottom: 15px; }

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

/* ============================================================
   CONSULTANT HOURS COLUMN
============================================================ */
.availability {
    display: flex;
    flex-direction: column;
    gap: 4px;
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
   RESPONSIVE BREAKPOINTS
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

    <!-- PAGE TITLE -->
    <h1>All Registered Doctors</h1>

    <!-- BACK BUTTON -->
    <div class="back-link">
        <a href="admin_dashboard.php" class="btn-back">⬅️ Back to Dashboard</a>
    </div>

    <!-- SEARCH FORM -->
    <form method="GET" class="search-form">
       <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by Doctor ID, Name or Day">
       <button type="submit">Search</button>
    </form>
   
<!-- DOCTORS TABLE -->
<table>
    <tr>
        <th>Profile</th>
        <th>User ID</th>
        <th>Doctor ID</th>
        <th>Name</th>
        <th>Speciality</th>
        <th>Qualification</th>
        <th>Hospital</th>
        <th>Experience (Years)</th>
        <th>Consultant Hours</th>
    </tr>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>

            <?php
                // Convert speciality to lowercase for matching
                $speciality_key = strtolower(trim($row['speciality']));

                // Pick the correct color or default black
                $color = $speciality_colors[$speciality_key] ?? '#000';

                /* Fetch availability for this doctor */
                $avail_result = $conn->query("
                    SELECT day_of_week, start_time, end_time
                    FROM doctor_availability
                    WHERE doctor_id = {$row['doctor_id']}
                    ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')
                ");

                $avail_data = [];
                while ($a = $avail_result->fetch_assoc()) {
                    $avail_data[] = $a;
                }
            ?>

            <!-- TABLE ROW -->
            <tr>

                <!-- PROFILE IMAGE -->
                <td>
                    <?php if (!empty($row['profile_pic'])): ?>
                        <img src="<?= htmlspecialchars($row['profile_pic']) ?>" class="profile-pic">
                    <?php else: ?>
                        <span style="color:#999;">No Image</span>
                    <?php endif; ?>
                </td>

                <!-- USER ID -->
                <td>
                    <?= !empty($row['user_id']) ? htmlspecialchars($row['user_id']) : '<span style="color:#999;">N/A</span>' ?>
                </td>

                <!-- DOCTOR INFO -->
                <td><?= htmlspecialchars($row['doctor_id']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>

                <!-- SPECIALITY WITH COLOR -->
                <td style="color: <?= $color ?>; font-weight:600;">
                    <?= htmlspecialchars($row['speciality']) ?>
                </td>

                <td><?= htmlspecialchars($row['qualification']) ?></td>
                <td><?= htmlspecialchars($row['hospital_name']) ?></td>
                <td><?= htmlspecialchars($row['experience']) ?></td>

                <!-- AVAILABILITY COLUMN -->
                <td class="availability">
                    <?php
                        if (!empty($avail_data)) {

                            // Special highlight for Dr. Amal Perera
                            if ($row['name'] === "Dr. Amal Perera") {
                                echo '<span style="color:red; font-weight:600;">On-call: 24/7</span><br>';
                            }

                            // Display schedule
                            foreach ($avail_data as $a) {
                                $day = $a['day_of_week'];
                                $day_color = $day_colors[$day] ?? '#000';

                                echo '<span style="color:' . $day_color . ';">' .
                                        htmlspecialchars($day) . ': ' .
                                        date("g:i A", strtotime($a['start_time'])) . ' – ' .
                                        date("g:i A", strtotime($a['end_time'])) .
                                     '</span><br>';
                            }

                        } else {
                            echo '<span style="color:#999;">No availability set</span>';
                        }
                    ?>
                </td>

            </tr>

        <?php endwhile; ?>

    <?php else: ?>
        <!-- SHOW THIS ROW IF NO RESULTS FOUND -->
        <tr>
            <td colspan="9" style="text-align:center; color:#e63946; font-weight:bold;">
                No doctors found.
            </td>
        </tr>
    <?php endif; ?>

</table>
</div>
</body>
</html>
<?php
// Close database connection
$conn->close();
?>