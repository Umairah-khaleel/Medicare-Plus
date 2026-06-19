<?php
session_start();
include 'includes/dbconnect.php';

$isLoggedIn = false;  // default

if(isset($_SESSION['user_id'])){
    $isLoggedIn = true;
} 
// Initialize variables
$name = $email = $message = "";
$user_id = NULL;
$success_msg = "";
$errors = [];

// Prefill for logged-in user
if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT full_name, email FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($row = $result->fetch_assoc()){
        $name = $row['full_name'];
        $email = $row['email'];
    }
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);

    if(empty($name)) $errors[] = "Name is required.";
    if(empty($email)) $errors[] = "Email is required.";
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if(empty($message)) $errors[] = "Message is required.";

    if(empty($errors)){
        $sql = "INSERT INTO contact_messages (user_id, name, email, message) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $user_id, $name, $email, $message);
        if($stmt->execute()){
            $success_msg = "Thank you for contacting us. We will get back to you soon.";
            $message = "";
        } else {
            $errors[] = "Error sending message. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contact Us - MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<style>
/* ---------------- RESET & BODY ---------------- */
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    overflow-x: hidden;
}
a { text-decoration: none; color: inherit; }

/* ---------------- HERO ---------------- */
.hero {
    position: relative;
    background: url('images/contact1.jpg') no-repeat center center/cover;
    height: 450px;
    color: #fff;
}
.hero-overlay {
    position: absolute;
    top: 0; 
    left: 0;
    width: 97%; 
    height: 91%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 20px;
    z-index: 1;
}
.hero-overlay h1 { font-size: 48px; margin: 0; }
.hero-overlay p { font-size: 18px; margin: 10px 0 0 0; max-width: 600px; }

/* ---------------- LOGO ---------------- */
.logo {
    position: absolute;
    top: 20px;
    left: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 10;
}
.logo img { height: 70px; animation: shake 1s infinite; }
.logo span { color: white; font-size: 27px; font-weight: bold; }

/* ---------------- CONTACT + HOTLINE ---------------- */
.contact-section {
    display: flex;
    flex-wrap: wrap;
    max-width: 1000px;
    margin: 50px auto;
    gap: 30px;
    justify-content: center;
}
.contact-form, .hotline-card {
    flex: 1 1 45%;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(128,128,128,0.5);
    opacity: 0;
    transform: translateY(50px);
    transition: all 1s ease;
}

/* Contact Form */
.contact-form {
    background: linear-gradient(135deg, #ffffff, #f3f3f3);
    padding: 35px;
}
.contact-form.visible { opacity: 1; transform: translateY(0);}
.contact-form h2 { color: black; margin-bottom: 30px; font-size: 30px; font-family: stencil;}
.contact-form input, 
.contact-form textarea {
    width: 100%; 
    padding: 12px; 
    margin-bottom: 15px; 
    border-radius: 8px; 
    border: 1px solid #0077b6; 
    font-size: 18px;
}
.contact-form button {
    background: linear-gradient(135deg, #ffffff, #e0f7ff, #cdefff);
    color: black; 
    padding: 12px 25px; 
    border: none; 
    border-radius: 8px; 
    cursor: pointer; 
    font-size: 18px;
    transition: background 0.3s, transform 0.3s;
}
.contact-form button:hover { 
    background: linear-gradient(90deg, #5fd3f3, #a8eaff);
    transform: scale(1.05);
}
/* Contact Form messages */
.error {
    background-color: #ffdddd;
    border-left: 6px solid #f44336;
    padding: 10px 15px;
    margin-bottom: 15px;
    border-radius: 5px;
    color: #a94442;
}
.success {
    background-color: #ddffdd;
    border-left: 6px solid #4CAF50;
    padding: 10px 15px;
    margin-bottom: 15px;
    border-radius: 5px;
    color: #3c763d;
}

/* Hotline Block */
.hotline-card {
    position: relative;
    overflow: hidden;
}
.hotline-card.visible { opacity: 1; transform: translateY(0);}
.hotline-card::before {
    content: "";
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: url('images/hotline.jpg') no-repeat center center/cover;
    z-index: 1;
    transition: transform 0.5s ease;
}
.hotline-overlay {
    position: relative;
    z-index: 2;
    padding: 35px 30px;
    display: flex;
    flex-direction: column;
    gap: 15px;
    height: 100%;
    background: rgba(0,0,0,0.55);
    color: white;
    backdrop-filter: blur(2px);
}
.hotline-overlay h3 {
    font-size: 30px;
    font-weight: 700;
    text-align: center;
    margin-bottom: 25px;
    border-bottom: 2px solid rgba(255,255,255,0.3);
    padding-bottom: 10px;
}
.hotline-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 12px 18px;
    border-radius: 10px;
    transition: all 0.4s ease;
    font-size: 18px;
    display: flex;
    align-items: center;
}
.hotline-item:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: translateX(6px);
    box-shadow: 0 0 10px rgba(255,255,255,0.3);
}
.hotline-item strong { color: #fff; margin-right: 8px; }

/* ---------------- QUICK ACCESS LOCATION CARDS ---------------- */
.quick-access {
    display: flex;
    justify-content: center; /* center both cards */
    flex-wrap: wrap;         /* wrap only on very small screens */
    gap: 20px;               /* spacing between cards */
    margin: 70px auto;
    max-width: 1100px;
}

.card {
    background-color: white;
    width: 420px;       /* fixed width */
    flex: none;         /* prevent flex from resizing */       
    text-align: center;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    cursor: pointer;
    opacity: 0;
    transform: translateY(50px) scale(1);
    transition: transform 0.5s cubic-bezier(0.4,0,0.2,1), box-shadow 0.5s ease, opacity 0.5s ease;
}

#directions-card {
    position: relative; /* needed for pseudo-element overlay */
    background: url('images/access.jpg') no-repeat center center/cover;
    color: white;
    padding: 20px;
    border-radius: 8px;
    overflow: hidden; /* ensures overlay stays inside rounded corners */
}

/* overlay */
#directions-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5); /* semi-transparent black overlay */
    z-index: 1;
}

/* text/content above overlay */
#directions-card * {
    position: relative;
    z-index: 2;
}
#directions-card h3 {
    font-size: 32px;       /* adjust heading size */
    font-weight: 700;      /* make it bold */
    margin-bottom: 30px;
    color: #fff;           /* color text to contrast with background */
}

