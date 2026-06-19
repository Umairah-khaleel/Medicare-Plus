<?php
session_start();

// Debug: check session contents
// var_dump($_SESSION);

$isLoggedIn = isset($_SESSION['user_id']);
$username   = $isLoggedIn ? $_SESSION['username'] : '';
$full_name  = $isLoggedIn ? $_SESSION['full_name'] : '';
$role       = $isLoggedIn ? $_SESSION['role'] : '';
?>

<?php
// Quick access redirections
if (isset($_GET['redirect'])) {
    $redirect = $_GET['redirect'];
    switch ($redirect) {
        case 'appointment':
            header("Location: appointment.php");
            exit();
        case 'doctors':
            header("Location: doctors.php");
            exit();
        case 'services':
            header("Location: services.php");
            exit();
        case 'hotlines':
            header("Location: contact.php");
            exit();
        case 'privacy':
            header("Location: privacy.html");
            exit();
        case 'terms':
            header("Location: terms.html");
            exit();
    }
}
?>
<?php
// Define $noresult from GET, or default false
$noresult = isset($_GET['noresult']) && $_GET['noresult'] == 1;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Plus | Your Health, Our Priority</title>
    <link rel="icon" type="image/x-icon" href="images/icon.png" />
    <style>

        .welcome-message {
             text-align: center;           /* Center content */
             margin: 20px 20px;            /* Some space around */
             padding: 5px;                /* Padding for nicer look */
             background: linear-gradient(135deg, #0077b6, #00b4d8); /* Attractive gradient */
             color: #fff;                  /* White text */
             border-radius: 15px;          /* Rounded corners */
             box-shadow: 0 5px 15px rgba(0,0,0,0.2); /* Subtle shadow */
        }

        .welcome-message h1 {
             font-size: 2em;               /* Big heading */
             margin-bottom: 15px;
             font-family: 'Arial', sans-serif;
             text-shadow: 2px 2px 5px rgba(0,0,0,0.3); /* Slight shadow for depth */
        }

        .welcome-message p {
             font-size: 1.5em;
        }

        .welcome-message a {
             color: #ffd60a;               /* Highlight links */
             font-weight: bold;
             text-decoration: underline;
        }

        .welcome-message a:hover {
            color: #fff;
            text-decoration: none;
        }
        .welcome-message:empty {
    display: none;  /* Hide section if no content */
}
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #f4f9f9;
            color: #333;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            overflow-x: hidden; /* 🚫 disables horizontal scrolling */

/* ===== Body ===== */
body {
    margin: 0;
    padding-top: 0px;       /* space for sticky header */
    overflow-x: hidden;      /* prevent horizontal scroll */
    font-family: Arial, sans-serif;
}


        /* Header */
        header {
            background-color: #0077b6;
            color: white;
            padding: 15px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
            transition: box-shadow 0.3s ease;
        }
        /* Shadow effect when scrolling (optional JS) */
        header.scrolled {
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

            .logo img {
                width: 70px;
                height: 70px;
                object-fit: contain;
                border-radius: 8px;
            }

        header h1 {
            margin: 0;
            font-size: 30px;
            letter-spacing: 1px;
        }

        nav ul {
            list-style: none;
            display: flex;
            gap: 25px;
            margin: 0;
            padding: 0;
        }

            nav ul li a {
                color: white;
                text-decoration: none;
                font-weight: 900;
                padding: 12px ; /* makes the block bigger */
                border-radius: 5px; /* rounded edges */
                display: inline-block; /* ensures padding works as block */
                transition: background-color 0.3s ease, transform 0.3s ease;
            }

                nav ul li a:hover {
                    background-color: #005f99; /* darker shade of blue */
                    transform: scale(1.05); /* subtle enlargement on hover */
                }
        /* Hamburger button (hidden on large screens) */
        .menu-toggle {
            display: none;
            font-size: 26px;
            color: white;
            cursor: pointer;
        }

        /* When screen is smaller */
        @media (max-width: 768px) {
            nav ul {
                display: none;
                flex-direction: column;
                background-color: #0077b6;
                position: absolute;
                top: 80px; /* just below the header */
                right: 0;
                width: 100%;
                text-align: center;
                max-height: 80vh; /* prevents covering everything */
                overflow-y: auto; /* allows scrolling inside the dropdown */
                z-index: 9999; /* keeps it above other elements */
            }

                nav ul.show {
                    display: flex;
                }

            .menu-toggle {
                display: block;
            }

            /* make sure body can still scroll */
            body {
                overflow-x: hidden;
            }

            header {
                position: relative;
            }
        }
}
 /* Hero Section */
        .hero {
            background-image: url('images/uma.jpg');
            background-repeat: no-repeat;
            background-position: center center;
            background-size: cover;
            height: 75vh;
            color: white;
            padding: 1rem 2rem;
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center; /* centers the caption vertically */
        }

            .hero h2 {
                font-size: 40px;
                margin-bottom: 10px;
                text-shadow: 2px 2px 5px #000;
            }

            .hero p {
                font-size: 20px;
                margin-bottom: 25px;
            }

            .hero button {
                background-color: #00b4d8;
                color: white;
                border: none;
                padding: 12px 25px;
                border-radius: 5px;
                cursor: pointer;
                font-size: 16px;
            }

                .hero button:hover {
                    background-color: #0096c7;
                }

        .caption {
            background: rgba(0, 0, 0, 0.5); /* semi-transparent dark box */
            padding: 40px 50px;
            border-radius: 10px;
            max-width: 600px;
        }

/* Quick Access Container */
.quick-access {
    display: flex;
    justify-content: space-between; /* spread cards across the row */
    flex-wrap: nowrap;               /* keep all cards in one line */
    margin: 20px auto;
    margin: 1cm auto 0 auto;
    max-width: 1000px;              /* adjust to fit 4 cards */
    gap: 35px;                       /* 20px gap (~2cm) between cards */
    margin-bottom: 30px;
}

/* Quick Access Card */
.card {
    flex: 1 1 0;                    /* flexible width */
    max-width: 230px;                /* same as services card */
    background-color: white;
    text-align: center;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    cursor: pointer;
    opacity: 0;
    transform: translateY(50px);
    transition: all 0.8s ease-out;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
}
.card:nth-child(1) button { margin-top: 30px; }
.card:nth-child(2) button { margin-top: 52px; }
/* Animate in */
.card.show {
    opacity: 1;
    transform: translateY(0);
}

/* Card image */
.card img {
    width: 200px;
    margin-bottom: 10px;
    transition: transform 0.5s ease;
}

/* Headings & paragraph */
.card h3 {
    color: #0077b6;
    margin-bottom: 10px;
    font-size: 20px;
}

.card p {
    font-size: 18px;
    color: #000;
}

/* Hover effect */
.card:hover {
    transform: scale(1.05);
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.card:hover img {
    transform: scale(1.1);
}

        /* stats */
 .stats {
    display: flex;
    justify-content: space-around;
    flex-wrap: wrap;
    text-align: center;
    padding: 50px 20px;
    background-color: #edf6f9;
}

.stat {
    margin: 20px;
    font-size: 30px;
    color: #0077b6;
    font-weight: bold;
}

.stat p {
    font-size: 18px;
    color: #000;
    margin-top: 5px;
}
/* About blocks */
.about-block {
    padding: 10px 90px;
    margin: 30px auto;
    border-radius: 15px;
    color: #023e8a;
    max-width: 900px;
    opacity: 0;
    transition: all 1s ease-out;
}
/* Slide in from left */
.slide-left {
    transform: translateX(-50px);
}

.slide-left.show {
    transform: translateX(0);
    opacity: 1;
}

/* Slide in from right */
.slide-right {
    transform: translateX(50px);
}

.slide-right.show {
    transform: translateX(0);
    opacity: 1;
}

/* Headings */
.about-block h2 {
    font-family: 'Elephant', sans-serif;
    font-size: 45px;
    margin-bottom: 25px;
    text-align: center; /* centers the heading */
}

/* Paragraphs */
.about-block p {
    font-size: 20px;
    line-height: 1.6;
    text-align: center;
}
        /* Doctors Section */
        .doctors {
            padding: 50px;
            text-align: center;
        }

            .doctors h2 {
                color: #0077b6;
                margin-bottom: 30px;
                font-family: 'Elephant', sans-serif;
                font-size: 40px;
            }

        .doctor-cards {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 25px;
        }

        .doctor {
            background-color: white;
            width: 280px; /* increased from 250px */
            padding: 25px; /* increased from 20px */
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            cursor: pointer;
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.6s ease-out;
        }

            .doctor.show {
                opacity: 1;
                transform: translateY(0);
            }

            .doctor img {
                width: 100%;
                border-radius: 10px;
                margin-bottom: 12px; /* slightly more spacing */
                object-fit: cover;
                transition: transform 0.3s ease;
            }

            .doctor:hover img {
                transform: scale(1.1);
            }

            .doctor:hover {
                transform: translateY(-5px);
            }

            .doctor h4 {
                margin: 10px 0; /* more spacing */
                color: #0077b6;
                font-size: 20px; /* bigger font */
            }

            .doctor p {
                font-size: 16px; /* bigger paragraph text */
            }

        /* Services */
        .services {
            background-color: #edf6f9;
            padding: 50px;
            text-align: center;
        }

            .services h2 {
                color: #0077b6;
                margin-bottom: 30px;
                font-family: 'Bauhaus 93', sans-serif;
                font-size: 40px;
            }

        .service h4 {
            font-size: 24px;
            color: #0077b6;
        }

        .service-list {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 25px;
        }

        .service {
            width: 230px;
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 123, 255, 0.3); /* subtle blue */
            cursor: pointer;
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.5s ease-out;
        }

            .service.show {
                opacity: 1;
                transform: translateY(0);
            }

            .service p {
                font-size: 18px;
            }

            .service:hover {
                box-shadow: 0 5px 20px rgba(0, 123, 255, 0.5); /* stronger blue glow */
                transform: scale(1.05); /* slightly enlarge */
            }

        /* Hotline */
        .hotline {
            background-color: #0077b6;
            color: white;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.8s ease-out;
        }

            .hotline.show {
                opacity: 1;
                transform: translateY(0);
            }

            .hotline h2 {
                font-size: 22px;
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


/* ===== Mobile Responsive ===== */
@media (max-width: 768px) {

    .quick-access, .doctor-cards, .service-list {
        flex-direction: column;
        align-items: center;
        gap: 20px; /* spacing between cards */
    }

    .card, .doctor, .service {
        width: 95%;           /* almost full width */
        max-width: 400px;     /* optional cap */
        min-height: auto;      /* let height grow with content */
        margin: 0 auto;       /* center horizontally */
        padding: 20px;        /* inner spacing */
        box-sizing: border-box;
        overflow: visible;    /* allow content to show fully */
        display: flex;
        flex-direction: column; /* stack image, text, button */
        align-items: center;    /* center contents horizontally */
        text-align: center;
    }

    .card img, .doctor img, .service img {
        max-width: 100%;       /* scale images to card width */
        height: auto;
        margin-bottom: 15px;
    }

    .card h3, .card p, .doctor h4, .doctor p, .service h4, .service p {
        word-wrap: break-word;  /* wrap long text */
        margin: 5px 0;
    }

    .card button, .doctor button, .service button {
        margin-top: 10px;       /* space between text and button */
    }

    /* Stats section spacing */
    .stats-section {
        margin-top: 50px;
        padding: 0 10px;
        box-sizing: border-box;
    }
}

        /* ==================== Buttons inside Cards / Doctors / Services ==================== */
.card button,
.doctor form button,
.service form button {
    display: inline-block;
    padding: 10px 20px;
    margin-top: 15px;
    font-size: 16px;
    font-weight: 600;
    color: #fff;
    background-color: #0077b6; /* Matches your theme blue */
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: background-color 0.3s ease, transform 0.2s ease;
    text-decoration: none;
}

/* Hover effect for buttons */
.card button:hover,
.doctor form button:hover,
.service form button:hover {
    background-color: #005f99; /* Darker blue on hover */
    transform: translateY(-2px); /* slight lift effect */
}

/* Make buttons full width inside cards/services/doctors if desired */
.card button,
.doctor form button,
.service form button {
    width: 30%;
    text-align: center;
}

/* ==================== Footer bottom buttons (if using forms) ==================== */
.footer-bottom form button {
    width: auto;
    display: inline-block;
    padding: 5px 10px;
    background-color: transparent;
    color: #90e0ef;
    border: none;
    cursor: pointer;
}

.footer-bottom form button:hover {
    color: #00b4d8;
    text-decoration: underline;
}
/* Search Section */
.search-section{
    width:90%;
    margin:50px auto 30px;
    padding:25px;
    background:#fff;
    border-radius:12px;
    box-shadow:0 4px 20px rgba(0,0,0,0.1);
    text-align:center;
    display:flex;
    flex-direction:column;
    align-items:center;
    gap:15px;
}
.search-section h2{
    margin-bottom:0;
    color:#003366;
    font-size:28px;
}
.search-container{
    width:100%;
    display:flex;
    justify-content:center;
    gap:10px;
}
.search-container input{
    width:60%;
    padding:12px 20px;
    border-radius:8px;
    border:1px solid #ccc;
    font-size:16px;
}
.search-container button{
    padding:12px 25px;
    background:#0077b6;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;
    transition:.3s;
}
.search-container button:hover{
    background:#005f92;
}
#searchError {
    color: red;
    font-weight: bold;
    text-align: center;
    margin-top: 10px;
}
    </style>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          integrity="sha512-pap... (truncated)"
          crossorigin="anonymous"
          referrerpolicy="no-referrer" />
</head>
<body>
 <!-- Welcome Message -->
    <?php if ($isLoggedIn): ?>
        <section class="welcome-message">
            <?php
            if ($role === 'doctor') {
                echo "<h1>Welcome to MediCare Plus! Dr. " . htmlspecialchars($full_name) . "! Ready to care for your patients today?</h1>";
            } elseif ($role === 'admin') {
                echo "<h1>Welcome to MediCare Plus! Admin " . htmlspecialchars($full_name) . "! Manage the system efficiently.</h1>";
            } else { // patient
                echo "<h1>Welcome to MediCare Plus! " . htmlspecialchars($full_name) . "! Your health is our top priority.</h1>";
            }
            ?>
        </section>
    <?php endif; ?>

<!-- HEADER -->
    <header>
    <div class="logo">
        <img src="images/icon.png" alt="MediCare Plus Logo">
        <h1>MediCare Plus</h1>
    </div>

    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="doctors.php">Doctors</a></li>
            <li><a href="services.php">Services</a></li>
            <li><a href="#about">About</a></li>
            <li><a href="contact.php">Contact</a></li>

            <?php if ($isLoggedIn): ?>
                <?php if($role === 'admin'): ?>
                    <li><a href="admin_dashboard.php">Dashboard</a></li>
                <?php elseif($role === 'doctor'): ?>
                    <li><a href="doctor_dashboard.php">Dashboard</a></li>
                <?php else: ?>
                    <li><a href="patient_dashboard.php">Dashboard</a></li>
                <?php endif; ?>
                <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
                <li><a href="signup.php">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="menu-toggle" id="menu-toggle">
        <i class="fas fa-bars"></i>
    </div>
</header>

<!-- HERO -->
<section class="hero">
    <div class="caption">
        <h2>Your Health, Our Priority</h2>
        <p>Quality care made simple and accessible for everyone. </p>
        <form method="GET">
            <button name="redirect" value="appointment">Book an Appointment</button>
        </form>
    </div>
</section>

<section class="search-section">
    <form method="GET" action="search_handler.php" class="search-container">
        <input type="text" name="query" placeholder="Search services or doctors..." required
               value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">
        <button type="submit">Search</button>
    </form>

    <?php
    if ($noresult) {
        $searchTerm = isset($_GET['query']) ? htmlspecialchars($_GET['query']) : '';
        echo '<div id="searchError" style="color:red; font-weight:bold; margin-top:10px;">
              No search results found for "' . $searchTerm . '"</div>';
    }
    ?>
</section>

<!-- QUICK ACCESS -->
<section id="quick-access" class="quick-access">
    <div class="card">
        <form method="GET">
            <input type="hidden" name="redirect" value="doctors">
            <img src="images/doctor1.jpg" alt="Find Doctor">
            <h3>Find a Doctor</h3>
            <p>Search by specialization, availability, or rating.</p>
            <button type="submit">Go</button>
        </form>
    </div>
<div class="card">
        <form method="GET">
            <input type="hidden" name="redirect" value="appointment">
            <img src="images/appointment1.jpg" alt="Book Appointment">
            <h3>Book Appointment</h3>
            <p>Schedule your visit quickly and easily.</p>
            <button type="submit">Go</button>
        </form>
    </div>
<div class="card">
        <form method="GET">
            <input type="hidden" name="redirect" value="services">
            <img src="images/service1.jpg" alt="Services">
            <h3>Our Services</h3>
            <p>Discover quality healthcare services for your needs.</p>
            <button type="submit">Go</button>
        </form>
    </div>
    <div class="card">
        <form method="GET">
            <input type="hidden" name="redirect" value="hotlines">
            <img src="images/hotline1.jpg" alt="Hotlines">
            <h3>Hotlines</h3>
            <p>24/7 support for medical inquiries.</p>
            <button type="submit">Go</button>
        </form>
    </div>
</section>

<!-- Stats Section-->
<section class="stats">
    <div class="stat">
        <span class="count" data-target="800">0</span>+
        <p>Consultations Per Day</p>
    </div>
    <div class="stat">
        <span class="count" data-target="100000">0</span>+
        <p>Surgeries</p>
    </div>
    <div class="stat">
        <span class="count" data-target="40000">0</span>+
        <p>Baby Deliveries</p>
    </div>
    <div class="stat">
        <span class="count" data-target="50000">0</span>+
        <p>Bed Capacity</p>
    </div>
</section>

<!-- ABOUT SECTION -->
<section id="about" class="about">
    <!-- About Us -->
    <div class="about-block slide-left" style="background-color: #caf0f8;">
        <h2>About Us</h2>
        <p>
            MediCare Plus is committed to providing the best healthcare services with professional doctors, 
            advanced facilities, and a patient-first approach. Your health and wellbeing is our priority.
        </p>
    </div>

    <!-- Our Vision -->
    <div class="about-block slide-right" style="background-color: #ade8f4;">
        <h2>Our Vision</h2>
        <p>
            To redefine healthcare by integrating advanced medicine, innovative technology, and heartfelt care 
            for every life we touch.
        </p>
    </div>

    <!-- Our Mission -->
    <div class="about-block slide-left" style="background-color: #90e0ef;">
        <h2>Our Mission</h2>
        <p>
            Our mission is to empower skilled healthcare professionals with modern facilities, 
            offer accessible and affordable treatments to all communities, ensure patient satisfaction 
            through efficient, ethical, and transparent care, and collaborate with medical experts to 
            provide comprehensive treatment for every individual we serve.
        </p>
    </div>
</section>

<!-- FEATURED DOCTORS -->
<section class="doctors">
    <h2>Featured Doctors</h2>
    <div class="doctor-cards">
        <div class="doctor">
            <form method="GET">
                <input type="hidden" name="redirect" value="doctors">
                <img src="images/doctor2.jpg" alt="Dr. Amanda Silva">
                <h4>Dr. Amanda Silva</h4>
                <p>Cardiology Specialist</p>
                <button type="submit">View</button>
            </form>
        </div>
        <div class="doctor">
            <form method="GET">
                <input type="hidden" name="redirect" value="doctors">
                <img src="images/doctor4.webp" alt="Dr. John Perera">
                <h4>Dr. John Perera</h4>
                <p>Pediatrics Specialist</p>
                <button type="submit">View</button>
            </form>
        </div>
        <div class="doctor">
            <form method="GET">
                <input type="hidden" name="redirect" value="doctors">
                <img src="images/doctor3.jpg" alt="Dr. Nadeesha Fernando">
                <h4>Dr. Nadeesha Fernando</h4>
                <p>Radiology Specialist</p>
                <button type="submit">View</button>
            </form>
        </div>
    </div>
</section>

<!-- SERVICES -->
<section class="services">
    <h2>Our Services</h2>
    <div class="service-list">
        <div class="service">
            <form method="GET">
                <input type="hidden" name="redirect" value="services">
                <h4>Cardiology❤️</h4>
                <p>Heart care and consultation services.</p>
                <button type="submit">Go</button>
            </form>
        </div>
        <div class="service">
            <form method="GET">
                <input type="hidden" name="redirect" value="services">
                <h4>Pediatrics🍼</h4>
                <p>Child healthcare and pediatric consultations.</p>
                <button type="submit">Go</button>
            </form>
        </div>
        <div class="service">
            <form method="GET">
                <input type="hidden" name="redirect" value="services">
                <h4>Radiology📡</h4>
                <p>Advanced imaging and diagnostic services.</p>
                <button type="submit">Go</button>
            </form>
        </div>
        <div class="service">
            <form method="GET">
                <input type="hidden" name="redirect" value="services">
                <h4>Laboratory🧪</h4>
                <p>Comprehensive lab tests and diagnostics.</p>
                <button type="submit">Go</button>
            </form>
        </div>
    </div>
</section>


    <!-- HOTLINE -->
    <section class="hotline" id="hotline">
        <h2>Call Our 24/7 Hotline: +94 123 456 789</h2>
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
                      <?php if($role === 'admin'): ?>
                          <li><a href="admin_dashboard.php">Dashboard</a></li>
                      <?php elseif($role === 'doctor'): ?>
                          <li><a href="doctor_dashboard.php">Dashboard</a></li>
                     <?php else: ?>
                         <li><a href="patient_dashboard.php">Dashboard</a></li>
                     <?php endif; ?>
                     <li><a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a></li>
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
                <form method="GET" style="display:inline;"><button type="submit" name="redirect" value="privacy">Privacy Policy</button></form> |
            <form method="GET" style="display:inline;"><button type="submit" name="redirect" value="terms">Terms & Conditions</button></form>
            </p>
        </div>
    </footer>


<!-- HAMBURGER MENU SCRIPT -->
<script>
    const menuToggle = document.getElementById('menu-toggle');
    const navLinks = document.querySelector('nav ul');

    menuToggle.addEventListener('click', () => {
        navLinks.classList.toggle('show');
    });

    // CSS Scroll Animations

    // Existing scroll elements
    const scrollElements = document.querySelectorAll('.card, .about, .doctor, .service, .hotline');

    // New About Section scroll elements
       const aboutScrollElements = document.querySelectorAll('.about-block');

    // Check if element is in viewport
    function elementInView(el) {
        const rect = el.getBoundingClientRect();
        return rect.top <= (window.innerHeight || document.documentElement.clientHeight) - 50 &&
               rect.bottom >= 0;
    }

    // Add or remove 'show' class based on viewport for existing elements
    function displayScrollElement() {
        scrollElements.forEach(el => {
            if (elementInView(el)) {
                el.classList.add('show');  // animate in
            } else {
                el.classList.remove('show'); // reset for next scroll
            }
        });

        // Add or remove 'show' class for About section elements
        aboutScrollElements.forEach(el => {
            if (elementInView(el)) {
                el.classList.add('show');   // animate in
            } else {
                el.classList.remove('show'); // reset for next scroll
            }
        });
    }

    // Run on scroll and page load
    window.addEventListener('scroll', displayScrollElement);
    window.addEventListener('load', displayScrollElement);

    // Counter Animation
    const counters = document.querySelectorAll('.count');
    const speed = 200; // higher = slower

    counters.forEach(counter => {
        const updateCount = () => {
            const target = +counter.getAttribute('data-target');
            const count = +counter.innerText;

            // Calculate increment
            const increment = Math.ceil(target / speed);

            if(count < target) {
                counter.innerText = count + increment;
                setTimeout(updateCount, 20); // update every 20ms
            } else {
                counter.innerText = target;
            }
        }

        // Animate only when visible
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if(entry.isIntersecting){
                    updateCount();
                    observer.unobserve(counter);
                }
            });
        }, { threshold: 0.5 });

        observer.observe(counter);
    });
</script>
</body>
</html>