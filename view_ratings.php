<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =====================================
//       SESSION & ACCESS CONTROL
// =====================================
if (!isset($_SESSION['user_id'])) {
    echo '<script>alert("Please log in to access this page."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'])); 
$ratings = [];
$message = "";
$stmt = false; // Initialize $stmt to false

// =====================================
//       SQL SETUP BASED ON ROLE (SWITCH STATEMENT)
// =====================================
switch ($role) {
    case 'doctor':
        // --- DOCTOR VIEW: Only see ratings left for themselves ---
        
        $d_stmt = $conn->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
        $d_stmt->bind_param("i", $user_id);
        $d_stmt->execute();
        $doctor_result = $d_stmt->get_result();
        $d_stmt->close();
        
        if ($doctor_result->num_rows > 0) {
            $doctor_data = $doctor_result->fetch_assoc();
            $doc_id = $doctor_data['doctor_id'];
            
            // Fetch ratings specific to this doctor
            $sql = "
                SELECT 
                    r.rating, r.comment, r.created_at, r.doctor_id, 
                    p_u.profile_pic AS patient_profile_pic, 
                    p_u.full_name AS patient_name,
                    d.name AS doctor_name, 
                    d.speciality AS doctor_speciality,
                    d_u.profile_pic AS doctor_profile_pic
                FROM 
                    doctor_ratings r
                JOIN 
                    doctors d ON r.doctor_id = d.doctor_id
                JOIN 
                    users d_u ON d.user_id = d_u.user_id
                JOIN 
                    users p_u ON r.user_id = p_u.user_id
                WHERE 
                    r.doctor_id = ?
                ORDER BY r.created_at DESC
            ";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("i", $doc_id);
            }
        } 
        break;

    case 'patient':
    case 'admin':
        // --- PATIENT/ADMIN VIEW: View all ratings (with doctor_id) ---
        $sql = "
            SELECT 
                r.rating, r.comment, r.created_at, r.doctor_id, 
                d.name AS doctor_name, 
                d.speciality AS doctor_speciality,
                d_u.profile_pic AS doctor_profile_pic,
                p_u.full_name AS patient_name,
                p_u.profile_pic AS patient_profile_pic
            FROM 
                doctor_ratings r
            JOIN 
                doctors d ON r.doctor_id = d.doctor_id
            JOIN 
                users d_u ON d.user_id = d_u.user_id
            JOIN 
                users p_u ON r.user_id = p_u.user_id 
            ORDER BY d.name, r.created_at DESC
        ";
        $stmt = $conn->prepare($sql);
        break;
}

