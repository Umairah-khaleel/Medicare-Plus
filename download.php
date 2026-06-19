<?php
// ================================
// START SESSION AND DATABASE
// ================================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ================================
// SESSION CHECK
// ================================
if (!isset($_SESSION['user_id'])) {
    echo '<script>alert("Access denied."); window.location.href="login.php";</script>';
    exit;
}

$user_id  = $_SESSION['user_id'];
$role     = $_SESSION['role'];
$username = $_SESSION['username']; // not used for messages now

// ================================
// INITIALIZE VARIABLES
// ================================
$files   = null;
$message = "";
$search  = trim($_GET['search'] ?? ''); // Get search input for admin

// ================================
// FETCH FILES BASED ON USER ROLE
// ================================
if ($role == 'admin') {

    // ----------- ADMIN SEARCH QUERY -----------
    if ($search !== "") {
        $like_search = "%$search%";
        $sql = "
            SELECT f.file_id, f.file_name, f.file_path, f.uploaded_at,
                   p.user_id AS patient_user_id, p.full_name AS patient_name, 
                   p.email AS patient_email, p.phone AS patient_phone,
                   d.doctor_id, d.name AS doctor_name
            FROM files f
            LEFT JOIN users p ON f.uploaded_for = p.user_id
            LEFT JOIN doctors d ON f.uploaded_by = d.user_id
            WHERE f.file_id LIKE ? OR f.file_name LIKE ? OR p.full_name LIKE ? OR p.user_id LIKE ?
            ORDER BY f.uploaded_at DESC
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $like_search, $like_search, $like_search, $like_search);
        $stmt->execute();
        $files = $stmt->get_result();
        $message = "Admin: Viewing search results for '" . htmlspecialchars($search) . "'";
        $stmt->close();
    } 
    // ----------- ADMIN DEFAULT QUERY -----------
    else {
        $sql = "
            SELECT f.file_id, f.file_name, f.file_path, f.uploaded_at,
                   p.user_id AS patient_user_id, p.full_name AS patient_name, 
                   p.email AS patient_email, p.phone AS patient_phone,
                   d.doctor_id, d.name AS doctor_name
            FROM files f
            LEFT JOIN users p ON f.uploaded_for = p.user_id
            LEFT JOIN doctors d ON f.uploaded_by = d.user_id
            ORDER BY f.uploaded_at DESC
        ";
        $files = $conn->query($sql);
        $message = "Admin: Viewing all uploaded files";
    }

} elseif ($role == 'doctor') {

    // ----------- GET DOCTOR ID -----------
    $stmt = $conn->prepare("SELECT doctor_id, name FROM doctors WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $doctor_id = $row['doctor_id'];
        $doctor_name = $row['name']; // fetch doctor's name from doctors table
    } else {
        $doctor_id = 0;
        $doctor_name = "Doctor";
    }
    $stmt->close();

    // ----------- DOCTOR FILES QUERY -----------
    $sql = "
        SELECT f.file_id, f.file_name, f.file_path, f.uploaded_at,
               p.user_id AS patient_user_id, p.full_name AS patient_full_name, 
               p.email AS patient_email, p.phone AS patient_phone,
               d.doctor_id, d.name AS doctor_name
        FROM files f
        LEFT JOIN users p ON f.uploaded_for = p.user_id
        LEFT JOIN doctors d ON f.uploaded_by = d.user_id
        WHERE f.uploaded_by = ?
        ORDER BY f.uploaded_at DESC
    ";
    $stmt2 = $conn->prepare($sql);
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
    $files = $stmt2->get_result();

    // ----------- GREETING MESSAGE FOR DOCTOR -----------
    $message = "Dr. $doctor_name: Files you uploaded to your patients";

} elseif ($role == 'patient') {

    // ----------- PATIENT FILES QUERY -----------
    $sql = "
        SELECT f.file_id, f.file_name, f.file_path, f.uploaded_at,
               d.doctor_id, d.name AS doctor_name,
               u.full_name AS patient_full_name  -- fetch patient's full_name
        FROM files f
        LEFT JOIN doctors d ON f.uploaded_by = d.user_id
        LEFT JOIN users u ON f.uploaded_for = u.user_id
        WHERE f.uploaded_for = ?
        ORDER BY f.uploaded_at DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $files = $stmt->get_result();

    // ----------- FETCH PATIENT FULL NAME -----------
    if ($row = $files->fetch_assoc()) {  
        $full_name = $row['patient_full_name']; // assign full_name from query
    } else {
        $full_name = "Patient"; // fallback if no files found
    }

    // ----------- GREETING MESSAGE FOR PATIENT -----------
    $message = "Hi $full_name, your uploaded medical files";

    // reset pointer for looping through all rows later
    $files->data_seek(0); 
} else {
    echo "Invalid role!";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Uploaded Files</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 20px;
    display: flex;
    justify-content: center;
}

