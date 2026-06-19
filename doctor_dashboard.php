<?php
session_start();
include('includes/dbconnect.php');

// ==== SESSION CHECK ====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// ==== FETCH DOCTOR DETAILS ====
$query = "
    SELECT d.name, d.speciality, d.experience, d.profile, 
           d.qualification, d.hospital_name,
           u.email, u.profile_pic
    FROM users u
    LEFT JOIN doctors d ON d.user_id = u.user_id
    WHERE u.user_id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();

// ==== DEFAULT PROFILE PICTURE ====
$profile_pic = !empty($doctor['profile_pic']) ? $doctor['profile_pic'] : 'images/default-doctor.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Dashboard | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />

<!-- GOOGLE FONTS -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<!-- FONT AWESOME ICONS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

/* ===================== PROFILE CARD ===================== */
.profile-card {
    background: #ffffff;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    padding: 40px;
    text-align: center;
    margin-bottom: 50px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.profile-card img {
    width: 170px;
    height: 170px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #0096c7;
    transition: transform 0.4s ease, box-shadow 0.4s ease;
}

.profile-card:hover img {
    transform: scale(1.2);
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
}

.profile-card h2 {
    margin: 15px 0 5px;
    color: #0077b6;
}

.profile-card h4 {
    color: #023e8a;
    font-weight: 600;
    margin: 5px 0;
}

.profile-card p {
    color: #555;
    font-size: 18px;
    margin: 10px auto;
    max-width: 600px;
}

.edit-btn {
    display: inline-block;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    margin-top: 15px;
    font-weight: 600;
    transition: 0.3s;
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

/* Dashboard Grid */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* 3 cards per row on desktop */
    gap: 25px; 
}
/* Target the last card in the grid */
.dashboard-grid .card:last-child {
    grid-column: 2 / 3; /* forces the last card to the center column */
    margin: 0;           /* reset any margin */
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

/* Dashboard Cards */
.card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0, 123, 255, 0.3);
    text-align: center;
    transition: transform 0.3s ease, box-shadow 0.3s ease, opacity 0.6s ease;
    opacity: 0;
    transform: translateY(50px);
}

.card.visible {
    opacity: 1;
    transform: translateY(0);
}

.card:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 20px rgba(0, 123, 255, 0.5);
}

.card img {
    width: 150px;
    height: 150px;
    margin-bottom: 15px;
    transition: transform 0.3s ease;
}

.card:hover img {
    transform: scale(1.1);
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
    h1 { font-size: 1.8rem; }
    .profile-card { padding: 25px; }
}
</style>
</head>
<body>

<div class="container">

    <!-- PROFILE CARD -->
    <div class="profile-card">
        <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Doctor Photo">
        <h2><?php echo htmlspecialchars($doctor['name']); ?></h2>
        <h4>
            <?php echo htmlspecialchars($doctor['speciality']); ?> | 
            <?php echo htmlspecialchars($doctor['experience']); ?> 
            <?php echo ($doctor['experience'] == 1 ? 'year' : 'years'); ?> of experience
        </h4>
            <h5 style="color: #0077b6; margin: 5px 0;">
            <?php if(!empty($doctor['qualification'])) echo htmlspecialchars($doctor['qualification']); ?>
            <?php if(!empty($doctor['hospital_name'])) echo " | " . htmlspecialchars($doctor['hospital_name']); ?>
        </h5>
        <p><?php echo htmlspecialchars($doctor['profile']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($doctor['email']); ?></p>
        <a href="edit_profile.php" class="edit-btn">✏️ Edit Profile</a>
    </div>

    <!-- ACTION PROMPT -->
    <div class="action-prompt">
        Choose the task you’d like to manage today. Your patients’ health, appointments, and messages are all just a click away.
    </div>
    <!-- DASHBOARD CARDS -->
    <div class="dashboard-grid">
        <!-- Top 3 cards -->
        <div class="card">
            <img src="images/viewappointment.jpg" alt="View Appointments">
            <h3>View Appointments</h3>
            <p>Check your scheduled patient appointments quickly and efficiently.</p>
            <a href="doctor_view_appointments.php">Go</a>
        </div>

        <div class="card">
            <img src="images/viewpatient.webp" alt="Patients">
            <h3>View Patients</h3>
            <p>View your patient list and their appointment history.</p>
            <a href="doctor_view_patients.php">Go</a>
        </div>

        <div class="card">
            <img src="images/upload.webp" alt="Upload Files">
            <h3>Upload Lab/Medical Files & View Uploaded Files</h3>
            <p>Keep your patients’ records up to date and organized.</p>
            <a href="files.php">Go</a>
        </div>

        <!-- Bottom 3 cards -->
        <div class="card">
            <img src="images/note.png" alt="Prescribe / Add Notes">
            <h3>Prescribe Prescriptions for Your Patients  </h3>
            <p>Prescribe and manage medications for your patients efficiently and safely.</p>
            <a href="prescriptions.php">Go</a>
        </div>

        <div class="card">
            <img src="images/message.jpg" alt="Chat">
            <h3>Communicate with Patients</h3>
            <p>Stay connected and provide quick medical assistance.</p>
            <a href="messages.php">Go</a>
        </div>
        <div class="card">
            <img src="images/view.jpg" alt="View Files">
            <h3>View Admin Messages/Alerts</h3>
            <p>Stay updated with all important announcements and messages.</p>
            <a href="admin_notices.php">Go</a>
        </div>
         <div class="card">
        <img src="images/rate.png" alt="Doctor Ratings">
        <h3>View Ratings Given By Your Patients</h3>
        <p>Review all submitted ratings and feedback given by your patients.</p>
        <a href="view_ratings.php">Go</a>
    </div>
    </div>
</div>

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

<script>
// Scroll animation - triggers every time card enters viewport
const cards = document.querySelectorAll('.card');

function handleScroll() {
    const triggerBottom = window.innerHeight * 0.85;
    cards.forEach(card => {
        const cardTop = card.getBoundingClientRect().top;
        if(cardTop < triggerBottom) {
            card.classList.add('visible');
        } else {
            card.classList.remove('visible'); // allow animation to trigger again
        }
    });
}

window.addEventListener('scroll', handleScroll);
window.addEventListener('load', handleScroll);
</script>

</body>
</html>
