<?php
// ==============================
// Doctor Availability Management
// ==============================

session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ------------------------------
// 1. User Authentication Check
// ------------------------------
if (!isset($_SESSION['user_id'])) {
    echo '<script>alert("Please log in to access this page."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// ------------------------------
// 2. Initialize Messages
// ------------------------------
$update_success = false;
$update_error   = false;
$update_message = "";

// ==============================
// ADMIN OPERATIONS
// ==============================

// ------------------------------
// 3a. Delete Availability
// ------------------------------
if ($role === 'admin' && isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM doctor_availability WHERE availability_id=?");
    $stmt->bind_param("i", $delete_id);

    if ($stmt->execute()) {
        $update_success = true;
        $update_message = "Availability deleted successfully!";
    } else {
        $update_error = true;
        $update_message = "Error deleting availability: " . $stmt->error;
    }

    $stmt->close();
}

// ------------------------------
// 3b. Update Availability Time
// ------------------------------
if ($role === 'admin' && isset($_POST['update_time'])) {
    $availability_id = intval($_POST['availability_id']);
    $start_time      = $_POST['start_time'];
    $end_time        = $_POST['end_time'];

    if ($end_time <= $start_time) {
        $update_error   = true;
        $update_message = "End time must be after start time.";
    } else {
        $stmt = $conn->prepare("UPDATE doctor_availability SET start_time=?, end_time=? WHERE availability_id=?");
        $stmt->bind_param("ssi", $start_time, $end_time, $availability_id);

        if ($stmt->execute()) {
            $update_success = true;
            $update_message = "Availability updated successfully!";
        } else {
            $update_error   = true;
            $update_message = "Error updating availability: " . $stmt->error;
        }

        $stmt->close();
    }
}

// ------------------------------
// 3c. Update Consultant Fee
// ------------------------------
if ($role === 'admin' && isset($_POST['update_fee'])) {
    $doctor_id = intval($_POST['doctor_id']);
    $new_fee   = floatval($_POST['consultant_fee']);

    if ($new_fee <= 0) {
        $update_error   = true;
        $update_message = "Fee must be greater than 0.";
    } else {
        $stmt = $conn->prepare("UPDATE doctors SET consultant_fee=? WHERE doctor_id=?");
        $stmt->bind_param("di", $new_fee, $doctor_id);

        if ($stmt->execute()) {
            $update_success = true;
            $update_message = "Consultant fee updated successfully!";
        } else {
            $update_error   = true;
            $update_message = "Error updating consultant fee: " . $stmt->error;
        }

        $stmt->close();
    }
}

// ==============================
// 4. Search Functionality
// ==============================
$search      = "";
$search_sql  = "";

if (isset($_GET['search'])) {
    $search     = trim($_GET['search']);
    $search_sql = " AND (d.name LIKE ? OR d.speciality LIKE ? OR d.hospital_name LIKE ?)";
}

// ==============================
// 5. Fetch Doctor Data
// ==============================
if ($role === 'patient') {
    // Patient view: limited doctor info + availability
    $sql = "SELECT d.doctor_id, d.name, d.speciality, d.experience, d.profile, d.qualification, d.consultant_fee,
                   u.profile_pic, da.day_of_week, da.start_time, da.end_time, d.hospital_name
            FROM doctors d
            LEFT JOIN doctor_availability da ON d.doctor_id = da.doctor_id
            LEFT JOIN users u ON d.user_id = u.user_id
            WHERE 1 $search_sql
            ORDER BY d.name, da.day_of_week";
} else {
    // Admin view: full doctor info + availability + fee
    $sql = "SELECT d.doctor_id, d.name, d.speciality, d.hospital_name, d.consultant_fee, 
                   da.availability_id, da.day_of_week, da.start_time, da.end_time, u.profile_pic
            FROM doctors d
            LEFT JOIN doctor_availability da ON d.doctor_id = da.doctor_id
            LEFT JOIN users u ON d.user_id = u.user_id
            WHERE 1 $search_sql
            ORDER BY d.name, da.day_of_week";
}

// Prepare statement
$stmt = $conn->prepare($sql);
if ($search_sql) {
    $like_search = "%$search%";
    $stmt->bind_param("sss", $like_search, $like_search, $like_search);
}

$stmt->execute();
$result  = $stmt->get_result();
$doctors = [];

// Organize doctors and their availability
while ($row = $result->fetch_assoc()) {
    $doctors[$row['doctor_id']]['info'] = $row;
    if (!empty($row['day_of_week'])) {
        $doctors[$row['doctor_id']]['availability'][] = $row;
    }
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Availability | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<!-- =======================
     CSS Styles
======================= -->
<style>
/* Global Styles */
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 30px 20px;
    margin: 0;
}

.container {
    max-width: 1000px;
    margin: auto;
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

/* Headings */
h1 {
    text-align: center;
    color: #023e8a;
    margin-bottom: 20px;
}

/* Messages (Success / Error) */
.message {
    text-align: center;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 15px;
    font-size: 16px;
}

.success {
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: #fff;
}

.error {
    background: linear-gradient(90deg, #e63946, #f06543);
    color: #fff;
}

/* Doctor Card Styles*/
.doctor-card {
    display: flex;
    border: 1px solid #ccc;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 15px;
    align-items: flex-start;
    transition: transform 0.2s, box-shadow 0.2s;
}

.doctor-card:hover {
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
}

/* Doctor Profile Image */
.doctor-card img {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 20px;
    border: 2px solid #0096c7;
    transition: transform 0.2s;
}

.doctor-card img:hover {
    transform: scale(1.2);
}

/* Doctor Details */
.doctor-details {
    flex: 1;
}

.doctor-details h2 {
    margin: 0 0 5px;
    color: #023e8a;
}

.doctor-details p {
    margin: 3px 0;
    font-size: 14px;
}

/* Special Note */
.special-note {
    font-weight: bold;
    color: #e63946;
}

/* Availability Section */
.availability {
    margin-top: 10px;
    font-size: 14px;
}

.availability span {
    display: block;
    margin-bottom: 3px;
}

.avail-action a,
.avail-action form,
.fee-action form {
    display: inline-block;
    margin-right: 10px;
}

.avail-action input[type="time"],
.fee-action input[type="number"] {
    padding: 5px;
    margin-right: 5px;
    width: 100px;
}

.avail-action button,
.fee-action button {
    padding: 5px 10px;
    background: #0096c7;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.avail-action button:hover,
.fee-action button:hover {
    background: #0077b6;
}

/* Navigation Links*/
.book-link,
.admin-links {
    margin-bottom: 15px;
    text-align: center;
}

.book-link a,
.admin-links a {
    text-decoration: none;
    font-weight: 500;
    background: #0096c7;
    color: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    margin: 0 5px;
}

.book-link a:hover,
.admin-links a:hover {
    background: #0077b6;
}

/* Search Form*/
form.search-form {
    display: flex;
    margin-bottom: 20px;
}

form.search-form input[type="text"] {
    flex: 1;
    padding: 10px;
    border-radius: 8px 0 0 8px;
    border: 1px solid #ccc;
    font-size: 16px;
}

form.search-form button {
    padding: 10px 20px;
    border-radius: 0 8px 8px 0;
    border: none;
    background: #0096c7;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
}

form.search-form button:hover {
    background: #0077b6;
}

/* Responsive Design*/
@media screen and (max-width: 768px) {
    .doctor-card {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .doctor-card img {
        margin-bottom: 10px;
        margin-right: 0;
    }

    form.search-form {
        flex-direction: column;
    }

    form.search-form input[type="text"],
    form.search-form button {
        width: 100%;
        border-radius: 8px;
        margin-bottom: 10px;
    }
}
</style>
</head>

<body>

<div class="container">

    <!-- ================================
         Page Heading
         ================================ -->
    <h1>Doctor Availability</h1>

    <!-- ================================
         Display Success / Error Messages
         ================================ -->
    <?php if ($update_success || $update_error): ?>
        <div class="message <?php echo $update_success ? 'success' : 'error'; ?>">
            <?php echo $update_message; ?>
        </div>
    <?php endif; ?>

    <!-- ================================
         Search Form
         ================================ -->
    <form class="search-form" method="GET">
        <input type="text" 
               name="search" 
               placeholder="Search by name, speciality or hospital..." 
               value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>

    <!-- ================================
         Role-Based Navigation Links
         ================================ -->

    <!-- Patient Links -->
    <?php if ($role == 'patient'): ?>
        <div class="book-link">
            <a href="appointment.php"> Book an Appointment Now</a>
            <a href="patient_dashboard.php">Go Back to Dashboard</a>
        </div>
    <?php endif; ?>

    <!-- Admin Links -->
    <?php if ($role == 'admin'): ?>
        <div class="admin-links">
            <a href="availability_add.php">➕ Add New Doctor Availability</a>
            <a href="admin_dashboard.php">Go Back to Dashboard</a>
        </div>
    <?php endif; ?>

   <!-- ================================
     Display Doctors
     ================================ -->
<?php if (!empty($doctors)): ?>

    <?php foreach ($doctors as $doc_id => $data): ?>
        <?php $info = $data['info']; ?>

        <div class="doctor-card">

            <!-- Profile Picture -->
            <img src="<?php echo $info['profile_pic'] ?: 'images/default_profile.png'; ?>" alt="Profile Pic">

            <!-- Doctor Details -->
            <div class="doctor-details">
                <h2><?php echo $info['name']; ?> — <?php echo $info['speciality']; ?></h2>

                <!-- Patient-specific details -->
                <?php if ($role == 'patient'): ?>
                    <p><strong>Experience:</strong> <?php echo $info['experience'] ?? 'N/A'; ?> years</p>
                    <p><strong>Profile:</strong> <?php echo $info['profile'] ?? 'N/A'; ?></p>
                    <p><strong>Qualification:</strong> <?php echo $info['qualification'] ?? 'N/A'; ?></p>

                <?php else: ?>
                    <!-- Admin view: Hospital info -->
                    <p><strong>Hospital:</strong> <?php echo $info['hospital_name'] ?? 'N/A'; ?></p>
                <?php endif; ?>

                <!-- Consultant Fee -->
                <p>
                    <strong>Consultant Fee:</strong> Rs.<?php echo number_format($info['consultant_fee'], 2); ?>

                    <!-- Admin Fee Update Form -->
                    <?php if ($role == 'admin'): ?>
                        <span class="fee-action">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="doctor_id" value="<?php echo $info['doctor_id']; ?>">
                                <input type="number" 
                                       name="consultant_fee" 
                                       value="<?php echo $info['consultant_fee']; ?>" 
                                       min="0" step="0.01" required>
                                <button type="submit" name="update_fee">Update Fee</button>
                            </form>
                        </span>
                    <?php endif; ?>
                </p>

                <!-- Special Note for doctor ID 9 -->
                <?php if ($info['doctor_id'] == 9): ?>
                    <p class="special-note">📞 Available on Call 24/7</p>
                <?php endif; ?>

                <!-- ================================
                     Doctor Availability
                     ================================ -->
                <div class="availability">

                    <?php if (!empty($data['availability'])): ?>

                        <?php foreach ($data['availability'] as $avail): ?>
                            <span>
                                <?php echo $avail['day_of_week']; ?>:
                                <?php echo date("g:i A", strtotime($avail['start_time'])) . " – " . date("g:i A", strtotime($avail['end_time'])); ?>
                            </span>

                            <!-- Admin Availability Controls -->
                            <?php if ($role == 'admin'): ?>
                                <div class="avail-action">

                                    <!-- Delete Availability -->
                                    <a href="?delete_id=<?php echo $avail['availability_id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>

                                    <!-- Update Availability Form -->
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="availability_id" value="<?php echo $avail['availability_id']; ?>">
                                        <input type="time" name="start_time" value="<?php echo $avail['start_time']; ?>" required>
                                        <input type="time" name="end_time" value="<?php echo $avail['end_time']; ?>" required>
                                        <button type="submit" name="update_time">Update</button>
                                    </form>

                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <!-- Message when doctor has no availability -->
                        <span>No availability set.</span>
                    <?php endif; ?>

                </div> <!-- end availability -->

            </div> <!-- end doctor-details -->

        </div> <!-- end doctor-card -->

    <?php endforeach; ?>

<?php else: ?>

    <!-- ================================
         SHOW SEARCH VS NO DOCTORS MESSAGE
         ================================ -->

    <?php if (!empty($search)): ?>
        <!-- RED MESSAGE: No search results -->
        <p style="color:#e63946; font-weight:bold; text-align:center;">
            No results found for "<strong><?= htmlspecialchars($search) ?></strong>".
        </p>
    <?php else: ?>
        <!-- BLUE MESSAGE: No doctors registered -->
        <p style="color:#1d4ed8; font-weight:bold; text-align:center;">
            No doctors available at the moment.
        </p>
    <?php endif; ?>

<?php endif; ?>
</div>

</body>
</html>

<?php $conn->close(); ?>
