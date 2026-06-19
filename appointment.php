<?php
// Start session
session_start();

// Include database connection
include('includes/dbconnect.php');

// Enable full error reporting (useful during development)
error_reporting(E_ALL);

// ====== SESSION CHECK ======
// Redirect the user to login page if not logged in
if (!isset($_SESSION['user_id'])) {
    echo '<script>
        alert("You need to log in or sign up to book an appointment.");
        window.location.href = "login.php";
    </script>';
    exit;
}

// Get logged-in user's ID from session
$user_id = $_SESSION['user_id'];

// ====== FETCH LOGGED-IN USER DETAILS ======
$userQuery = $conn->prepare("SELECT full_name, email, phone FROM users WHERE user_id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userData = $userQuery->get_result()->fetch_assoc();

$full_name = $userData['full_name'];
$email     = $userData['email'];
$phone     = $userData['phone'];

// Initialize status variables for feedback messages
$success = false;
$error   = false;
$message = "";

// ====== HANDLE APPOINTMENT SUBMISSION ======
if (isset($_POST['appointment'])) {

    $doctor_id        = $_POST['doctor_id'];
    $appointment_type = $_POST['appointment_type'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $status           = 'pending'; // Default status for new appointments

    // ===== STEP 1: Check if doctor is available on that day/time =====
    $day_of_week = date('l', strtotime($appointment_date)); // e.g., Monday

    $availStmt = $conn->prepare("
        SELECT * FROM doctor_availability
        WHERE doctor_id = ? 
        AND day_of_week = ? 
        AND start_time <= ? 
        AND end_time >= ?
    ");
    $availStmt->bind_param("isss", $doctor_id, $day_of_week, $appointment_time, $appointment_time);
    $availStmt->execute();
    $availResult = $availStmt->get_result();

    if ($availResult->num_rows == 0) {
        // Doctor is NOT available at this time
        $error = true;
        $message = "Doctor is not available on $appointment_date at $appointment_time. Please choose another slot.";
    } else {
        // ===== STEP 2: Check if slot is already booked =====
        $checkStmt = $conn->prepare("
            SELECT * FROM appointments 
            WHERE doctor_id = ? 
            AND appointment_date = ? 
            AND appointment_time = ?
        ");
        $checkStmt->bind_param("iss", $doctor_id, $appointment_date, $appointment_time);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            // Slot already booked
            $error = true;
            $message = "Time slot on $appointment_date at $appointment_time is already booked. Please choose another time.";
        } else {
            // ===== STEP 3: Insert appointment if all checks pass =====
            $stmt = $conn->prepare("
                INSERT INTO appointments 
                (user_id, doctor_id, name, email, phone, appointment_type, appointment_date, appointment_time, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($stmt) {
                $stmt->bind_param(
                    "iisssssss",
                    $user_id,
                    $doctor_id,
                    $full_name,
                    $email,
                    $phone,
                    $appointment_type,
                    $appointment_date,
                    $appointment_time,
                    $status
                );

                if ($stmt->execute()) {
                    $success = true;
                    $message = "Appointment booked successfully!";
                } else {
                    $error = true;
                    $message = "Appointment booking failed: " . $stmt->error;
                }

                $stmt->close();
            } else {
                $error = true;
                $message = "Database error: " . $conn->error;
            }
        }
        $checkStmt->close();
    }
    $availStmt->close();
}

// ====== FETCH ALL UNIQUE DEPARTMENT NAMES FOR SESSION DROPDOWN ======
$sessionTypes = [];
$deptQuery = $conn->query("SELECT DISTINCT department_name FROM doctors ORDER BY department_name ASC");
while ($row = $deptQuery->fetch_assoc()) {
    $sessionTypes[] = $row['department_name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Appointment | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

<style>
/* ===============================
   RESET & GLOBAL STYLES
================================= */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Roboto', sans-serif;
}

/* ===============================
   BODY STYLING
================================= */
body { 
    min-height: 100vh;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    display: flex;
    justify-content: center;
    align-items: center;
    flex-direction: column;
    padding: 20px;
}

/* ===============================
   POP-UP CARD
================================= */
.popup-card {
    background: #ffffff;
    width: 100%;
    max-width: 500px;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.25);
    margin-bottom: 25px;
    opacity: 0;
    transform: translateY(-30px);
    animation: popupSlide 0.8s ease forwards;
    text-align: center;
    font-weight: 600;
    font-size: 23px;
    color: #023e8a;
}

@keyframes popupSlide {
    from { opacity: 0; transform: translateY(-40px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ===============================
   MAIN FORM CARD
================================= */
.card { 
    background: #fff;
    padding: 40px 30px;
    border-radius: 15px;
    width: 100%;
    max-width: 500px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: slideIn 0.8s ease;
}

@keyframes slideIn { 
    from { opacity: 0; transform: translateY(-20px); } 
    to   { opacity: 1; transform: translateY(0); } 
}

h2 {
    text-align: center;
    color: #023e8a;
    margin-bottom: 30px;
    font-weight: 700;
}

form label {
    margin-bottom: 6px;
    display: block;
    font-weight: 500;
    color: #555;
}

form input,
form select {
    width: 100%;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 8px;
    border: 1px solid #ccc;
    transition: 0.3s;
}

form input:focus,
form select:focus {
    border-color: #0077b6;
    outline: none;
}

form input[type="submit"] {
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

form input[type="submit"]:hover {
    background: linear-gradient(90deg, #0096c7, #00b4d8);
}

.message {
    text-align: center;
    margin-bottom: 15px;
    padding: 12px;
    border-radius: 10px;
    font-weight: 500;
}

.message.success {
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: #fff;
}

.message.error {
    background: linear-gradient(90deg, #e63946, #f06543);
    color: #fff;
}

.links {
    text-align: center;
    margin-top: 15px;
}

.links a {
    color: #0077b6;
    font-weight: 500;
    text-decoration: none;
}

.links a:hover {
    text-decoration: underline;
}

@media (max-width: 480px) {
    .card {
        padding: 30px 20px;
    }
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const appointmentType = document.getElementById("appointment_type");
    const doctorSelect = document.getElementById("doctor");

    appointmentType.addEventListener("change", function() {
        const department = this.value;

        if (department !== "") {
            fetch("fetch_doctors.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "department=" + encodeURIComponent(department)
            })
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">Select Doctor</option>';
                data.forEach(doctor => {
                    options += `<option value="${doctor.doctor_id}">${doctor.name} (${doctor.speciality})</option>`;
                });
                doctorSelect.innerHTML = options;
            })
            .catch(() => {
                doctorSelect.innerHTML = '<option value="">No doctors available</option>';
            });
        } else {
            doctorSelect.innerHTML = '<option value="">-- Choose Doctor --</option>';
        }
    });
});
</script>
</head>
<body>

<?php if (!$success && !$error): ?>
    <!-- Popup card shown only if no appointment has been submitted yet -->
    <div class="popup-card">
        Welcome, <strong><?= htmlspecialchars($full_name); ?></strong>.<br>
        Please book your appointment below.
    </div>
<?php endif; ?>

<!-- Main appointment card -->
<div class="card">

    <?php if ($success): ?>
        <!-- Success message after booking -->
        <h2 class="message success"><?= $message; ?></h2>
        <div class="links">
            <a href="patient_dashboard.php">Back to Dashboard</a><br>
            <a href="viewappointment.php">View My Appointments</a>
        </div>

    <?php elseif ($error): ?>
        <!-- Error message for specific failures -->
        <h2 class="message error"><?= $message; ?></h2>
        <div class="links">
            <a href="appointment.php">Try Again</a>
        </div>

    <?php else: ?>
        <!-- Appointment booking form -->
        <h2>Book an Appointment</h2>

        <form method="POST">
            <label>Appointment Session Type</label>
            <select id="appointment_type" name="appointment_type" required>
                <option value="">-- Choose Session Type --</option>
                <?php foreach ($sessionTypes as $session): ?>
                    <option value="<?= htmlspecialchars($session); ?>"><?= htmlspecialchars($session); ?></option>
                <?php endforeach; ?>
            </select>

            <label>Select Doctor</label>
            <select id="doctor" name="doctor_id" required>
                <option value="">-- Choose Doctor --</option>
            </select>

            <label>Date</label>
            <input type="date" name="appointment_date" required>

            <label>Time</label>
            <input type="time" name="appointment_time" required>

            <input type="submit" name="appointment" value="Book Appointment">
        </form>

        <div class="links">
            <a href="patient_dashboard.php">Back to Dashboard</a><br>
            <a href="viewappointment.php">View My Appointments</a>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