// =====================================
//       FETCH RATINGS
// =====================================
if ($stmt) {
    if (!$stmt->execute()) {
        $message = "Database Error: Could not retrieve ratings. " . $stmt->error;
    } else {
        $ratings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
}

// Determine dashboard link based on role
if ($role == 'admin') {
    $dashboard_link = 'admin_dashboard.php';
} elseif ($role == 'doctor') {
    $dashboard_link = 'doctor_dashboard.php';
} else { 
    $dashboard_link = 'patient_dashboard.php';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Ratings | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
/* --- General Styles --- */
/* Body setup: font, gradient background, text color, and vertical scroll */
body { 
    font-family: 'Poppins', sans-serif; 
    margin: 0; 
    background: linear-gradient(135deg, #0077b6, #00b4d8); 
    color: #333; 
    overflow-y: scroll;
}

/* Main container for content with padding, shadow, rounded corners, and entrance animation */
.container { 
    max-width: 900px; 
    margin: 40px auto; 
    padding: 20px; 
    background: #fff; 
    border-radius: 15px; 
    box-shadow: 0px 10px 35px rgba(0,0,0,0.2); 
    position: relative;
    opacity: 0; /* initial hidden state for animation */
    transform: translateY(20px); /* initial position for slide effect */
    animation: slideIn 0.8s ease-out 0.2s forwards; /* triggers slide-in effect */
}

/* Keyframes for sliding in the container */
@keyframes slideIn {
    to { opacity: 1; transform: translateY(0); }
}

/* Page title styling */
h1 { 
    text-align: center; 
    color: #023e8a; 
    margin-bottom: 25px; 
}

/* Back button style with hover effect */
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

/* Generic message box for alerts, errors, etc. */
.message { 
    text-align: center; 
    padding: 15px; 
    border-radius: 12px; 
    margin-bottom: 20px; 
    font-size: 16px; 
    background: linear-gradient(90deg, #f06543, #e63946);
    color: #fff; 
    box-shadow: 0 10px 30px rgba(0,0,0,0.2); 
}

/* Fade-in and slide-up animation keyframes for rating cards */
@keyframes fadeInSlideUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

/* --- Rating Card Specific Styles --- */
/* Base card styling: background, border, padding, shadow, and transition effects */
.rating-card {
    background: #f8f8f8; 
    border: 1px solid #eee; 
    padding: 20px; 
    margin-bottom: 20px; 
    border-radius: 10px;
    display: flex; 
    gap: 20px; 
    align-items: flex-start; 
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out, background 0.3s;
    opacity: 0; 
    transform: translateY(30px); /* initial hidden state */
}

/* Animation trigger when card comes into view */
.rating-card.in-view { 
    animation: fadeInSlideUp 0.8s ease-out forwards; 
}

/* Hover effect: slight zoom and shadow enhancement */
.rating-card:hover { 
    transform: scale(1.02); 
    box-shadow: 0 12px 30px rgba(0,0,0,0.2); 
    background: #f1f9ff; 
}

/* Container for profile images (reviewer & reviewed) */
.rating-profiles {
    display: flex;
    flex-direction: column; /* stack vertically */
    align-items: center;
    gap: 15px; /* spacing between images */
}

/* Base profile image styling */
.profile-img {
    width: 60px; 
    height: 60px; 
    border-radius: 50%; 
    object-fit: cover; 
    border: 2px solid #0077b6;
    transition: transform 0.3s ease-in-out, border-color 0.3s; 
}

/* Doctor-specific profile picture styling */
.doctor-profile-img {
    border-color: #e63946; /* distinct color */
    box-shadow: 0 0 10px rgba(230, 57, 70, 0.4);
}

/* Hover effect for profile images */
.rating-card:hover .profile-img {
    transform: scale(1.4); /* zoom effect */
    border-color: #00b4d8;
}
.rating-card:hover .doctor-profile-img {
    transform: scale(1.0);
    border-color: #f06543;
}

/* Content inside the rating card */
.rating-content { flex-grow: 1; }

/* Meta info (reviewer/reviewed) with spacing */
.rating-meta { 
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    margin-bottom: 10px; 
}
.rating-source, .rating-target { font-size: 14px; color: #555; }
.rating-source strong { color: #023e8a; }
.rating-target strong { color: #e63946; }

/* Star rating display styling */
.star-display { font-size: 1.5rem; color: #ccc; letter-spacing: 2px; }
.star-display span.filled { color: #ffc107; transition: color 0.3s; }

/* Comment box styling inside rating card */
.rating-comment {
    background: #fff; 
    padding: 10px; 
    border-radius: 5px; 
    border-left: 4px solid #0077b6;
    margin-top: 10px; 
    font-style: italic; 
    transition: background 0.3s;
}
</style>

</head>
<body>

<div class="container">
    <!-- Back button to the appropriate dashboard -->
    <a href="<?= $dashboard_link ?>" class="back-btn">⬅ Back to Dashboard</a>

    <!-- Page title varies based on user role -->
    <?php if ($role == 'patient' || $role == 'admin'): ?>
        <h1>All Doctor Ratings</h1>
    <?php else: ?>
        <h1>Ratings From Your Patients</h1>
    <?php endif; ?>

    <!-- Display any status messages -->
    <?php if ($message) echo '<div class="message">' . htmlspecialchars($message) . '</div>'; ?>

    <!-- If no ratings and no message, show fallback text -->
    <?php if (empty($ratings) && empty($message)): ?>
        <div class="message">No ratings found under this criteria.</div>

    <!-- Loop through all ratings if available -->
    <?php elseif (!empty($ratings)): ?>
        <?php foreach ($ratings as $rating): ?>
            <?php
            // Extract and sanitize all rating info
            $source_name = htmlspecialchars($rating['patient_name']);
            $source_pic = htmlspecialchars($rating['patient_profile_pic'] ?? 'images/default_profile.png');
            $target_name = htmlspecialchars($rating['doctor_name']);
            $target_speciality = htmlspecialchars($rating['doctor_speciality']);
            $target_doc_id = htmlspecialchars($rating['doctor_id']); // Doctor ID for admin
            $target_pic = htmlspecialchars($rating['doctor_profile_pic'] ?? 'images/default_profile.png'); // Doctor profile image
            $stars = $rating['rating']; 

            // Generate HTML for star rating (★ filled, ☆ empty)
            $star_html = '<div class="star-display">';
            for ($i = 1; $i <= 5; $i++) {
                $star_html .= $i <= $stars ? '<span class="filled">★</span>' : '<span>☆</span>';
            }
            $star_html .= '</div>';
            ?>

            <!-- Single rating card -->
            <div class="rating-card scroll-fade">
                <!-- Profile images stacked vertically -->
                <div class="rating-profiles">
                    <img src="<?= $source_pic ?>" alt="<?= $source_name ?> Profile" class="profile-img">
                    <img src="<?= $target_pic ?>" alt="<?= $target_name ?> Profile" class="profile-img doctor-profile-img">
                </div>
                
                <!-- Rating content -->
                <div class="rating-content">
                    <div class="rating-meta">
                        <!-- Patient (source) info -->
                        <div class="rating-source">
                            **Rated by** <strong><?= $source_name ?></strong>
                            <span style="display: block; font-size: 12px; color: #999;">on <?= date('M d, Y', strtotime($rating['created_at'])) ?></span>
                        </div>
                        
                        <!-- Doctor (target) info -->
                        <div class="rating-target">
                            **For Doctor** <strong><?= $target_name ?></strong>
                            <span style="display: block; font-size: 12px; color: #999;">
                                <?= $target_speciality ?>
                                <?php if ($role == 'admin'): // Admin sees doctor ID ?>
                                    <br>**(Doctor_ID: <?= $target_doc_id ?>)**
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Star rating -->
                    <?= $star_html ?>

                    <!-- Patient comment -->
                    <div class="rating-comment">
                        <?= nl2br(htmlspecialchars($rating['comment'])) ?>
                    </div>
                </div>
            </div>

        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Intersection Observer to animate cards when they enter viewport -->
<script>
document.addEventListener('DOMContentLoaded', (event) => {
    const fadeElements = document.querySelectorAll('.rating-card');
    const observerOptions = { root: null, rootMargin: '0px', threshold: 0.1 };

    const observerCallback = (entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('in-view'); // triggers CSS fade/slide
                observer.unobserve(entry.target); // stop observing once visible
            }
        });
    };

    const observer = new IntersectionObserver(observerCallback, observerOptions);
    fadeElements.forEach(element => { observer.observe(element); });
});
</script>

</body>
</html>

<?php $conn->close(); // Close database connection ?>
