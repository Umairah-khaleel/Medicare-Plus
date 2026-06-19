<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =====================================================
//                  SESSION CHECK
// =====================================================
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role']; // doctor, patient, admin

$success_msg = '';
$error_msg = '';

// =====================================================
//              HANDLE PRESCRIPTION SUBMISSION
// =====================================================
if (isset($_POST['send_prescription']) && $role == 'doctor') {

    $receiver_id = intval($_POST['receiver_id']);
    $prescription_text = trim($_POST['prescription_text']);

    if (!empty($prescription_text)) {
        $stmt = $conn->prepare("
            INSERT INTO prescriptions (sender_id, receiver_id, prescription_text)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iis", $user_id, $receiver_id, $prescription_text);

        if ($stmt->execute()) {
            $success_msg = "Prescription sent successfully.";
        } else {
            $error_msg = "Error sending prescription. Please try again.";
        }
        $stmt->close();
    } else {
        $error_msg = "Prescription text cannot be empty.";
    }
}

// =====================================================
//              FETCH SEARCH TERM FOR ADMIN
// =====================================================
$search = '';
if ($role == 'admin' && isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// =====================================================
//              FETCH PRESCRIPTIONS
// =====================================================
$prescriptions = [];
$doctor_name = '';
$patients = [];

if ($role == 'doctor') {
    // Get doctor name
    $stmt_doctor = $conn->prepare("SELECT name FROM doctors WHERE user_id = ?");
    $stmt_doctor->bind_param("i", $user_id);
    $stmt_doctor->execute();
    $stmt_doctor->bind_result($doctor_name);
    $stmt_doctor->fetch();
    $stmt_doctor->close();

    // Fetch doctor prescriptions
    $stmt = $conn->prepare("
        SELECT p.*, u.full_name AS patient_name
        FROM prescriptions p
        INNER JOIN users u ON u.user_id = p.receiver_id
        INNER JOIN appointments a ON a.user_id = u.user_id
        WHERE p.sender_id = ? AND a.doctor_id = (
            SELECT doctor_id FROM doctors WHERE user_id = ?
        )
        ORDER BY p.created_at DESC
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $prescriptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Fetch patients for dropdown
    $patients_stmt = $conn->prepare("
        SELECT u.user_id, u.full_name
        FROM users u
        INNER JOIN appointments a ON a.user_id = u.user_id
        INNER JOIN doctors d ON d.doctor_id = a.doctor_id
        WHERE d.user_id = ?
    ");
    $patients_stmt->bind_param("i", $user_id);
    $patients_stmt->execute();
    $patients = $patients_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $patients_stmt->close();

} elseif ($role == 'patient') {
    // Patient sees prescriptions sent to them
    $stmt = $conn->prepare("
        SELECT p.*, d.name AS doctor_name, d.speciality, d.hospital_name, d.experience AS years_of_experience, d.qualification
        FROM prescriptions p
        INNER JOIN doctors d ON d.user_id = p.sender_id
        INNER JOIN appointments a ON a.doctor_id = d.doctor_id
        WHERE p.receiver_id = ? AND a.user_id = ?
        ORDER BY p.created_at DESC
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $prescriptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} elseif ($role == 'admin') {
    // Admin sees all prescriptions with optional search
    if (!empty($search)) {
        $search_param = "%$search%";
        $stmt = $conn->prepare("
            SELECT p.*, d.name AS doctor_name, d.doctor_id, d.speciality, u2.full_name AS patient_name, u2.user_id AS patient_user_id
            FROM prescriptions p
            INNER JOIN doctors d ON d.user_id = p.sender_id
            INNER JOIN users u2 ON u2.user_id = p.receiver_id
            WHERE d.name LIKE ? OR d.doctor_id LIKE ?
            ORDER BY p.created_at DESC
        ");
        $stmt->bind_param("ss", $search_param, $search_param);
        $stmt->execute();
        $prescriptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $stmt = $conn->query("
            SELECT p.*, d.name AS doctor_name, d.doctor_id, d.speciality, u2.full_name AS patient_name, u2.user_id AS patient_user_id
            FROM prescriptions p
            INNER JOIN doctors d ON d.user_id = p.sender_id
            INNER JOIN users u2 ON u2.user_id = p.receiver_id
            ORDER BY p.created_at DESC
        ");
        $prescriptions = $stmt->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Prescriptions | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;  
    margin: 0;                           
    background: linear-gradient(135deg,#0077b6,#00b4d8); 
    color: #023e8a;                      
}
.container { 
    max-width: 1100px;   
    margin: 40px auto;   
    padding: 20px;       
}
h1 { 
    text-align: center;  
    color: white;        
    margin-bottom: 25px; 
}
.back-btn { 
    display: inline-block;      
    margin-bottom: 15px;        
    padding: 10px 15px;         
    background: #023e8a;        
    color: #fff;                
    text-decoration: none;     
    border-radius: 8px;         
    font-weight: 600;           
    transition: 0.3s;         
}
.back-btn:hover { 
    background: #0096c7;      
}
.prescription-form, .prescription-list { 
    background: white;                                
    padding: 20px;                                     
    border-radius: 15px;                              
    box-shadow: 0px 10px 35px rgba(0,0,0,0.2);        
    margin-bottom: 30px;                               
}
.prescription-form input, 
.prescription-form textarea, 
.prescription-form select { 
    width: 100%;             
    padding: 10px;           
    margin-bottom: 10px;     
    border-radius: 8px;      
    border: 1px solid #ccc;  
}
.prescription-form button { 
    padding: 10px 15px;       
    border: none;            
    border-radius: 8px;       
    background: #0096c7;      
    color: white;             
    cursor: pointer;          
}
.prescription-form button:hover { 
    background: #00b4d8;      
}
.prescription-item { 
    border-bottom: 1px solid #ccc;  
    padding: 12px 0;               
}
.prescription-item:last-child { 
    border-bottom: none;           
}
.prescription-item strong { 
    font-size: 16px;                
}
.prescription-item small { 
    font-size: 12px;                
    color: #555;                    
}
.message { 
    padding: 10px;                  
    border-radius: 8px;             
    margin-bottom: 15px;            
}
.success { 
    background: #d4edda;            
    color: #155724;                
}
.error { 
    background: #f8d7da;            
    color: #721c24;                 
}
/*colours for the prescriptions*/
.prescription-list .prescription-item{
    background-color: #d0e7ff; /* pastel blue */
}
.prescription-item {
    border-bottom: 1px solid #ccc;
    padding: 12px 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border-radius: 10px; /* optional, for smoother look */
    margin-bottom: 18px; /* adds gap below each prescription */
}
/*zoom in effect*/
.prescription-item:hover {
    transform: scale(1.03); /* slightly zoom in */
    box-shadow: 0px 8px 25px rgba(0, 0, 0, 0.2);
}
/* Search form styling */
.search-form { 
    display: flex; 
    align-items:center; 
    flex:1; 
    margin-left: 10px; 
    margin-bottom: 20px; 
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
    background: linear-gradient(90deg, #005f8a, #007299);
; 
    color:#fff; 
}

.search-form button:hover { 
    background: linear-gradient(90deg, #0096c7, #00b4d8); 
}
</style>
</head>
<body>
<div class="container">

    <!-- BACK BUTTON -->
    <a href="<?= ($role=='admin')?'admin_dashboard.php':(($role=='doctor')?'doctor_dashboard.php':'patient_dashboard.php') ?>" 
       class="back-btn">⬅ Back to Dashboard</a>

    <!-- PAGE TITLE -->
    <h1>Prescriptions</h1>

    <!-- MESSAGES -->
    <?php if (!empty($success_msg)): ?>
        <div class="message success"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="message error"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <!-- ADMIN SEARCH FORM -->
    <?php if ($role=='admin'): ?>
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Search by Doctor ID or Doctor Name"
                   value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Search</button>
        </form>
    <?php endif; ?>

    <!-- DOCTOR PRESCRIPTION FORM -->
    <?php if ($role == 'doctor'): ?>
        <div class="prescription-form">
            <h3>Send Prescription</h3>
            <form method="POST">
                <label>Select Patient (User ID)</label>
                <select name="receiver_id" required>
                    <option value="">-- Select Patient --</option>
                    <?php foreach ($patients as $p): ?>
                        <option value="<?= $p['user_id'] ?>"><?= htmlspecialchars($p['full_name']." (".$p['user_id'].")") ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Prescription Text</label>
                <textarea name="prescription_text" rows="12"></textarea>

                <button type="submit" name="send_prescription">Send Prescription</button>
            </form>
        </div>

        <script>
        const patientSelect = document.querySelector('select[name="receiver_id"]');
        const prescriptionTextarea = document.querySelector('textarea[name="prescription_text"]');
        const doctorName = <?= json_encode($doctor_name) ?>;

        const template = `Prescription
${doctorName}
Patient:

Diagnosis:

Medications:

Instructions:

Follow-up in 7 days or sooner if symptoms worsen`;

        prescriptionTextarea.value = template;

        patientSelect.addEventListener('change', () => {
            const patientName = patientSelect.options[patientSelect.selectedIndex].text;
            prescriptionTextarea.value = `Prescription
${doctorName}
Patient: ${patientName}

Diagnosis:

Medications:

Instructions:

Follow-up in 7 days or sooner if symptoms worsen`;
        });
        </script>
    <?php endif; ?>

    <!-- PRESCRIPTION LIST -->
    <div class="prescription-list">
        <h3>
            <?= ($role=='patient') ? 'Your Prescriptions' : (($role=='doctor') ? 'Sent Prescriptions' : 'All Prescriptions') ?>
        </h3>

        <?php if (empty($prescriptions)): ?>
            <p style="text-align:center; font-weight:bold;">
                <?php
                if (!empty($search)) {
                    echo '<span style="color:#e63946;">No search results found for "<strong>' . htmlspecialchars($search) . '</strong>"</span>';
                } else {
                    echo '<span style="color:#1d4ed8;">No prescriptions found.</span>';
                }
                ?>
            </p>
        <?php else: ?>
            <?php foreach ($prescriptions as $p): ?>
                <div class="prescription-item">
                    <?php if ($role=='patient'): ?>
                        <strong>Doctor: <?= htmlspecialchars($p['doctor_name']) ?></strong><br>
                        <small>
                            Hospital: <?= htmlspecialchars($p['hospital_name'] ?? '') ?> | 
                            Experience: <?= htmlspecialchars($p['years_of_experience'] ?? '') ?> yrs | 
                            Qualification: <?= htmlspecialchars($p['qualification'] ?? '') ?>
                        </small><br>

                    <?php elseif ($role=='doctor'): ?>
                        <strong>Patient: <?= htmlspecialchars($p['patient_name'] . " (" . $p['receiver_id'] . ")") ?></strong><br>

                    <?php else: ?>
                        <strong>
                            Doctor: <?= htmlspecialchars($p['doctor_name']) ?> 
                            (Doctor ID: <?= $p['doctor_id'] ?> | Speciality: <?= htmlspecialchars($p['speciality']) ?>)
                        </strong><br>
                        <strong>
                            Patient: <?= htmlspecialchars($p['patient_name']) ?> 
                            (User ID: <?= $p['patient_user_id'] ?>)
                        </strong><br>
                    <?php endif; ?>

                    <small>Sent at: <?= $p['created_at'] ?></small><br>
                    <p><?= nl2br(htmlspecialchars($p['prescription_text'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
