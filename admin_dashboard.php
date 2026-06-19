<?php
session_start();
include('includes/dbconnect.php');

// ==== SESSION CHECK ====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ==== FETCH ADMIN DETAILS ====
$query = "SELECT username,full_name, email, profile_pic FROM users WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

// Default profile picture if not uploaded
$profile_pic = !empty($admin['profile_pic']) ? $admin['profile_pic'] : 'images/default-admin.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* ===================== GLOBAL STYLES ===================== */
/* Base font, background gradient, and text color */
body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    color: #03045e;
}

/* Main content container */
.container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 20px;
}

/* ===================== PROFILE CARD ===================== */
/* Card for displaying user/doctor profiles */
.profile-card {
    background: #ffffff;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    padding: 40px;
    text-align: center;
    margin-bottom: 30px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

/* Profile image inside card */
.profile-card img {
    width: 170px;
    height: 170px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #00b4d8;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

/* Hover effect on card */
.profile-card:hover {
    transform: scale(1.05);
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

/* Hover effect on profile image */
.profile-card:hover img {
    transform: scale(1.2);
}

/* Edit button inside profile card */
.edit-btn {
    display: inline-block;
    background: linear-gradient(90deg, #00b4d8, #0096c7);
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    margin-top: 15px;
    font-weight: 600;
    transition: background 0.3s ease;
}

.edit-btn:hover {
    background: linear-gradient(90deg, #0096c7, #00b4d8);
}

/* ===================== ACTION PROMPT ===================== */
/* Highlight section prompting the user to take an action */
.action-prompt {
    text-align: center;
    background: #ffffff;
    padding: 25px 20px;
    margin: 30px 0;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    font-size: 1.2rem;
    color: #0077b6;
    font-weight: 600;
}

.action-prompt span {
    color: #fb8500;
    font-weight: 700;
}

/* ===================== DASHBOARD ===================== */
/* Dashboard page heading */
h1 {
    text-align: center;
    color: #023e8a;
    margin-bottom: 30px;
    font-size: 2.3rem;
}

/* ===================== DASHBOARD GRID ===================== */
/* Grid layout for dashboard cards */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr); /* 3 cards per row on desktop */
    gap: 25px;
}

/* Responsive adjustments */
@media (max-width: 992px) {
    .dashboard-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 600px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}

/* ===================== DASHBOARD CARDS ===================== */
/* Individual card in dashboard grid */
.card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 123, 255, 0.3);
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease, opacity 0.6s ease;
    opacity: 0;
    transform: translateY(50px); /* initial hidden position for animation */
}

/* Visible card animation */
.card.visible {
    opacity: 1;
    transform: translateY(0);
}

/* Hover effect on card */
.card:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 20px rgba(0, 123, 255, 0.5);
}

/* Card images */
.card img {
    width: 180px;
    height: 180px;
    margin-bottom: 15px;
    transition: transform 0.3s ease;
}

/* Image hover zoom */
.card:hover img {
    transform: scale(1.1);
}

/* Card title */
.card h3 {
    color: #0077b6;
    margin-bottom: 10px;
}

/* Card description */
.card p {
    color: #555;
    margin-bottom: 15px;
}

/* Card action link/button */
.card a {
    text-decoration: none;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: white;
    padding: 8px 18px;
    border-radius: 8px;
    font-weight: 600;
    transition: 0.3s;
}

