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
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// ================================
// MESSAGE FOR SUCCESS / ERROR
// ================================
$message = "";

// ================================
// HANDLE STATUS UPDATE
// ================================
if (isset($_POST['update_status'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $new_status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
    $stmt->bind_param("si", $new_status, $appointment_id);

    if ($stmt->execute()) {
        $message = "<div class='message success'>Status updated successfully!</div>";
    } else {
        $message = "<div class='message error'>Error updating status. Please try again.</div>";
    }
    $stmt->close();
}

// ================================
// FETCH ALL APPOINTMENTS WITH PATIENT & DOCTOR INFO
// ================================
$sql = "
    SELECT 
        a.appointment_id, 
        u.user_id AS patient_user_id, 
        u.full_name AS patient_name, 
        u.email AS patient_email,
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
";

$result = $conn->query($sql);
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
/* ================================
   BODY & CONTAINER
================================ */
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

/* BACK BUTTON*/
.back-btn {
    display: inline-block;
    margin-bottom: 15px;
    padding: 10px 15px;
    background: #0077b6;           /* Base color */
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    transition: 0.3s;
}

.back-btn:hover {
    background: #0096c7;           /* Hover color */
}

/* SUCCESS / ERROR MESSAGES*/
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

/* TABLE STYLING*/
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

/* STATUS SELECT & BUTTON*/
.status-select {
    padding: 6px;
    border-radius: 6px;
    border: 1px solid #ccc;
}

.update-btn {
    padding: 6px 12px;
    border-radius: 6px;
    color: white;
    background: #00b4d8;
    border: none;
    cursor: pointer;
    margin-left: 5px;
    transition: 0.3s;
}

.update-btn:hover {
    background: #0096c7;
}
</style>
</head>
<body>

<div class="container">
    <h1>All Appointments</h1>

    <!-- Display message -->
    <?= $message; ?>

    <!-- Back button -->
    <a class="back-btn" href="admin_dashboard.php">⬅️ Back to Dashboard</a>

    <!-- Appointments Table -->
    <table id="appointmentsTable">
        <thead>
            <tr>
                <th>Appointment ID</th>
                <th>Patient User ID</th>
                <th>Patient Full Name</th>
                <th>Doctor ID</th>
                <th>Doctor Name</th>
                <th>Patient Email</th>
                <th>Type</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Updated At</th>
            </tr>
        </thead>
        <tbody>
        <?php if($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['appointment_id']); ?></td>
                    <td><?= htmlspecialchars($row['patient_user_id'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['patient_name'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['doctor_id'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['doctor_name'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['patient_email'] ?? 'Unknown'); ?></td>
                    <td><?= htmlspecialchars($row['appointment_type']); ?></td>
                    <td><?= htmlspecialchars($row['appointment_date']); ?></td>
                    <td><?= htmlspecialchars($row['appointment_time']); ?></td>
                    <td>
                        <!-- Status update form -->
                        <form method="POST" style="display:flex; justify-content:center;">
                            <input type="hidden" name="appointment_id" value="<?= $row['appointment_id']; ?>">
                            <select name="status" class="status-select">
                                <option value="pending" <?= $row['status']=='pending'?'selected':''; ?>>Pending</option>
                                <option value="confirmed" <?= $row['status']=='confirmed'?'selected':''; ?>>Confirmed</option>
                                <option value="completed" <?= $row['status']=='completed'?'selected':''; ?>>Completed</option>
                                <option value="cancelled" <?= $row['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                            </select>
                            <button type="submit" name="update_status" class="update-btn">Update</button>
                        </form>
                    </td>
                    <td><?= htmlspecialchars($row['created_at']); ?></td>
                    <td><?= htmlspecialchars($row['updated_at'] ?? '—'); ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="12">No appointments found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Table fade-in script -->
<script>
window.addEventListener('DOMContentLoaded', () => {
    document.getElementById('appointmentsTable').classList.add('show');
});
</script>

</body>
</html>

<?php
// Close database connection
$conn->close();
?>