.container {
    max-width: 1300px;
    width: 100%;
    background: #fff;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

h1 {
    text-align: center;
    margin-bottom: 20px;
    color: #023e8a;
}

.message-card {
    width: fit-content;
    margin: 20px auto;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 15px 25px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    color: white;
    font-size: 20px;
    font-family: Arial Black; 
    transform: translateX(-100%);
    animation: slideIn 1s forwards;
}
.back-btn {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 20px;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: #fff;
    font-weight: 600;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.3s;
}

.back-btn:hover {
    background: linear-gradient(90deg, #0096d6, #00b4ff);
}

@keyframes slideIn {
    to { transform: translateX(0); }
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    opacity: 0;
    transform: translateY(20px);
    animation: tableFadeIn 0.8s ease forwards;
}

@keyframes tableFadeIn {
    to { opacity: 1; transform: translateY(0); }
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: center;
    background: #fff;
    transition: background 0.3s;
}

th {
    background: #0077b6;
    color: #fff;
    font-weight: 500;
}

tr:hover td {
    background: #f1f1f1;
}

a.download-btn {
    display:inline-block;
    padding:6px 12px;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color:white;
    text-decoration:none;
    border-radius:4px;
    transition: 0.3s;
}

a.download-btn:hover {
    background: linear-gradient(90deg, #0096d6, #00b4ff);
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
    <?php
    // Dynamically choose dashboard based on role
    $dashboard = ($role == 'admin') ? 'admin_dashboard.php' :
                 (($role == 'doctor') ? 'doctor_dashboard.php' : 'patient_dashboard.php');
    ?>
    <a href="<?= $dashboard ?>" class="back-btn">⬅️ Back to Dashboard</a>

    <h1>Uploaded Files</h1>
    <div class="message-card"><?= htmlspecialchars($message); ?></div>

    <!-- Search Form (below the back button) -->
    <?php if ($role == 'admin'): ?>
         <form method="GET" class="search-form" style="margin-bottom:20px; text-align:center;">
             <input type="text" name="search" placeholder="Search by File ID, File Name, Patient ID or Patient Name"
                 value="<?= htmlspecialchars($search); ?>">
         <button type="submit" class="search-btn">Search</button>
         </form>
    <?php endif; ?>


    <table>
        <thead>
            <tr>
                <th>File ID</th>
                <th>File Name</th>
                <?php if($role != 'patient'): ?>
                    <th>Patient ID</th>
                    <th>Patient Name</th>
                    <th>Patient Email</th>
                    <th>Patient Phone</th>
                <?php endif; ?>
                <th>Doctor ID</th>
                <th>Doctor Name</th>
                <th>Uploaded At</th>
                <th>Download</th>
            </tr>
        </thead>
        <tbody>
        <?php if($files && mysqli_num_rows($files) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($files)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['file_id']); ?></td>
                    <td><?= htmlspecialchars($row['file_name']); ?></td>
                    <?php if($role != 'patient'): ?>
                        <td><?= htmlspecialchars($row['patient_user_id'] ?? '—'); ?></td>
                        <td><?= htmlspecialchars($row['patient_name'] ?? '—'); ?></td>
                        <td><?= htmlspecialchars($row['patient_email'] ?? '—'); ?></td>
                        <td><?= htmlspecialchars($row['patient_phone'] ?? '—'); ?></td>
                    <?php endif; ?>
                    <td><?= htmlspecialchars($row['doctor_id'] ?? '—'); ?></td>
                    <td><?= htmlspecialchars($row['doctor_name'] ?? '—'); ?></td>
                    <td><?= date("d M Y H:i", strtotime($row['uploaded_at'])); ?></td>
                    <td><a class="download-btn" href="<?= htmlspecialchars($row['file_path']); ?>" download>Download</a></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
    <td colspan="<?= ($role != 'patient') ? 11 : 5; ?>" style="text-align:center; font-weight:bold;">
        <?php
            if (!empty($search)) {
                // RED message if search yields nothing
                echo '<span style="color:#e63946;">No search results found for "<strong>' 
                     . htmlspecialchars($search) . '</strong>"</span>';
            } else {
                // BLUE message if there are no files at all
                echo '<span style="color:#1d4ed8;">No files uploaded yet.</span>';
            }
        ?>
    </td>
</tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>

<?php
$conn->close();
?>
