<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ============================================
// CHECK IF USER IS LOGGED IN
// ============================================
if (!isset($_SESSION['user_id'])) {
    echo '<script>alert("Please log in first."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];

// ============================================
// CHECK IF update_id IS PROVIDED
// ============================================
if (!isset($_GET['update_id'])) {
    echo '<script>alert("No appointment selected for update."); window.location.href="viewappointment.php";</script>';
    exit;
}

$update_id = intval($_GET['update_id']);

// ============================================
// FETCH APPOINTMENT DETAILS
// ============================================
$stmt = $conn->prepare("
    SELECT a.appointment_id, a.doctor_id, a.appointment_type AS department_name, a.appointment_date, a.appointment_time, 
           d.name AS doctor_name, d.speciality, d.department_name
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.appointment_id = ? AND a.user_id = ?
");
$stmt->bind_param("ii", $update_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$appointment = $result->fetch_assoc();

if (!$appointment) {
    echo '<script>alert("Appointment not found or permission denied."); window.location.href="viewappointment.php";</script>';
    exit;
}

// ============================================
// FETCH ALL DOCTORS
// ============================================
$doctor_result = $conn->query("SELECT doctor_id, name, speciality, department_name FROM doctors");
$doctor_list = [];
while($row = $doctor_result->fetch_assoc()) {
    $doctor_list[] = $row;
}

// ============================================
// GET UNIQUE DEPARTMENTS FOR DROPDOWN
// ============================================
$departments = [];
foreach($doctor_list as $doc){
    $departments[strtolower($doc['department_name'])] = $doc['department_name'];
}
$departments = array_values($departments);

// ============================================
// HANDLE FORM SUBMISSION
// ============================================
$updateSuccess = false;
$updateError = false;
$message = "";

if (isset($_POST['update'])) {
    $department_name = $_POST['department'];
    $doctor_id = intval($_POST['doctor_id']);
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];

    // -------------------------------
    // CHECK DOCTOR AVAILABILITY
    // -------------------------------
    $day_of_week = date('l', strtotime($appointment_date));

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
        $updateError = true;
        $message = "Doctor is not available on $appointment_date at $appointment_time. Please choose a time within the doctor's schedule.";
    } else {
        // -------------------------------
        // CHECK FOR COLLISION WITH OTHER APPOINTMENTS
        // -------------------------------
        $checkStmt = $conn->prepare("
            SELECT * FROM appointments 
            WHERE doctor_id = ? 
            AND appointment_date = ? 
            AND appointment_time = ? 
            AND appointment_id != ?
        ");
        $checkStmt->bind_param("issi", $doctor_id, $appointment_date, $appointment_time, $update_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            $updateError = true;
            $message = "Time slot on $appointment_date at $appointment_time is already booked by another patient. Please choose a different time.";
        } else {
            // -------------------------------
            // UPDATE APPOINTMENT
            // -------------------------------
            $update_stmt = $conn->prepare("
                UPDATE appointments 
                SET appointment_type = ?, doctor_id = ?, appointment_date = ?, appointment_time = ?, updated_at = NOW()
                WHERE appointment_id = ? AND user_id = ?
            ");
            $update_stmt->bind_param("sssiii", $department_name, $doctor_id, $appointment_date, $appointment_time, $update_id, $user_id);

            if ($update_stmt->execute()) {
                $updateSuccess = true;

                // Reload updated appointment for prefill
                $stmt = $conn->prepare("
                    SELECT a.appointment_id, a.doctor_id, a.appointment_type AS department_name, a.appointment_date, a.appointment_time, 
                           d.name AS doctor_name, d.speciality, d.department_name
                    FROM appointments a
                    JOIN doctors d ON a.doctor_id = d.doctor_id
                    WHERE a.appointment_id = ? AND a.user_id = ?
                ");
                $stmt->bind_param("ii", $update_id, $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $appointment = $result->fetch_assoc();
            } else {
                $updateError = true;
                $message = "Error updating appointment. Please try again.";
            }
            $update_stmt->close();
        }
        $checkStmt->close();
    }
    $availStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update Appointment | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* General body styling */
body { 
    font-family: 'Roboto', sans-serif;           /* Set default font */
    background: linear-gradient(90deg, #0077b6, #0096c7);  /* Gradient background */
    display: flex; 
    justify-content: center;                     /* Center container horizontally */
    align-items: flex-start;                     /* Align container to top */
    padding: 40px 20px;                          /* Page padding */
    min-height: 100vh;                           /* Full viewport height */
}

/* Main container styling */
.container { 
    background: #fff;                            /* White background */
    padding: 30px 25px;                          /* Inner padding */
    border-radius: 15px;                         /* Rounded corners */
    width: 100%; 
    max-width: 600px;                            /* Maximum width */
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3); /* Soft shadow */
}

/* Heading styling */
h1 { 
    text-align: center; 
    margin-bottom: 20px; 
    color: #333; 
}

/* Form styling */
form { 
    display: flex; 
    flex-direction: column;                     /* Stack form elements vertically */
}

/* Label styling */
label { 
    margin: 10px 0 5px;                         /* Space above and below */
    font-weight: 500;                            /* Medium weight */
}

/* Input and select fields */
input, select { 
    padding: 8px; 
    border-radius: 6px; 
    border: 1px solid #ccc; 
    font-size: 16px; 
}

/* Button styling */
button { 
    margin-top: 20px; 
    padding: 10px; 
    border: none; 
    border-radius: 8px; 
    background: #0077b6; 
    color: #fff; 
    font-size: 16px; 
    cursor: pointer; 
    transition: 0.3s; 
}

/* Button hover effect */
button:hover { 
    background: #0096c7; 
}

/* Message container */
.message { 
    text-align: center; 
    padding: 20px; 
    border-radius: 12px; 
    margin-bottom: 20px; 
    font-size: 18px; 
}

/* Success message style */
.success { 
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    color: #fff; 
}

/* Error message style */
.error { 
    background: linear-gradient(90deg, #e63946, #f06543); 
    color: #fff; 
}

/* Links section */
.links a { 
    display: block; 
    margin-top: 10px; 
    text-align: center; 
    text-decoration: none; 
    color: #0077b6; 
    font-weight: 500; 
}

/* Links hover effect */
.links a:hover { 
    text-decoration: underline; 
}
</style>
</head>
<body>

<div class="container">

<h1>Update Appointment</h1>

<?php if ($updateSuccess): ?>
    <div class="message success">Appointment updated successfully!</div>
    <div class="links">
        <a href="viewappointment.php">View My Appointments</a>
        <a href="index.php">Go Back to Home</a>
    </div>
<?php elseif ($updateError): ?>
    <div class="message error"><?= htmlspecialchars($message); ?></div>
    <div class="links">
        <a href="update_appointment.php?update_id=<?= $update_id; ?>">Try Again</a>
    </div>
<?php else: ?>

<form method="POST" id="updateForm">

    <label for="department">Department</label>
    <select id="department" name="department" required>
        <option value="">-- Choose Department --</option>
        <?php
        foreach($departments as $dep){
            $selected = (strtolower($dep) == strtolower($appointment['department_name'])) ? 'selected' : '';
            echo "<option value='".htmlspecialchars($dep)."' $selected>".htmlspecialchars($dep)."</option>";
        }
        ?>
    </select>

    <label for="doctor">Doctor</label>
    <select id="doctor" name="doctor_id" required>
        <option value="">-- Select Doctor --</option>
    </select>

    <label for="appointment_date">Date</label>
    <input type="date" id="appointment_date" name="appointment_date" value="<?= $appointment['appointment_date']; ?>" required>

    <label for="appointment_time">Time</label>
    <input type="time" id="appointment_time" name="appointment_time" value="<?= substr($appointment['appointment_time'],0,5); ?>" required>

    <button type="submit" name="update">Update Appointment</button>
</form>

<?php endif; ?>
</div>

<script>
const doctors = <?= json_encode($doctor_list); ?>;
const departmentSelect = document.getElementById('department');
const doctorSelect = document.getElementById('doctor');

function loadDoctors(department, selectedDoctor = null){
    doctorSelect.innerHTML = '<option value="">-- Select Doctor --</option>';
    doctors.forEach(doc => {
        if(doc.department_name.toLowerCase() === department.toLowerCase()){
            const option = document.createElement('option');
            option.value = doc.doctor_id;
            option.text = `${doc.name} (${doc.speciality})`;
            if(selectedDoctor && parseInt(doc.doctor_id) === parseInt(selectedDoctor)){
                option.selected = true;
            }
            doctorSelect.appendChild(option);
        }
    });
}

window.addEventListener('DOMContentLoaded', function(){
    const currentDepartment = <?= json_encode($appointment['department_name']); ?>;
    const currentDoctor = <?= json_encode($appointment['doctor_id']); ?>;
    if(currentDepartment){
        departmentSelect.value = currentDepartment;
        loadDoctors(currentDepartment, currentDoctor);
    }
});

departmentSelect.addEventListener('change', function(){
    loadDoctors(this.value);
});
</script>

<?php
$stmt->close();
$conn->close();
?>
</body>
</html>
