<?php
// ================================
// START SESSION & INCLUDE DATABASE
// ================================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ================================
// ADMIN ACCESS CHECK
// ================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Redirect non-admin users to login
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// ================================
// INITIALIZE STATUS FLAGS & MESSAGE
// ================================
$success = false;  // Flag for success message
$error = false;    // Flag for error
$message = "";     // Message text

// ================================
// FETCH EXISTING DEPARTMENTS FOR DROPDOWN
// ================================
$departments = [];
$result_dep = $conn->query("SELECT DISTINCT department_name FROM doctors ORDER BY department_name ASC");
if ($result_dep) {
    while ($row = $result_dep->fetch_assoc()) {
        if (!empty($row['department_name'])) {
            $departments[] = $row['department_name']; // Add department to array
        }
    }
}

// ================================
// HANDLE DOCTOR FORM SUBMISSION
// ================================
if (isset($_POST['add_doctor'])) {

    // ----------------
    // SANITIZE POST INPUTS
    // ----------------
    $name = trim($_POST['name'] ?? '');
    $speciality = trim($_POST['speciality'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $department_name = trim($_POST['department_name'] ?? '');
    $hospital_name = trim($_POST['hospital_name'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $profile = trim($_POST['profile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $consultant_fee = trim($_POST['consultant_fee'] ?? '');

    // ----------------
    // VALIDATE GMAIL FORMAT
    // ----------------
    if (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/', $email)) {
        $error = true;
        $message = "Invalid Gmail format. Please enter a valid @gmail.com email.";
    }

    // ----------------
    // CLEAN & FORMAT CONSULTANT FEE (DECIMAL 10,2)
    // ----------------
    $consultant_fee_numeric = number_format((float)preg_replace('/[^\d]/', '', $consultant_fee), 2, '.', '');

    // ----------------
    // AUTO-PREFIX "Dr." IF NOT PRESENT
    // ----------------
    if (!$error && stripos($name, 'Dr.') !== 0) {
        $name = 'Dr. ' . $name;
    }

    // ----------------
    // GENERATE FULL NAME (WITHOUT DR.)
    // ----------------
    $full_name = preg_replace('/^Dr\.\s*/i', '', $name);

    // ----------------
    // INITIAL USERNAME & PASSWORD
    // ----------------
    $username = strtolower(str_replace(' ', '_', $full_name)); // e.g. john_smith
    $password = password_hash('doctor123', PASSWORD_DEFAULT);   // default password
    $role = 'doctor';                                           // user role

    // ================================
    // CHECK IF EMAIL OR USERNAME EXISTS
    // ================================
    if (!$error) {
        $stmt_check = $conn->prepare("SELECT username, email FROM users WHERE username=? OR email=?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $stmt_check->store_result();
        $stmt_check->bind_result($existing_username, $existing_email);

        $email_exists = false;
        $username_exists = false;

        while ($stmt_check->fetch()) {
            if ($existing_username === $username) $username_exists = true; // username already taken
            if ($existing_email === $email) $email_exists = true;         // email already taken
        }
        $stmt_check->close();

        // ----------------
        // HANDLE DUPLICATE EMAIL
        // ----------------
        if ($email_exists) {
            $error = true;
            $message = "Email already exists. Please use a different email.";
        }

        // ----------------
        // REGENERATE USERNAME IF IT EXISTS
        // ----------------
        if ($username_exists && !$error) {
            $original_username = $username;
            $counter = 1;
            do {
                $username = $original_username . rand(10, 99); // append random number
                $stmt_retry = $conn->prepare("SELECT username FROM users WHERE username=?");
                $stmt_retry->bind_param("s", $username);
                $stmt_retry->execute();
                $stmt_retry->store_result();
                $exists = $stmt_retry->num_rows > 0;
                $stmt_retry->close();
                $counter++;
            } while ($exists && $counter < 100);
        }
    }

    // ================================
    // INSERT NEW USER AND DOCTOR RECORD
    // ================================
    if (!$error) {
        // ----------------
        // INSERT INTO USERS TABLE
        // ----------------
        $sql_user = "INSERT INTO users (username, password, role, full_name, email, phone, dob, address)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_user = $conn->prepare($sql_user);
        $stmt_user->bind_param("ssssssss", $username, $password, $role, $full_name, $email, $phone, $dob, $address);

        if ($stmt_user->execute()) {
            $user_id = $stmt_user->insert_id; // get last inserted user_id

            // ----------------
            // INSERT INTO DOCTORS TABLE
            // ----------------
            $sql_doctor = "INSERT INTO doctors (name, speciality, department_name, qualification, hospital_name, experience, profile, consultant_fee, user_id)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_doc = $conn->prepare($sql_doctor);
            $stmt_doc->bind_param("ssssssdii", $name, $speciality, $department_name, $qualification, $hospital_name, $experience, $profile, $consultant_fee_numeric, $user_id);

            if ($stmt_doc->execute()) {
                $success = true;
                $message = "Doctor added successfully!<br>Username: <b>$username</b><br>Default Password: <b>doctor123</b>";
            } else {
                $error = true;
                $message = "Error adding doctor: " . $stmt_doc->error;
            }
            $stmt_doc->close();
        } else {
            $error = true;
            $message = "Error creating user account: " . $stmt_user->error;
        }
        $stmt_user->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Doctor | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>

/* =====================================
   PAGE & CONTAINER LAYOUT
===================================== */
body { 
    font-family: 'Roboto', sans-serif; 
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    padding: 40px 20px; 
}

.container {
    max-width: 650px; 
    margin: auto; 
    background: #fff; 
    padding: 30px; 
    border-radius: 15px; 
    box-shadow: 0 15px 40px rgba(0,0,0,0.3); 
    animation: fadeIn 0.8s ease; 
}

/* Fade in animation */
@keyframes fadeIn { 
    from { opacity: 0; transform: translateY(-20px); } 
    to   { opacity: 1; transform: translateY(0);   }
}

/* HEADINGS*/
h1 { 
    text-align: center;
    color: #023e8a; 
    margin-bottom: 25px;
}

/* FORM LABELS */
form label { 
    display: block;
    margin: 10px 0 5px; 
    font-weight: 500; 
    color: #333; 
}

/* =====================================
   FORM INPUTS / TEXTAREAS / SELECTS
===================================== */
form input,
form textarea,
form select { 
    width: 100%;
    padding: 12px;
    border-radius: 8px; 
    border: 1px solid #ccc; 
    font-size: 16px; 
    margin-bottom: 15px; 
    transition: 0.3s;
}

/* Input focus effect */
form input:focus,
form textarea:focus,
form select:focus { 
    border-color: #0096c7; 
    outline: none; 
}

/* BUTTONS */
button { 
    width: 100%; 
    padding: 12px; 
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    color: #fff; 
    border: none; 
    border-radius: 8px; 
    font-size: 16px; 
    cursor: pointer; 
    transition: 0.3s; 
}

button:hover { 
    background: linear-gradient(90deg, #0096c7, #00b4d8); 
}

/* STATUS MESSAGES (SUCCESS / ERROR)*/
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

/* BACK LINK */
.back-link { 
    text-align: center; 
    margin-top: 15px; 
}

.back-link a { 
    color: #0077b6; 
    text-decoration: none; 
    font-weight: 500; 
}

.back-link a:hover { 
    text-decoration: underline; 
}

</style>

</head>
<body>
<div class="container">
    <h1>Add Doctor</h1>

    <!-- ================================
         DISPLAY SUCCESS OR ERROR MESSAGE
    ================================ -->
    <?php if ($success || $error): ?>
        <div class="message <?php echo $success ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- ================================
         DOCTOR FORM
    ================================ -->
    <form method="POST">
        <label for="name">Doctor Name</label>
        <input type="text" id="name" name="name" placeholder="Dr. John Smith" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="doctor@gmail.com" required>

        <label for="phone">Phone Number</label>
        <input type="text" id="phone" name="phone" placeholder="+94 77 123 4567" required>

        <label for="dob">Date of Birth</label>
        <input type="date" id="dob" name="dob" required>

        <label for="address">Address</label>
        <textarea id="address" name="address" rows="2" placeholder="Enter address..." required></textarea>

        <label for="department_name">Department Name</label>
        <input list="departments" id="department_name" name="department_name" placeholder="Enter or select department" required>
        <datalist id="departments">
            <?php foreach ($departments as $dep): ?>
                <option value="<?php echo htmlspecialchars($dep); ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <label for="speciality">Speciality</label>
        <input type="text" id="speciality" name="speciality" placeholder="Cardiology, Pediatrics, etc." required>

        <label for="qualification">Qualification</label>
        <input type="text" id="qualification" name="qualification" placeholder="MBBS, MD, FRCP, etc." required>

        <label for="consultant_fee">Consultation Fee</label>
        <input type="text" id="consultant_fee" name="consultant_fee" placeholder="Rs. 5000" required>

        <label for="hospital_name">Hospital Name</label>
        <input type="text" id="hospital_name" name="hospital_name" placeholder="National Hospital Colombo" required>

        <label for="experience">Experience (in years)</label>
        <input type="number" id="experience" name="experience" min="0" placeholder="5" required>

        <label for="profile">Profile / Description</label>
        <textarea id="profile" name="profile" rows="4" placeholder="Enter a short description..." required></textarea>

        <button type="submit" name="add_doctor">Add Doctor</button>
    </form>

    <!-- ================================
         BACK LINKS
    ================================ -->
    <div class="back-link">
        <a href="admin_dashboard.php">⬅️ Go Back to Dashboard</a> <br>
        <a href="manage_doctors.php">⬅️ Back to Manage Doctors</a>
    </div>
</div>

<script>
// ================================
// JS: ENSURE DR. PREFIX FOR NAME
// ================================
document.getElementById('name').addEventListener('blur', function() {
    let val = this.value.trim();
    if (val && !val.toLowerCase().startsWith('dr.')) {
        val = 'Dr. ' + val;
    }
    // Capitalize first letter after Dr.
    this.value = val.replace(/(^dr\.\s*)([a-z])/, (m, prefix, letter) => prefix + letter.toUpperCase());
});

// ================================
// JS: FORMAT CONSULTANT FEE VISUALLY
// ================================
document.getElementById('consultant_fee').addEventListener('blur', function() {
    let val = this.value.replace(/[^\d]/g,'');
    if(val) this.value = 'Rs. ' + val;
});
</script>
</body>
</html>

<?php $conn->close(); ?>
