<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =======================
// SESSION CHECK: Admin only
// =======================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// =======================
// GET DOCTOR ID FROM URL
// =======================
if (!isset($_GET['doctor_id'])) {
    echo '<script>alert("No doctor ID specified."); window.location.href="manage_doctors.php";</script>';
    exit;
}

$doctor_id = intval($_GET['doctor_id']);
$success = false;
$error = false;
$message = "";

// =======================
// FETCH EXISTING DOCTOR DATA
// =======================
$stmt = $conn->prepare("SELECT name, speciality, qualification, hospital_name, experience, profile FROM doctors WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo '<script>alert("Doctor not found."); window.location.href="manage_doctors.php";</script>';
    exit;
}

$doctor = $result->fetch_assoc();
$stmt->close();

// =======================
// ENSURE NAME ALWAYS HAS DR. PREFIX
// =======================
if (stripos($doctor['name'], 'Dr.') !== 0) {
    $doctor['name'] = 'Dr. ' . ucfirst($doctor['name']);
}

// =======================
// HANDLE FORM SUBMISSION
// =======================
if (isset($_POST['update_doctor'])) {
    $name = trim($_POST['name']);
    $speciality = trim($_POST['speciality']);
    $qualification = trim($_POST['qualification']);
    $hospital_name = trim($_POST['hospital_name']);
    $experience = trim($_POST['experience']);
    $profile = trim($_POST['profile']);

    // Auto-prefix "Dr." if not already added
    if (stripos($name, 'Dr.') !== 0) {
        $name = 'Dr. ' . ucfirst($name);
    }

    $stmt = $conn->prepare("
        UPDATE doctors 
        SET name = ?, speciality = ?, qualification = ?, hospital_name = ?, experience = ?, profile = ? 
        WHERE doctor_id = ?
    ");
    $stmt->bind_param("ssssisi", $name, $speciality, $qualification, $hospital_name, $experience, $profile, $doctor_id);

    if ($stmt->execute()) {
        $success = true;
        $message = "Doctor updated successfully!";
        $doctor['name'] = $name; // Update form value
        $doctor['speciality'] = $speciality;
        $doctor['qualification'] = $qualification;
        $doctor['hospital_name'] = $hospital_name;
        $doctor['experience'] = $experience;
        $doctor['profile'] = $profile;
    } else {
        $error = true;
        $message = "Error updating doctor: " . $stmt->error;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Doctor | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body { font-family: 'Roboto', sans-serif; background: linear-gradient(90deg, #0077b6, #0096c7); padding: 40px 20px; }
.container { max-width: 650px; margin: auto; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 15px 40px rgba(0,0,0,0.3); animation: fadeIn 0.8s ease; }
@keyframes fadeIn { from {opacity:0; transform:translateY(-20px);} to {opacity:1; transform:translateY(0);} }
h1 { text-align: center; color: #023e8a; margin-bottom: 25px; }
form label { display:block; margin:10px 0 5px; font-weight:500; color:#333; }
form input, form textarea { width:100%; padding:12px; border-radius:8px; border:1px solid #ccc; font-size:16px; margin-bottom:15px; transition:0.3s; }
form input:focus, form textarea:focus { border-color:#0096c7; outline:none; }
button { width:100%; padding:12px; background:linear-gradient(90deg,#0077b6,#0096c7); color:#fff; border:none; border-radius:8px; font-size:16px; cursor:pointer; transition:0.3s; }
button:hover { background:linear-gradient(90deg,#0096c7,#00b4d8); }
.message { text-align:center; padding:15px; border-radius:12px; margin-bottom:15px; font-size:16px; }
.success { background:linear-gradient(90deg,#0077b6,#0096c7); color:#fff; }
.error { background:linear-gradient(90deg,#e63946,#f06543); color:#fff; }
.back-link { text-align:center; margin-top:15px; }
.back-link a { color:#0077b6; text-decoration:none; font-weight:500; }
.back-link a:hover { text-decoration:underline; }
</style>
</head>
<body>

<div class="container">
    <h1>Edit Doctor</h1>

    <?php if ($success || $error): ?>
        <div class="message <?php echo $success ? 'success' : 'error'; ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label for="name">Doctor Name</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($doctor['name']); ?>" required>

        <label for="speciality">Speciality</label>
        <input type="text" id="speciality" name="speciality" value="<?= htmlspecialchars($doctor['speciality']); ?>" required>

        <label for="qualification">Qualification</label>
        <input type="text" id="qualification" name="qualification" value="<?= htmlspecialchars($doctor['qualification']); ?>" required>

        <label for="hospital_name">Hospital Name</label>
        <input type="text" id="hospital_name" name="hospital_name" value="<?= htmlspecialchars($doctor['hospital_name']); ?>" required>

        <label for="experience">Experience (in years)</label>
        <input type="number" id="experience" name="experience" min="0" value="<?= htmlspecialchars($doctor['experience']); ?>" required>

        <label for="profile">Profile / Description</label>
        <textarea id="profile" name="profile" rows="4" required><?= htmlspecialchars($doctor['profile']); ?></textarea>

        <button type="submit" name="update_doctor">Update Doctor</button>
    </form>

    <div class="back-link">
        <a href="manage_doctors.php">⬅️ Back to Manage Doctors</a>
    </div>
</div>

<script>
// Auto-prefix “Dr.” when admin leaves the name field
document.getElementById('name').addEventListener('blur', function() {
    let val = this.value.trim();
    if (val && !val.toLowerCase().startsWith('dr.')) {
        val = 'Dr. ' + val;
    }
    // Capitalize the first letter of actual name
    this.value = val.replace(/(^Dr\.\s*)([a-z])/, (match, prefix, letter) => prefix + letter.toUpperCase());
});
</script>

</body>
</html>

<?php $conn->close(); ?>
