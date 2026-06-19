<?php
/* ============================================
   Start Session & Connect to Database
   ============================================ */
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

/* ============================================
   Ensure the User is Logged In
   ============================================ */
if (!isset($_SESSION['user_id'])) {
    echo '<script>alert("You need to log in to view your appointments.");
          window.location.href="login.php";</script>';
    exit;
}

$user_id   = $_SESSION['user_id'];
$username  = $_SESSION['username'];

/* ============================================
   FETCH FULL NAME FROM USERS TABLE
   ============================================ */
$stmt_name = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
$stmt_name->bind_param("i", $user_id);
$stmt_name->execute();
$res_name = $stmt_name->get_result();

// Use full_name if exists, otherwise fallback to username
$full_name = ($res_name->num_rows > 0) ? $res_name->fetch_assoc()['full_name'] : $username;
$stmt_name->close();

/* ============================================
   Handle Delete Appointment Action
   ============================================ */
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    $stmt = $conn->prepare("DELETE FROM appointments 
                            WHERE appointment_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);

    if ($stmt->execute()) {
        echo "<script>alert('Appointment deleted successfully!');
              window.location.href='viewappointment.php';</script>";
    } else {
        echo "<script>alert('Error deleting appointment: " . $stmt->error . "');</script>";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Appointments | MediCare Plus</title>

<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
/* ================================
   General Page Styling
   ================================ */
* { margin:0; padding:0; box-sizing:border-box; font-family:'Roboto',sans-serif; }

body {
    min-height:100vh;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    display:flex;
    justify-content:center;
    align-items:flex-start;
    padding:40px 20px;
}

/* Container */
.container {
    background:#fff;
    padding:40px 30px;
    border-radius:15px;
    width:100%;
    max-width:900px;
    box-shadow:0 15px 40px rgba(0,0,0,0.3);
    animation:slideIn 0.8s ease;
}

@keyframes slideIn {
    from {opacity:0; transform: translateY(-20px);}
    to {opacity:1; transform: translateY(0);}
}

/* Headers */
h1 { text-align:center; color:#333; margin-bottom:10px; }
h2 { text-align:center; color:#555; margin-bottom:30px; }

/* Table Styling */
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

table tr:hover { background:#f1f1f1; }

/* Action Buttons */
.action-btn {
    padding:6px 12px;
    border:none;
    border-radius:6px;
    color:#fff;
    cursor:pointer;
    font-weight:500;
    text-decoration:none;
    transition:0.3s;
}

.update-btn { background: linear-gradient(90deg, #0077b6, #0096c7); }
.update-btn:hover { background: linear-gradient(90deg, #0096d6, #00b4ff); }

.delete-btn { background:#e63946; }
.delete-btn:hover { background:#f44336; }

/* No Appointment Message */
.no-appointments {
    text-align:center;
    padding:40px 20px;
    font-size:20px;
    color:#555;
    border:2px dashed #0077b6;
    border-radius:15px;
    background:#f0f8ff;
    margin-bottom:20px;
}

/* Back Links */
.back-link {
    display:block;
    text-align:center;
    margin-top:20px;
    font-size:16px;
    color:#0077b6;
    text-decoration:none;
    font-weight:500;
}
.back-link:hover { text-decoration:underline; }

/* Responsive */
@media(max-width:768px){
    table th, table td { font-size:14px; padding:8px; }
}
</style>
</head>

<body>

<div class="container">

    <!-- Page Title -->
    <h1>Welcome, <?= htmlspecialchars($full_name); ?>!</h1>
    <h2>Your Appointments</h2>

<?php
/* ============================================
   Fetch All Appointments for the Logged-in User
   ============================================ */
$sql = "SELECT appointments.appointment_id, doctors.name AS doctor_name,
               appointments.appointment_type, appointments.appointment_date,
               appointments.appointment_time, appointments.status
        FROM appointments
        JOIN doctors ON appointments.doctor_id = doctors.doctor_id
        WHERE appointments.user_id = ?
        ORDER BY appointments.appointment_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

/* ============================================
   If Appointments Exist, Display Them
   ============================================ */
if ($result->num_rows > 0):
?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Doctor</th>
                <th>Session Type</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php while($row = $result->fetch_assoc()): 
                $status = strtolower($row['status']);
            ?>
                <tr>
                    <td><?= $row['appointment_id']; ?></td>
                    <td><?= htmlspecialchars($row['doctor_name']); ?></td>
                    <td><?= htmlspecialchars($row['appointment_type']); ?></td>
                    <td><?= $row['appointment_date']; ?></td>
                    <td><?= $row['appointment_time']; ?></td>
                    <td><?= ucfirst($row['status']); ?></td>

                    <td>
                        <?php
                        /* =========================================================
                           Status Logic for Action Buttons
                           ---------------------------------------------------------
                           Pending     → Update + Delete
                           Cancelled   → Update + Delete
                           Confirmed   → Delete ONLY
                           Completed   → No Actions
                           ========================================================= */
                        ?>

                        <?php if ($status === 'completed'): ?>

                            <span style="color:#555; font-weight:600;">
                                Completed — No Actions Available
                            </span>

                        <?php elseif ($status === 'confirmed'): ?>

                            <!-- Confirmed: Delete ONLY -->
                            <a href="?delete_id=<?= $row['appointment_id']; ?>"
                               onclick="return confirm('Are you sure you want to delete this appointment?');"
                               class="action-btn delete-btn">
                               Delete
                            </a>

                        <?php else: ?>

                            <!-- Pending or Cancelled: Update + Delete -->
                            <a href="update_appointment.php?update_id=<?= $row['appointment_id']; ?>"
                               class="action-btn update-btn">Update</a>

                            <a href="?delete_id=<?= $row['appointment_id']; ?>"
                               onclick="return confirm('Are you sure you want to delete this appointment?');"
                               class="action-btn delete-btn">
                               Delete
                            </a>

                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

<?php else: ?>

    <!-- No Appointments Box -->
    <div class="no-appointments">
        You have no appointments scheduled.<br>
        <a href="appointment.php" style="color:#0077b6; text-decoration:underline;">
            Book an appointment now
        </a>
    </div>

<?php endif; ?>

    <!-- Footer Navigation -->
    <a class="back-link" href="patient_dashboard.php">Back to Dashboard</a>
    <a class="back-link" href="index.php">Go Back to Home</a>

</div>

<?php
/* ============================================
   Close Connections
   ============================================ */
$stmt->close();
$conn->close();
?>

</body>
</html>
