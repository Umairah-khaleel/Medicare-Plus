<?php
// ================================
// START SESSION & DB CONNECTION
// ================================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ================================
// ROLE CHECK — DOCTOR ONLY
// ================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    echo '<script>alert("Access denied. Doctors only."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$message = "";

// ================================
// FETCH DOCTOR ID
// ================================
$stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$doctor_result = $stmt->get_result();

if ($doctor_result->num_rows < 1) {
    die("Doctor not found.");
}

$doctor = $doctor_result->fetch_assoc();
$doctor_id = $doctor['doctor_id'];
$stmt->close();


// ================================
// FETCH DOCTOR'S OWN PATIENTS
// ================================
$stmt = $conn->prepare("
    SELECT DISTINCT u.user_id, u.full_name
    FROM appointments a
    INNER JOIN users u ON a.user_id = u.user_id
    WHERE a.doctor_id = ? AND u.role='patient'
    ORDER BY u.full_name ASC
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$patients = $stmt->get_result();
$stmt->close();


// ================================
// FILE UPLOAD — ONLY DOCTOR'S OWN FILES
// ================================
if (isset($_POST['upload']) && isset($_FILES['file'])) {

    $patient_id = $_POST['patient_id'];
    $file = $_FILES['file'];

    // No file selected
    if ($file['error'] !== 0) {
        $message = "❌ Please select a valid file.";
    } else {

        // Confirm the patient actually belongs to this doctor
        $checkP = $conn->prepare("
            SELECT * FROM appointments
            WHERE user_id = ? AND doctor_id = ?
        ");
        $checkP->bind_param("ii", $patient_id, $doctor_id);
        $checkP->execute();
        $pResult = $checkP->get_result();
        $checkP->close();

        if ($pResult->num_rows < 1) {
            // Prevent uploading files for another doctor's patient
            $message = "❌ You cannot upload files for a patient who is not assigned to you.";
        } else {

            // Safe file upload logic
            $fileName = time() . "_" . basename($file['name']); // Prevent duplicate names
            $targetDir = "uploads/";

            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $targetFilePath = $targetDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {

                $stmt = $conn->prepare("
                    INSERT INTO files (file_name, file_path, uploaded_by, uploaded_for)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param("ssii", $fileName, $targetFilePath, $user_id, $patient_id);

                $message = $stmt->execute()
                    ? "File uploaded successfully!"
                    : "❌ Database error: " . $stmt->error;

                $stmt->close();
            } else {
                $message = "❌ Error uploading the file.";
            }
        }
    }
}


// ================================
// FETCH ONLY FILES UPLOADED BY THIS DOCTOR
// ================================
$stmt = $conn->prepare("
    SELECT f.*, u.full_name AS patient_name
    FROM files f
    INNER JOIN users u ON f.uploaded_for = u.user_id
    WHERE f.uploaded_by = ?        -- only files uploaded BY THIS DOCTOR
    ORDER BY f.uploaded_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$files = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Files Management</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<style>
/* ============================================================
   BACK BUTTON
   ============================================================ */
.back-btn {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 15px;
    background: #023e8a;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 600;
    transition: 0.3s ease;
}

.back-btn:hover {
    background: #0096c7;
}

/* ============================================================
   BODY & MAIN CONTAINER
   ============================================================ */
body {
    font-family: Arial, sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 800px;
    margin: 0 auto;
    background: #ffffff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}

/* ============================================================
   HEADINGS
   ============================================================ */
h2, h3 {
    text-align: center;
    color: #03045e;
}

/* ============================================================
   FORM ELEMENTS
   ============================================================ */
form {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-top: 20px;
}

select,
input[type="file"],
button {
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 16px;
    width: 100%;
    box-sizing: border-box;
}

/* Submit button */
button {
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: white;
    border: none;
    cursor: pointer;
    transition: 0.3s ease;
}

button:hover {
    background: linear-gradient(90deg, #0096d6, #00b4ff);
}

/* ============================================================
   TABLE STYLING
   ============================================================ */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}

/* Table header */
th {
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: white;
}

/* Alternate row colors */
tr:nth-child(even) {
    background: linear-gradient(90deg, #cce7ff, #99d6ff);
}

/* ============================================================
   INFO MESSAGE (Used for: No files available)
   ============================================================ */
.message.info {
    background: #bcdcff;          /* soft blue */
    border-left: 6px solid #0077b6;
    color: #00325e;
    padding: 14px 18px;
    width: 90%;
    max-width: 600px;
    margin: 20px auto;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
}

/* ============================================================
   DOWNLOAD BUTTON
   ============================================================ */
a.download-btn {
    text-decoration: none;
    color: white;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 6px 12px;
    border-radius: 5px;
    transition: 0.3s ease;
}

a.download-btn:hover {
    background: linear-gradient(90deg, #0096d6, #00b4ff);
}
/* ============================================================
   SUCCESS & ERROR MESSAGES
   ============================================================ */

.message {
    padding: 14px 18px;
    margin: 20px auto;
    width: 90%;
    max-width: 600px;
    background: #bcdcff;          /* soft blue */
    text-align: center;
    font-size: 17px;
    font-weight: 600;

    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);

    animation: fadeIn 0.4s ease-in-out;
}

/* SUCCESS MESSAGE */
.message.success {
    background: #bcdcff;          /* soft blue */
    border-left: 6px solid #0077b6;
    color: #ffffff;    
}

/* ERROR MESSAGE */
.message.error {
    background: #ffd4d4;
    border-left: 6px solid #e63946;
    color: black; 
}

/* Fade-in animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-5px); }
    to { opacity: 1; transform: translateY(0); }
}
/* ============================================================
   RESPONSIVE DESIGN
   ============================================================ */
@media (max-width: 600px) {

    .container {
        padding: 20px;
        margin: 10px;
    }

    table, th, td {
        font-size: 14px;
    }

    button,
    select,
    input[type="file"] {
        font-size: 14px;
        padding: 10px;
    }
}
</style>
</head>
<body>
<div class="container">

    <!-- BACK BUTTON -->
    <a href="doctor_dashboard.php" class="back-btn">⬅ Go to Dashboard</a>

    <h2>Files Management</h2>

    <!-- UPLOAD FORM -->
    <h3>Upload Lab/Medical File for Patient</h3>

    <!-- MESSAGE -->
    <?php if($message != ""): ?>
        <div class="message <?= strpos($message,'❌') !== false ? 'error' : '' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form action="" method="post" enctype="multipart/form-data">
        <label>Select Patient:</label>
        <select name="patient_id" required>
            <option value="">--Select Patient--</option>
            <?php if($patients && $patients->num_rows>0): ?>
                <?php while($p=$patients->fetch_assoc()): ?>
                    <option value="<?= $p['user_id'] ?>"><?= htmlspecialchars($p['full_name']) ?></option>
                <?php endwhile; ?>
            <?php else: ?>
                <option value="">No patients assigned</option>
            <?php endif; ?>
        </select>

        <label>Select File:</label>
        <input type="file" name="file" required>

        <button type="submit" name="upload">Upload File</button>
    </form>

    <!-- FILES TABLE -->
    <h3>Uploaded Files</h3>
    <?php if($files && $files->num_rows>0): ?>
        <table>
            <tr>
                <th>File Name</th>
                <th>Patient</th>
                <th>Uploaded At</th>
                <th>Download</th>
            </tr>
            <?php while($row=$files->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['file_name']) ?></td>
                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                    <td><?= date("d M Y H:i", strtotime($row['uploaded_at'])) ?></td>
                    <td><a class="download-btn" href="<?= htmlspecialchars($row['file_path']) ?>" download>Download</a></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p class="message info">No files available.</p>
    <?php endif; ?>

</div>
</body>
</html>