/* Hover effect for card link */
.card a:hover {
    background: linear-gradient(90deg, #0096c7, #00b4d8);
}

/* ===================== FOOTER ===================== */
/* Footer styling */
footer {
    background-color: #03045e;
    color: white;
    padding: 40px 20px;
    text-align: left;
}

/* Footer inner container with columns */
.footer-container {
    display: flex;
    justify-content: space-around;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

/* Individual column in footer */
.footer-column {
    width: 250px;
    margin: 10px;
}

/* Footer headings */
.footer-column h3 {
    color: #00b4d8;
    margin-bottom: 15px;
}

/* Footer list styling */
.footer-column ul {
    list-style: none;
    padding: 0;
}

.footer-column ul li {
    margin-bottom: 8px;
}

/* Footer links */
.footer-column a {
    color: #90e0ef;
    text-decoration: none;
    transition: text-decoration 0.3s ease;
}

.footer-column a:hover {
    text-decoration: underline;
}

/* Social icons */
.social-icons a {
    color: white;
    margin-right: 10px;
    font-size: 20px;
    transition: color 0.3s ease;
}

.social-icons a:hover {
    color: #00b4d8;
}

/* Footer bottom section */
.footer-bottom {
    text-align: center;
    border-top: 1px solid #0077b6;
    padding-top: 15px;
}

.footer-bottom a {
    color: #90e0ef;
    text-decoration: none;
    margin: 0 8px;
}

.footer-bottom a:hover {
    text-decoration: underline;
}

/* ===================== MEDIA QUERIES ===================== */
@media (max-width: 768px) {
    .container { padding: 15px; }
    .profile-card { padding: 25px; }
}
</style>
</head>
<body>

<div class="container">
    <!-- ===================== ADMIN PROFILE ===================== -->
    <div class="profile-card">
        <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Admin Photo">
        <h2><?php echo htmlspecialchars($admin['full_name']); ?></h2>
        <div class="profile-details">
            <p><strong>User ID:</strong> <?php echo htmlspecialchars($user_id); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($admin['email']); ?></p>
        </div>
        <p>Welcome to the <strong>Admin Dashboard</strong>. Manage users, appointments, and uploaded files efficiently.</p>
        <a href="edit_profile.php" class="edit-btn">✏️ Edit Profile</a>
    </div>

    <!-- ===================== ACTION PROMPT ===================== -->
    <div class="action-prompt">
        Choose an administrative task to manage the system efficiently.
    </div>

    <!-- ===================== DASHBOARD CARDS ===================== -->
    <div class="dashboard-grid">
        <div class="card">
            <img src="images/login.png" alt="Manage users">
            <h3>Manage Users</h3>
            <p>Add patient/admin, assign role, update status, or delete user accounts easily.</p>
            <a href="manage_users.php">Go</a>
        </div>

         <div class="card">
            <img src="images/viewuser.jpg" alt="View All Users">
            <h3>View All Users</h3>
            <p>See all registered patients, doctors, and staff.</p>
            <a href="view_users.php">Go</a>
        </div>
        <div class="card">
            <img src="images/viewdoctor2.jpg" alt="Manage Files">
            <h3>Add / Edit Doctor Information</h3>
            <p>Add, edit, or delete doctor accounts easily.</p>
            <a href="manage_doctors.php">Go</a>
        </div>
        <div class="card">
            <img src="images/viewdoctor.webp" alt="Manage Files">
            <h3>Available Doctors & Slots</h3>
            <p>Browse all doctors with their details & availability.</p>
            <a href="view_doctors.php">Go</a>
        </div>
        <div class="card">
            <img src="images/patient.webp" alt="Manage Files">
            <h3>View All Resgistered Patients </h3>
            <p>Explore the complete list of registered doctors along with their professional details.</p>
            <a href="view_patients.php">Go</a>
        </div>
        <div class="card">
            <img src="images/time.jpg" alt="Manage Files">
            <h3>Add/Edit Doctor Availability & Fee</h3>
            <p>Set or edit a doctor’s available hours & fees for appointments.</p>
            <a href="doctor_availability.php">Go</a>
        </div>
        <div class="card">
            <img src="images/viewappointment.jpg" alt="View All Appointments">
            <h3>View Appointments & Update Status</h3>
            <p>View all booked appointments and update their status.</p>
            <a href="admin_view_appointments.php">Go</a>
        </div>

        <div class="card">
            <img src="images/managefile.jpg" alt="Manage Files">
            <h3>View/Download All Uploaded Files</h3>
            <p>Access reports and files uploaded by doctors.</p>
            <a href="download.php">Go</a>
        </div>
        <div class="card">
           <img src="images/notice.jpg" alt="Send Notices">
           <h3>Send Messages & Alerts</h3>
           <p>Send announcements, alerts, and important updates directly to users.</p>
          <a href="admin_send_message.php">Go</a>
        </div>
        <div class="card">
            <img src="images/prescription.jpg" alt="View Prescription">
            <h3>View All Prescriptions </h3>
            <p>Access all prescriptions uploaded by doctors.</p>
            <a href="prescriptions.php">Go</a>
        </div>
        <div class="card">
            <img src="images/contactform.webp" alt="View Prescription">
            <h3>View All Contact Forms </h3>
            <p>Access all contact forms sent by guests/logged in users.</p>
            <a href="contactform.php">Go</a>
        </div>
        <div class="card">
        <img src="images/rate.png" alt="Doctor Ratings">
        <h3>View Doctor Ratings</h3>
        <p>Review all submitted ratings and feedback given by patients to doctors.</p>
        <a href="view_ratings.php">Go</a>
    </div>
    </div>
</div>

<!-- ===================== FOOTER ===================== -->
<footer>
    <div class="footer-container">
        <div class="footer-column">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Contact</h3>
            <ul>
                <li><a href="mailto:admin@medicareplus.com">admin@medicareplus.com</a></li>
                <li><a href="tel:+94 112 555 000">+94 112 555 000</a></li>
                <li>567/B MediCare Plus, Colombo, Sri Lanka</li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Follow Us</h3>
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2025 MediCare Plus | All Rights Reserved</p>
    </div>
</footer>

<!-- ===================== SCROLL ANIMATION SCRIPT ===================== -->
<script>
const cards = document.querySelectorAll('.card');

function revealCards() {
    const triggerBottom = window.innerHeight * 0.85;

    cards.forEach(card => {
        const cardTop = card.getBoundingClientRect().top;
        const cardBottom = card.getBoundingClientRect().bottom;

        if (cardTop < window.innerHeight && cardBottom > 0) {
            card.classList.add('visible');
        } else {
            card.classList.remove('visible');
        }
    });
}

window.addEventListener('scroll', revealCards);
window.addEventListener('load', revealCards);
window.addEventListener('resize', revealCards);
</script>

</body>
</html>