#directions-card p {
    font-size: 15px;       /* adjust paragraph size */
    line-height: 1.6;
    color: #e0e0e0;        /* light gray text for better readability */
}

.card.show {
    opacity: 1;
    transform: translateY(0) scale(1);
}

.card img {
    width: 100%;
    border-radius: 12px;
    margin-bottom: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: transform 0.5s ease;
}

.card:hover {
    transform: scale(1.08);
    box-shadow: 0 15px 35px rgba(0,0,0,0.25);
}

.card:hover img {
    transform: scale(1.05);
}

/* ---------------- LOCATION ---------------- */
.location-section {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    max-width: 1100px;
    margin: 70px auto;
    gap: 40px;
    opacity: 0;
    transform: translateX(-100px);
    transition: all 1.2s ease-out;
}
.location-section.visible { opacity: 1; transform: translateX(0);}
.location-left { flex: 1 1 45%; text-align: center;}
.location-left img { width: 100%; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.3);}
.location-left p { margin-top: 15px; font-size: 18px; color: #0077b6; font-weight: bold;}
.location-right { flex: 1 1 50%; background-color: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 25px rgba(128,128,128,0.5); font-size: 18px; line-height: 1.6; color: #333; font-family: 'Segoe UI', sans-serif;}
.location-right h3 { margin-top: 0; font-size: 36px; color: #0077b6; font-family: 'Elephant', serif;}
.location-right p { margin-bottom: 15px; }
/* Footer */
        footer {
            background-color: #03045e;
            color: white;
            padding: 40px 20px;
            text-align: left;
        }

        /* Layout for footer columns */
        .footer-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        /* Each footer column */
        .footer-column {
            width: 250px;
            margin: 10px;
        }

            /* Column titles */
            .footer-column h3 {
                color: #00b4d8;
                margin-bottom: 15px;
            }

            /* Links inside columns */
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

        /* Social media icons */
        .social-icons a {
            color: white;
            margin-right: 10px;
            font-size: 20px;
            transition: color 0.3s ease;
        }

            .social-icons a:hover {
                color: #00b4d8;
            }

        /* Bottom section (copyright, policies) */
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


        /* Responsive */
        @media (max-width: 768px) {
            .quick-access, .doctor-cards, .service-list {
                flex-direction: column;
                align-items: center;
            }
        }
}
    </style>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          integrity="sha512-pap... (truncated)"
          crossorigin="anonymous"
          referrerpolicy="no-referrer" />
</head>
<body>

<!-- HERO -->
<div class="hero">
    <div class="logo">
        <img src="images/icon.png" alt="Hospital Logo">
        <span>MediCare Plus</span>
    </div>
    <div class="hero-overlay">
        <div class="hero-text-box">
            <h1>We're Here to Help</h1>
            <p>Reach out to us for healthcare inquiries, directions, or quick appointment bookings anytime you need us.</p>
        </div>
    </div>
</div>

<!-- CONTACT + HOTLINE -->
<div class="contact-section">
    <div class="contact-form" id="contactForm">
        <h2>Reach Out to Us</h2>
        <p>Have a question, need help, or want to book an appointment? Contact us easily using the form below.</p>
        <?php
        // Display error messages
        if(!empty($errors)){
            echo '<div class="error">'.implode('<br>', $errors).'</div>';
        }
        // Display success message
        if(!empty($success_msg)){
            echo '<div class="success">'.$success_msg.'</div>';
        }
        ?>
        <form method="POST" action="">
            <input type="text" name="name" placeholder="Your Fullname" value="<?php echo htmlspecialchars($name); ?>">
            <input type="email" name="email" placeholder="Your Email" value="<?php echo htmlspecialchars($email); ?>">
            <textarea name="message" rows="6" placeholder="Your Message"><?php echo htmlspecialchars($message); ?></textarea>
            <button type="submit">Send Message</button>
        </form>
    </div>

    <div class="hotline-card" id="hotlineBlock">
        <div class="hotline-overlay">
            <h3>Help Hotlines</h3>
            <div class="hotline-item"><strong>24/7 Hotline:</strong> 0812 222 404</div>
            <div class="hotline-item"><strong>Ambulance:</strong> 0812 236 404</div>
            <div class="hotline-item"><strong>Channelling:</strong> 0812 223 223</div>
            <div class="hotline-item"><strong>Radiology:</strong> 0812 050 501</div>
            <div class="hotline-item"><strong>Cardiac Care:</strong> 0812 227 050</div>
            <div class="hotline-item"><strong>Email:</strong> info@medicareplus.lk</div>
        </div>
    </div>
</div>

<!-- QUICK ACCESS LOCATION SECTION -->
<section id="quick-access" class="quick-access">
    <div id="location-card" class="card">
        <img src="images/location.webp" alt="Hospital Location">
        <h3>Our Location</h3>
        <p>567/B MediCare Plus, Colombo, Sri Lanka</p>
    </div>
    <div id="directions-card" class="card">
        <h3> Convenient Access Options</h3>
        <p>Reaching MediCare Plus is simple and convenient. Regular buses and taxis operate along the main route, with easy connections to Colombo and nearby cities.</p>
        <p>For international visitors, arrival through Bandaranaike International Airport (Katunayake) ensures smooth onward travel with taxis, shuttles, and bus services available around the clock.</p>
        <p>Wherever your journey begins, MediCare Plus is always within reach ready to welcome you with care, comfort, and compassion.</p>
    </div>
</section>
    <!-- FOOTER -->
    <footer>
        <div class="footer-container">
            <!-- Column 1: Quick Links -->
            <div class="footer-column">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="doctors.php">Doctors</a></li>
                    <li><a href="services.php">Services</a></li>
                    <li><a href="index.php#about">About</a></li>
                    <li><a href="contact.php">Contact</a></li>

                 <?php if ($isLoggedIn): ?>
                     <li><a href="logout.php">Logout</a></li>
                 <?php else: ?>
                     <li><a href="login.php">Login</a></li>
                     <li><a href="signup.php">Sign Up</a></li>
                 <?php endif; ?>
                </ul>
            </div>

            <!-- Column 2: Contact Info -->
            <div class="footer-column">
                <h3>Contact Us</h3>
                <ul>
                    <li><a href="mailto:info@medicareplus.lk">info@medicareplus.lk</a></li>
                    <li><a href="tel:+94 112 555 000">+94 112 555 000</a></li>
                    <li>567/B MediCare Plus, Colombo, Sri Lanka</li>
                </ul>
            </div>

            <!-- Column 3: Follow Us -->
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
                <a href="#" onclick="goToPage('Redirecting to Privacy Policy...', 'privacy.html')">Privacy Policy</a> |
                <a href="#" onclick="goToPage('Redirecting to Terms & Conditions...', 'terms.html')">Terms & Conditions</a>
            </p>
        </div>
    </footer>

<!-- ANIMATION SCRIPT -->
<script>
function revealOnScroll() {
    const windowHeight = window.innerHeight;
    const elements = [
        document.getElementById('contactForm'),
        document.getElementById('hotlineBlock'),
        document.getElementById('locationSection')
    ];

    elements.forEach(el => {
        if (!el) return;
        const rect = el.getBoundingClientRect();
        if(rect.top < windowHeight - 50 && rect.bottom > 0){
            el.classList.add('visible');
        } else {
            el.classList.remove('visible');
        }
    });

    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        const cardTop = card.getBoundingClientRect().top;
        if (cardTop < windowHeight - 60) { card.classList.add('show'); }
        else { card.classList.remove('show'); }
    });
}

window.addEventListener('scroll', revealOnScroll);
window.addEventListener('load', revealOnScroll);
</script>

</body>
</html>
