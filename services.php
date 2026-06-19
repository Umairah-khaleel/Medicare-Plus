<?php
session_start();
include 'includes/dbconnect.php';

$isLoggedIn = false;  // default

if(isset($_SESSION['user_id'])){
    $isLoggedIn = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services – MediCare Plus</title>
    <link rel="icon" type="image/x-icon" href="images/icon.png" />
    <style>
        /* ---------- Global Styles ---------- */
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            overflow-x: hidden;
        }

        h1, h2, h3 {
            margin: 0;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* ---------- HERO ---------- */
        .hero {
            position: relative;
            background-image: url('images/services2.jpg');
            background-repeat: no-repeat;
            background-position: center center;
            background-size: cover;
            height: 500px;
            color: #fff;
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

            .hero-overlay h1 {
                font-size: 48px;
            }

            .hero-overlay p {
                font-size: 18px;
                max-width: 600px;
            }

        /* ---------- LOGO ---------- */
        .logo {
            position: absolute;
            top: 20px;
            left: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 10;
        }

            .logo img {
                height: 70px;
            }

            .logo span {
                color: white;
                font-size: 27px;
                font-weight: bold;
            }

        /* ---------- SERVICES ---------- */
        .service-group h2 {
            position: relative;
            font-size: 36px;
            text-align: center;
            color: #003366;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 40px;
            text-transform: uppercase;
            animation: fadeInDown 1s ease;
        }

            .service-group h2::before {
                content: "✦";
                color: #00b4d8;
                font-size: 22px;
                margin-right: 10px;
            }

            .service-group h2::after {
                content: "";
                position: absolute;
                bottom: -10px;
                left: 50%;
                transform: translateX(-50%);
                width: 120px;
                height: 3px;
                background: linear-gradient(90deg, #00b4d8, #0077b6);
                border-radius: 2px;
            }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .services {
            padding: 60px 20px;
            max-width: 1300px;
            margin: 0 auto;
        }

            .services h1 {
                text-align: center;
                font-size: 42px;
                margin-bottom: 50px;
                color: #003366;
            }

        .service-group {
            margin-bottom: 60px;
        }

            .service-group h2 {
                font-size: 30px;
                color: #0077b6;
                margin-bottom: 25px;
                text-align: center;
            }

        /* ---------- Cards ---------- */
        .cards {
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            justify-content: center;
        }

        .card {
            position: relative;
            background: #fff;
            width: 370px;
            padding: 35px 25px;
            border-radius: 15px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.12);
            text-align: center;
            cursor: pointer;
            transform: translateY(50px);
            opacity: 0;
            transition: transform 0.6s ease, opacity 0.6s ease, box-shadow 0.4s ease;
        }

            .card .icon {
                margin: 0 auto 20px;
                transition: transform 0.4s ease;
            }

                .card .icon img {
                    width: 100%;
                    border-radius: 10px;
                    height: 220px;
                    object-fit: cover;
                }

            .card h3 {
                font-size: 22px;
                margin-bottom: 10px;
                color: #003366;
            }

            /* ---------- Hover Zoom ---------- */
            .card:hover {
                transform: scale(1.08);
                box-shadow: 0 10px 35px rgba(0,0,0,0.25);
            }

                .card:hover .icon {
                    transform: scale(1.08);
                }

        /* ---------- Pop-up Info ---------- */
        .popup {
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%) translateY(10px);
            background: rgba(0, 119, 182, 0.95);
            color: white;
            padding: 18px 15px;
            border-radius: 12px;
            font-size: 16px;
            width: 280px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s ease;
            box-shadow: 0 8px 25px rgba(0,0,0,0.25);
            z-index: 10;
        }

        .card:hover .popup {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(-10px);
        }
        /* Initial state BEFORE appearing */
        .card {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        /* ---------- Animation on Scroll ---------- */
        .card.show {
            transform: translateY(0);
            opacity: 1;
        }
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

        /* ---------- Responsive ---------- */
        @media (max-width:768px) {
            .card {
                width: calc(50% - 30px);
            }
        }

        @media (max-width:480px) {
            .card {
                width: 100%;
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
            <h1>Our Services</h1>
            <p>Delivering compassionate & expert healthcare all under one roof.</p>
        </div>
    </div>

    <!-- SERVICES SECTION -->
    <section class="services">

        <!-- 1️⃣ Core Medical Services -->
        <div class="service-group" id="core-services">
            <h2>Core Medical Services</h2>
            <div class="cards">
                <div class="card">
                    <div class="icon"><img src="images/general.jpg" alt="Consultation"></div>
                    <h3>Outpatient Services (OPD) / General Consultation </h3>
                    <div class="popup">Comprehensive primary care and specialized internal medicine solutions designed
                    to promote lifelong health for all age groups.</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/emergency.jpg" alt="Emergency"></div>
                    <h3>Emergency & Trauma Care</h3>
                    <div class="popup">
                        24/7 emergency care with experienced physicians and supported rapid response
                        units ensuring immediate attention when every second counts..
                    </div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/surgery.webp" alt="Surgery"></div>
                    <h3>General & Orthopedic Surgery</h3>
                    <div class="popup">Advanced surgical procedures conducted by highly skilled and experienced surgeons, 
                    ensuring precision and optimal patient outcomes.</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/cardiology1.jpg" alt="Cardiology"></div>
                    <h3>Cardiology</h3>
                    <div class="popup">
                        Comprehensive cardiac diagnostics and treatments, addressing all
                        heart conditions with precision and expertise, ensuring your heart stays healthy.
                    </div>
                </div>
            </div>
        </div>

        <!-- 2️⃣ Specialized Departments -->
        <div class="service-group" id="specialized-departments">
            <h2>Specialized Departments</h2>
            <div class="cards">
                <div class="card">
                    <div class="icon"><img src="images/pediatrics.jpg" alt="Pediatrics"></div>
                    <h3>Pediatrics</h3>
                    <div class="popup">Comprehensive pediatric care, including health monitoring and immunizations, 
                    delivered in a safe and nurturing environment.</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/mother.jpg" alt="OBGYN"></div>
                    <h3>Obstetrics & Gynecology (Mother & Baby Care)</h3>
                    <div class="popup">Comprehensive care for mothers-to-be, offering expert guidance
                    and support throughout pregnancy and childbirth.</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/cancer.jpg" alt="Oncology"></div>
                    <h3>Oncology / Cancer Care</h3>
                    <div class="popup">
                        Comprehensive cancer care, including accurate diagnosis, advanced treatment, continuous monitoring, and compassionate counseling 
                        to support patients and their families throughout the journey.
                    </div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/neurology.jpg" alt="Neurology"></div>
                    <h3>Neurology</h3>
                    <div class="popup">Comprehensive neurological services addressing stroke, epilepsy, and other neurological disorders, combining expert diagnosis, 
                    innovative treatments, and continuous patient care for optimal outcomes.</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/psychiatry.jpeg" alt="Psychiatry"></div>
                    <h3>Psychiatry / Mental Health</h3>
                    <div class="popup">Dedicated mental health care providing in-depth assessments, tailored therapeutic interventions, and empathetic counseling,
                    ensuring holistic support for patients’ emotional and psychological needs.</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/dentistry.webp" alt="Dentistry"></div>
                    <h3>Dentistry</h3>
                    <div class="popup">Complete dental care, offering preventive cleanings, restorative treatments, and cosmetic procedures, all delivered 
                    with precision and patient-focused care for lasting oral health..</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/radiology.jpg" alt="Radiology"></div>
                    <h3>Radiology / Imaging Services</h3>
                    <div class="popup">High-quality diagnostic imaging services, including digital X-rays, MRI, and CT scans, providing accurate 
                    and timely results to support precise medical diagnoses..</div>
                </div>
            </div>
        </div>

        <!-- 3️⃣ Diagnostic & Support Services -->
        <div class="service-group" id="diagnostic-support">
            <h2>Diagnostic & Support Services</h2>
            <div class="cards">
                <div class="card">
                    <div class="icon"><img src="images/lab.jpg" alt="Laboratory"></div>
                    <h3>Laboratory Tests</h3>
                    <div class="popup">Comprehensive laboratory services employing advanced diagnostic technologies to
                    deliver timely and precise results for informed medical decisions..</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/ct.png" alt="X-Ray"></div>
                    <h3>X-Ray, CT Scan, MRI, Ultrasound</h3>
                    <div class="popup">State-of-the-art imaging facilities providing fast, accurate, and reliable medical 
                    evaluations to support timely diagnosis and treatment..</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/phy.jpg" alt="Physiotherapy"></div>
                    <h3>Physiotherapy & Rehabilitation</h3>
                    <div class="popup">Personalized physical therapy programs designed to accelerate recovery, restore mobility, 
                    and improve overall functional strength..</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/telemedicine.jpg" alt="Telemedicine"></div>
                    <h3>Telemedicine / Online Consultations</h3>
                    <div class="popup">Tailored physical therapy services focused on accelerating recovery, improving mobility, 
                    and promoting long-term wellness for every patient..</div>
                </div>
            </div>
        </div>

        <!-- 4️⃣ Preventive & Wellness Services -->
        <div class="service-group" id="preventive-wellness">
            <h2>Preventive & Wellness Services</h2>
            <div class="cards">
                <div class="card">
                    <div class="icon"><img src="images/vaccine.jpg" alt="Vaccinations"></div>
                    <h3>Vaccinations / Immunizations</h3>
                    <div class="popup">Comprehensive immunization programs for children and adults, designed to prevent 
                    diseases and protect long-term health..</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/health.jpg" alt="Health Checkups"></div>
                    <h3>Health Check-ups & Screenings</h3>
                    <div class="popup">Comprehensive preventive health check-up packages, designed for early detection and
                    proactive management of potential health concerns..</div>
                </div>
                <div class="card">
                    <div class="icon"><img src="images/diet.webp" alt="Nutrition"></div>
                    <h3>Nutrition & Diet Counseling</h3>
                    <div class="popup">Tailored nutrition and diet counseling designed to help individuals achieve and 
                    maintain a healthy weight while fostering long-term wellness..</div>
                </div>
            </div>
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
                    <li><a href="#about">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                                     <?php if ($isLoggedIn): ?>
                     <li><a href="logout.php">Logout</a></li>
                 <?php else: ?>
                     <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
                     <li><a href="signup.php">Sign Up</a></li>
                 <?php endif; ?>
                </ul>
            </div>

            <!-- Column 2: Contact Info -->
            <div class="footer-column">
                <h3>Contact Us</h3>
                <ul>
                    <li><a href="mailto:info@medicareplus.lk">info@medicareplus.lk</a></li>
                    <li><a href="tel:+94123456789">+94 123 456 789</a></li>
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
<script>
// Animate cards when they come into view
    document.addEventListener("DOMContentLoaded", function () {
    const cards = document.querySelectorAll('.card');

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('show');     // appear
            } else {
                entry.target.classList.remove('show');  // reset animation
            }
        });
    }, { threshold: 0.2 });

    cards.forEach(card => observer.observe(card));
});
</script>
</body>
</html>
