<?php
session_start();
include('includes/dbconnect.php');

// =======================
// SESSION CHECK: Admin only
// =======================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// =======================
// Initialize message
// =======================
$message = "";

// =======================
// DELETE DOCTOR
// =======================
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = ?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        $message = "<div class='message success'>Doctor deleted successfully!</div>";
    } else {
        $message = "<div class='message error'>Error deleting doctor. Please try again.</div>";
    }

    $stmt->close();
}

// =======================
// SEARCH DOCTORS
// =======================
$search = "";
if (isset($_GET['search']) && trim($_GET['search']) !== "") {
    $search = trim($_GET['search']);
    $like_search = "%$search%";

    $stmt = $conn->prepare("
        SELECT d.doctor_id, d.user_id, d.name, d.speciality, d.qualification, d.hospital_name, d.experience, u.profile_pic
        FROM doctors d
        LEFT JOIN users u ON d.user_id = u.user_id
        WHERE d.doctor_id LIKE ? OR d.name LIKE ? OR d.speciality LIKE ? OR d.hospital_name LIKE ?
        ORDER BY d.doctor_id DESC
    ");
    $stmt->bind_param("ssss", $like_search, $like_search, $like_search, $like_search);
} else {
    $stmt = $conn->prepare("
        SELECT d.doctor_id, d.user_id, d.name, d.speciality, d.qualification, d.hospital_name, d.experience, u.profile_pic
        FROM doctors d
        LEFT JOIN users u ON d.user_id = u.user_id
        ORDER BY d.doctor_id DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();

// =======================
// SPECIALITY COLORS
// =======================
$speciality_colors = [
    'cardiology specialist'         => '#660000',
    'senior cardiologist'           => '#660000',
    'consultant pediatrician'       => '#ffb703',
    'senior radiologist'            => '#8ac926',
    'consultant dermatologist'      => '#f77f00',
    'dental specialist'             => '#264653',
    'mental health specialist'      => '#2a9d8f',
    'brain & nerve specialist'      => '#6a4c93',
    'emergency medicine specialist' => '#D32F2F',
    'specialist general surgeon'    => '#1e3d59',
    'orthopedic & trauma surgeon'   => '#1abc9c',  
    'specialist in obstetrics & gynecology' => '#4da6ff',
    'specialist in internal medicine'       => '#8B4513',
    'consultant physician'                    => '#8B4513',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Doctors | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* =======================
   General Styles
======================= */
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
    max-width: 1200px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: fadeIn 0.8s ease;
}

@keyframes fadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
}

h1 {
    text-align: center;
    margin-bottom: 25px;
    color: #023e8a;
}

/* Buttons */
.buttons-wrapper {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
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

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    opacity: 0;
    transform: translateY(30px);
    animation: tableFadeIn 1s ease forwards;
}

@keyframes tableFadeIn {
    to { opacity: 1; transform: translateY(0); }
}

table th, table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: center;
}

table th {
    background: #0077b6;
    color: white;
}

table tr:hover {
    background: #f1f1f1;
}

/* Profile image */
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

/* Action buttons */
.action-btn {
    padding: 6px 12px;
    border-radius: 6px;
    color: white;
    text-decoration: none;
    margin: 0 3px;
    display: inline-block;
}
.edit { background: #00b4d8; }
.edit:hover { background: #0096c7; }
.delete { background: #e63946; }
.delete:hover { background: #d62828; }

/* Messages */
.message {
    text-align: center;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 15px;
    font-size: 16px;
}
.success { background: linear-gradient(90deg, #0077b6, #0096c7); color: #fff; }
.error { background: linear-gradient(90deg, #e63946, #f06543); color: #fff; }

/* Responsive */
@media screen and (max-width: 1024px) {
    table th, table td { font-size: 14px; padding: 10px; }
}
@media screen and (max-width: 768px) {
    .container { padding: 20px; }
    table th, table td { font-size: 12px; padding: 8px; }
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
    <h1>Manage Doctors</h1>
    <?= $message ?>

    <div class="buttons-wrapper">
        <a href="admin_dashboard.php" class="add-btn">⬅️ Go Back to Dashboard</a>
        <a href="add_doctor.php" class="add-btn">➕ Add New Doctor</a>
    </div>
<!-- Search Form (below the back button) -->
<form method="GET" class="search-form" style="margin-top: 15px;">
    <input type="text" 
           name="search" 
           placeholder="Search by Doctor ID, Name, Speciality or Hospital Name" 
           value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="search-btn">Search</button>
</form>

<!-- Table of doctors -->
<table>
    <tr>
        <th>Profile</th> 
        <th>Doctor ID</th>
        <th>User ID</th>
        <th>Name</th>
        <th>Speciality</th>
        <th>Qualification</th>
        <th>Hospital</th>
        <th>Experience (years)</th>
        <th>Actions</th>
    </tr>

    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): 
            // Robust speciality color handling
            $spec = strtolower(trim($row['speciality']));
            $spec = preg_replace('/\s+/', ' ', $spec);
            $color = $speciality_colors[$spec] ?? '#000';
        ?>
        <tr>
            <!-- PROFILE PIC FIRST -->
            <td>
                <?php if(!empty($row['profile_pic']) && is_file($row['profile_pic'])): ?>
                    <img src="<?= htmlspecialchars($row['profile_pic']) ?>" alt="Profile" class="profile-pic">
                <?php else: ?>
                    <span style="color:#999;">No Image</span>
                <?php endif; ?>
            </td>

            <td><?= htmlspecialchars($row['doctor_id']) ?></td>
            <td><?= htmlspecialchars($row['user_id'] ?: 'N/A') ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td style="color: <?= $color ?>; font-weight:600;"><?= htmlspecialchars($row['speciality']) ?></td>
            <td><?= htmlspecialchars($row['qualification']) ?></td>
            <td><?= htmlspecialchars($row['hospital_name']) ?></td>
            <td><?= htmlspecialchars($row['experience']) ?></td>
            <td>
                <a href="edit_doctor.php?doctor_id=<?= $row['doctor_id'] ?>" class="action-btn edit">✏️ Edit</a>
                <a href="manage_doctors.php?delete_id=<?= $row['doctor_id'] ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this doctor?');">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="9" style="text-align:center; font-weight:bold;">
                <?php
                    if (!empty($search)) {
                        // RED MESSAGE FOR NO SEARCH RESULTS
                        echo '<span style="color:#e63946;">No search results found for "<strong>' 
                             . htmlspecialchars($search) 
                             . '</strong>"</span>';
                    } else {
                        // BLUE MESSAGE FOR NO DOCTORS FOUND
                        echo '<span style="color:#1d4ed8;">No doctors found.</span>';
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
