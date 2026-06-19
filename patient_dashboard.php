<?php
session_start();
include('includes/dbconnect.php');

// ==== SESSION CHECK ====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ==== FETCH PATIENT DETAILS ====
$query = "SELECT username, email, profile_pic FROM users WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();

// Default profile picture if not uploaded
$profile_pic = !empty($patient['profile_pic']) ? $patient['profile_pic'] : 'images/default-patient.png';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient Dashboard | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />

<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* ===================== GLOBAL STYLES ===================== */
body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    color: #03045e;
}

.container {
    max-width: 1100px;
    margin: 40px auto;
    padding: 20px;
}

/* ===================== PROFILE CARD ===================== */
.profile-card {
    background: #ffffff;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    padding: 40px;
    text-align: center;
    margin-bottom: 30px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.profile-card img {
    width: 170px;
    height: 170px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #00b4d8;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.profile-card:hover {
    transform: scale(1.05);
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

.profile-card:hover img {
    transform: scale(1.2);
}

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
h1 {
    text-align: center;
    color: #023e8a;
    margin-bottom: 30px;
    font-size: 2.3rem;
}

/* ===================== DASHBOARD GRID ===================== */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr); /* 3 cards per row on desktop */
    gap: 25px;
}
/* Responsive adjustments */
@media (max-width: 992px) {
    .dashboard-grid {
        grid-template-columns: repeat(2, 1fr); /* 2 cards per row on tablets */
    }
}

@media (max-width: 600px) {
    .dashboard-grid {
        grid-template-columns: 1fr; /* 1 card per row on mobile */
    }
}

/* ===================== DASHBOARD CARDS ===================== */
.card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 123, 255, 0.3);
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease, opacity 0.6s ease;
    opacity: 0; /* hidden initially for scroll animation */
    transform: translateY(50px); /* small initial offset */
}

.card.visible {
    opacity: 1;
    transform: translateY(0);
}

.card:hover {
    transform: scale(1.05); /* zoom whole card */
    box-shadow: 0 5px 20px rgba(0, 123, 255, 0.5);
}

.card img {
    width: 150px;
    height: 150px;
    margin-bottom: 15px;
    transition: transform 0.3s ease;
}

.card:hover img {
    transform: scale(1.1); /* zoom image slightly more */
}

.card h3 {
    color: #0077b6;
    margin-bottom: 10px;
}

.card p {
    color: #555;
    margin-bottom: 15px;
}

.card a {
    text-decoration: none;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: white;
    padding: 8px 18px;
    border-radius: 8px;
    font-weight: 600;
    transition: 0.3s;
}

.card a:hover {
    background: linear-gradient(90deg, #0096c7, #00b4d8);
}


/* ===================== FOOTER ===================== */
footer {
    background-color: #03045e;
    color: white;
    padding: 40px 20px;
    text-align: left;
}

.footer-container {
    display: flex;
    justify-content: space-around;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.footer-column {
    width: 250px;
    margin: 10px;
}

.footer-column h3 {
    color: #00b4d8;
    margin-bottom: 15px;
}

.footer-column ul {
    list-style: none;
    padding: 0;
}

.footer-column ul li {
    margin-bottom: 8px;
}

.footer-column a {
    color: #90e0ef;
    text-decoration: none;
    transition: text-decoration 0.3s ease;
}

.footer-column a:hover {
    text-decoration: underline;
}

.social-icons a {
    color: white;
    margin-right: 10px;
    font-size: 20px;
    transition: color 0.3s ease;
}

.social-icons a:hover {
    color: #00b4d8;
}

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

/* ===================== RESPONSIVE ===================== */
@media (max-width: 768px) {
    .container { padding: 15px; }
    .welcome-banner h1 { font-size: 2rem; }
    .profile-card { padding: 25px; }
}
</style>
</head>
<body>

<div class="container">
    <!-- ===================== PATIENT PROFILE ===================== -->
    <div class="profile-card">
        <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Patient Photo">
        <h2><?php echo htmlspecialchars($patient['username']); ?></h2>
        <div class="profile-details">
            <p><strong>User ID:</strong> <?php echo htmlspecialchars($user_id); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($patient['email']); ?></p>
        </div>
        <p>We’re glad to have you with <strong>MediCare Plus</strong>! Stay healthy and access all your medical information easily.</p>
        <a href="edit_profile.php" class="edit-btn">✏️ Edit Profile</a>
    </div>

    <!-- ===================== ACTION PROMPT ===================== -->
    <div class="action-prompt">
        Choose the task you’d like to complete today. Your health records, appointments, and doctor communications are all just a click away.
    </div>

    <!-- ===================== DASHBOARD CARDS ===================== -->
    <div class="dashboard-grid">
        <div class="card">
            <img src="images/download.webp" alt="View Reports">
            <h3>View / Download Reports</h3>
            <p>Access all your medical files and reports anytime.</p>
            <a href="download.php">Go</a>
        </div>

        <div class="card">
            <img src="images/time.jpg" alt="Book Appointment">
            <h3>Check Doctors’ Availability & Fees</h3>
            <p>View available timings/fees & book your appointment with the doctor of your choice.</p>
            <a href="doctor_availability.php">Go</a>
        </div>
        <div class="card">
            <img src="images/book.webp" alt="Book Appointment">
            <h3>Book Appointment</h3>
            <p>Schedule an appointment with your preferred doctor.</p>
            <a href="appointment.php">Go</a>
        </div>

        <div class="card">
            <img src="images/viewappointment.jpg" alt="View Appointments">
            <h3>View/Update Appointments</h3>
            <p>Check your past and upcoming medical appointments.</p>
            <a href="viewappointment.php">Go</a>
        </div>

        <div class="card">
            <img src="images/message.jpg" alt="Contact Doctor">
            <h3>Contact Doctor</h3>
            <p>Get in touch with your doctor for quick advice.</p>
            <a href="messages.php">Go</a>
        </div>
            <div class="card">
        <img src="images/note.png" alt="Notes / Prescriptions">
        <h3>Prescriptions</h3>
        <p>View prescriptions given by your doctor.</p>
        <a href="prescriptions.php">Go</a>
    </div>
     <div class="card">
        <img src="images/rate.png" alt="Doctor Ratings">
        <h3>Add/View Doctor Ratings</h3>
        <p>Rate your doctor and provide feedback about your experience.</p>
        <a href="rating.php">Go</a>
    </div>
    <div class="card">
            <img src="images/view.jpg" alt="View Files">
            <h3>View Admin Messages/Alerts</h3>
            <p>Stay updated with all important announcements and messages.</p>
            <a href="admin_notices.php">Go</a>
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
                <li><a href="doctors.php">Doctors</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="index.php#about">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Contact Us</h3>
            <ul>
                <li><a href="mailto:info@medicareplus.com">info@medicareplus.com</a></li>
                <li><a href="tel:+94 112 555 000">+94 112 555 000</a></li>
                <li>123 MediCare Avenue, Colombo, Sri Lanka</li>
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
        <p>
            <a href="privacy.html">Privacy Policy</a> |
            <a href="terms.html">Terms & Conditions</a>
        </p>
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

        // Add class if card is inside viewport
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
