<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =====================================
//        SESSION CHECK
// =====================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    echo '<script>alert("Access denied. Patients only."); window.location.href="login.php";</script>';
    exit;
}

$patient_id = $_SESSION['user_id']; // logged-in patient
$message = ""; // success/error messages

// =====================================
//     HANDLE RATING FORM SUBMISSION
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rating'])) {
    $doctor_id = intval($_POST['doctor_id']);
    $patient_id_post = intval($_POST['patient_id']); // should match logged-in patient
    $stars = intval($_POST['stars']);
    $comment = trim($_POST['comment']);

    // --- NEW CHECK: Doctor Selection Validation ---
    if (empty($doctor_id) || $doctor_id <= 0) {
        $message = "<div class='message error'>🛑 Please select a doctor from the list before submitting your rating.</div>";
    }
    // --- END NEW CHECK ---
    
    // Original Validation Checks (now chained after the doctor check)
    elseif (empty($patient_id_post) || empty($stars) || empty($comment)) {
        $message = "<div class='message error'>Please fill in all fields before submitting.</div>";
    } elseif ($patient_id_post != $patient_id) {
        $message = "<div class='message error'>Invalid patient information.</div>";
    } elseif ($stars < 1 || $stars > 5) {
        $message = "<div class='message error'>Invalid star rating value.</div>";
    } else {
        // Insert rating into database (uses patient_id from session, doctor_id from form)
        // Ensure your 'ratings' table has columns: patient_id, doctor_id, stars, comment, created_at
        $stmt = $conn->prepare("INSERT INTO doctor_ratings (user_id, doctor_id, rating, comment, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiis", $patient_id, $doctor_id, $stars, $comment);
        if ($stmt->execute()) {
            $message = "<div class='message success'>Rating submitted successfully!</div>";
        } else {
            $message = "<div class='message error'>Error submitting rating: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}

// =====================================
//        FETCH DOCTORS FOR PATIENT
// =====================================
$stmt = $conn->prepare("
    SELECT DISTINCT
        d.doctor_id,
        d.name,
        d.speciality,
        d.qualification,
        d.hospital_name,
        d.experience,
        u.user_id AS doc_user_id,
        u.profile_pic
    FROM appointments a
    INNER JOIN doctors d ON d.doctor_id = a.doctor_id
    INNER JOIN users u ON u.user_id = d.user_id
    WHERE a.user_id = ?
");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$doctors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Back to dashboard link
$dashboard_link = "patient_dashboard.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rate Doctors | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
/* ===================== GLOBAL STYLES ===================== */
body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background: linear-gradient(135deg, #0077b6, #00b4d8);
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

.back-btn,
.view-ratings-btn {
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

.back-btn:hover,
.view-ratings-btn:hover {
    background: #0096c7;
}

/* ===================== LAYOUT: DOCTORS + RATING FORM ===================== */
.wrapper {
    display: flex;
    gap: 20px;
}

/* LEFT PANEL: DOCTOR LIST */
.doctors {
    width: 35%;
    background: white;
    padding: 20px;
    border-radius: 15px;
    height: 600px;
    overflow-y: auto;
    box-shadow: 0px 10px 35px rgba(0,0,0,0.2);
}

.doctor-item {
    padding: 12px;
    border-bottom: 1px solid #ccc;
    cursor: pointer;
    display: flex;
    gap: 10px;
    align-items: center;
    transition: 0.3s;
}

.doctor-item:hover,
.doctor-item.selected {
    background: #0096c7;
    color: white;
}

.doctor-item img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    transition: 0.3s;
}

.doctor-item:hover img {
    transform: scale(1.4);
}

/* RIGHT PANEL: RATING FORM */
.rating-form {
    width: 65%;
    background: white;
    padding: 25px;
    border-radius: 15px;
    height: 600px;
    box-shadow: 0px 10px 35px rgba(0,0,0,0.2);
}

.rating-form h2 {
    margin-top: 0;
    color: #023e8a;
}

.rating-form label {
    display: block;
    margin-top: 15px;
    font-weight: 500;
    color: #555;
}

.rating-form textarea,
.rating-form button {
    width: 100%;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    margin-top: 5px;
    font-size: 16px;
}

.rating-form button {
    background: #0077b6;
    color: white;
    border: none;
    margin-top: 20px;
    cursor: pointer;
    transition: 0.3s;
}

.rating-form button:hover {
    background: #0096c7;
}

/* ===================== MESSAGE STYLES ===================== */
.message {
    text-align: center;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 20px;
    font-size: 16px;
}

.success {
    background: #bcdcff;          /* soft blue */
    border-left: 6px solid #0077b6;
    color: black;   
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2); /* subtle shadow */
    padding: 15px 20px; /* padding for content */
    border-radius: 8px; /* rounded corners for modern look */
    font-family: Arial, sans-serif; /* clean font */
    font-size: 16px; /* readable text */
    margin: 20px 0; /* spacing between alerts */
}

.error {
    background: #ffd4d4;
    border-left: 6px solid #e63946;
    color: black; 
}

/* ===================== STAR RATING ===================== */
.star-rating {
    font-size: 2.5rem;
    cursor: pointer;
    display: inline-block;
    color: #ccc;
    letter-spacing: 5px;
}

.star-rating span {
    transition: 0.2s;
}

.star-rating span.hover,
.star-rating span.selected {
    color: #000;
}
</style>

<script>
// Handle doctor click to show rating form
function selectDoctor(doctorId, doctorName, element) {
    // Update hidden input and display name
    document.getElementById('doctor_id').value = doctorId;
    document.getElementById('doctor_name_display').innerText = doctorName;
    
    // Remove 'selected' class from all doctor items
    document.querySelectorAll('.doctor-item').forEach(item => {
        item.classList.remove('selected');
    });
    
    // Add 'selected' class to the clicked doctor item
    element.classList.add('selected');

    // Scroll to the rating form
    document.getElementById('rating-section').scrollIntoView({behavior: "smooth"});
}

// Star rating logic (must be placed before closing </body> tag)
document.addEventListener('DOMContentLoaded', () => {
    const stars = document.querySelectorAll('.star-rating span');
    const ratingInput = document.getElementById('stars_input');
    
    stars.forEach((star, index) => {
        // Hover effect
        star.addEventListener('mouseover', () => {
            stars.forEach((s, i) => s.classList.toggle('hover', i <= index));
        });
        
        star.addEventListener('mouseout', () => {
            stars.forEach(s => s.classList.remove('hover'));
        });
        
        // Click effect
        star.addEventListener('click', () => {
            const selectedValue = index + 1;
            ratingInput.value = selectedValue;
            
            // Set 'selected' class for persistent fill
            stars.forEach((s, i) => {
                s.classList.toggle('selected', i < selectedValue); // Use < selectedValue
                s.textContent = '★'; // Change outline star to filled star on click/select
            });
            // Reset stars after the selected point to outline
            for (let i = selectedValue; i < stars.length; i++) {
                stars[i].classList.remove('selected');
                stars[i].textContent = '☆';
            }
        });
    });

    // Handle initial state if form submission failed and stars value is present
    if (ratingInput.value) {
        const initialValue = parseInt(ratingInput.value);
        for (let i = 0; i < initialValue; i++) {
            stars[i].classList.add('selected');
            stars[i].textContent = '★';
        }
    }
});
</script>
</head>

<body>
<div class="container">

    <!-- ================= BACK & VIEW BUTTONS ================= -->
    <a href="<?= $dashboard_link ?>" class="back-btn">⬅ Back to Dashboard</a>
    <a href="view_ratings.php" class="view-ratings-btn">View All Ratings</a>

    <!-- ================= PAGE TITLE ================= -->
    <h1>Rate Your Doctors</h1>

    <!-- ================= SYSTEM MESSAGE ================= -->
    <?php if ($message): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>

    <!-- ================= CHECK IF DOCTORS ARE AVAILABLE ================= -->
    <?php if (count($doctors) == 0): ?>
        <div class="message error">
            You haven't had any appointments with doctors to provide ratings.
        </div>
    <?php else: ?>

        <!-- ================= DOCTOR LIST + RATING FORM ================= -->
        <div class="wrapper">

            <!-- =============== LEFT PANEL: DOCTOR LIST =============== -->
            <div class="doctors">
                <h3>Your Doctors</h3>
                <?php foreach ($doctors as $doc): ?>
                    <div class="doctor-item" 
                         onclick="selectDoctor('<?= $doc['doctor_id'] ?>', '<?= htmlspecialchars($doc['name']) ?>', this)">
                        <img src="<?= htmlspecialchars($doc['profile_pic']) ?>" alt="Profile">
                        <div>
                            <strong><?= htmlspecialchars($doc['name']) ?></strong>
                            <div style="font-size:12px;">
                                <?= htmlspecialchars($doc['speciality']) ?><br>
                                <?= htmlspecialchars($doc['qualification']) ?><br>
                                <?= htmlspecialchars($doc['hospital_name']) ?><br>
                                Experience: <?= htmlspecialchars($doc['experience']) ?> yrs
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- =============== RIGHT PANEL: RATING FORM =============== -->
            <div class="rating-form" id="rating-section">
                <h2>
                    Rate Doctor: <span id="doctor_name_display">Select a doctor from the list</span>
                </h2>

                <form method="POST">
                    <!-- Hidden inputs to store selected doctor and patient -->
                    <input type="hidden" name="doctor_id" id="doctor_id" required>
                    <input type="hidden" name="patient_id" value="<?= $patient_id ?>" required>

                    <!-- Star Rating -->
                    <label for="stars">Rating (Click on a star)</label>
                    <div class="star-rating">
                        <span data-value="1">☆</span>
                        <span data-value="2">☆</span>
                        <span data-value="3">☆</span>
                        <span data-value="4">☆</span>
                        <span data-value="5">☆</span>
                    </div>
                    <input type="hidden" name="stars" id="stars_input" required>

                    <!-- Comment -->
                    <label for="comment">Comment</label>
                    <textarea name="comment" id="comment" rows="5" placeholder="Write your feedback..." required></textarea>

                    <!-- Submit Button -->
                    <button type="submit" name="submit_rating">Submit Rating</button>
                </form>
            </div>

        </div> <!-- End of wrapper -->

    <?php endif; ?>

</div> <!-- End of container -->
</body>
</html>

<?php $conn->close(); ?>