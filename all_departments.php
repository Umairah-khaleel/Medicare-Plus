<?php
session_start();
include 'includes/dbconnect.php';

$isLoggedIn = false;  // default
if(isset($_SESSION['user_id'])){
    $isLoggedIn = true;
}

// FEATURED DEPARTMENTS TO DISPLAY ON MAIN PAGE
$featured_departments = [
    "Neurology",
    "Pediatrics",
    "Dental",
    "Orthopedics",
    "Radiology",
    "Psychiatry",
    "Dermatology"
];

// MANUAL DEPARTMENT DESCRIPTIONS AND IMAGES
$departments_manual = [
    "Neurology" => [
        "description" => "Neurology Department deals with disorders of the nervous system, including the brain, spinal cord, 
                          and nerves. Our neurologists provide expert care for conditions like stroke, epilepsy, multiple sclerosis, 
                          Parkinson’s disease, and migraines, combining clinical expertise with advanced imaging and treatment techniques.",
        "image" => "images/brain.jpg",
        "gradient" => "linear-gradient(to right, #cda2ff, #a2cfff)"
    ],
    "Pediatrics" => [
        "description" => "Pediatrics Department is dedicated to the healthcare of infants, children, and adolescents. Our pediatricians
                          provide comprehensive care including routine checkups, vaccinations, developmental assessments, and treatment 
                          of acute and chronic illnesses, ensuring your child’s healthy growth and development.",
        "image" => "images/injection.jpg",
        "gradient" => "linear-gradient(to right, #fbd3e9, #bbf1fa)"
    ],
    "Dental" => [
        "description" => "Dental Department is dedicated to oral health and wellness. Our dentists provide preventive, restorative,
                          and cosmetic treatments, including cleanings, fillings, root canals, teeth whitening, and oral surgery,
                          ensuring a healthy and confident smile.",
        "image" => "images/tooth.jpg",
        "gradient" => "linear-gradient(to right, #ffffff, #2a9d8f)"
    ],
    "Orthopedics" => [
        "description" => "Orthopedics Department specializes in the musculoskeletal system, including bones, joints, ligaments, 
                          tendons, and muscles. Our orthopedic surgeons provide expert care for fractures, sports injuries, 
                          arthritis, joint replacements, and spinal disorders, focusing on restoring mobility and quality of life.",
        "image" => "images/orthopedics.webp",
        "gradient" => "linear-gradient(to right, #a8dadc, #457b9d)"
    ],
    "Radiology" => [
        "description" => "Radiology Department involves medical imaging to diagnose and sometimes treat diseases. 
                          Our radiologists perform X-rays, CT scans, MRI scans, and ultrasounds, providing accurate 
                          imaging reports to support timely diagnosis and effective treatment planning.",
        "image" => "images/xray.webp",
        "gradient" => "linear-gradient(to right, #cfd9df, #e2ebf0)"
    ],
    "Psychiatry" => [
        "description" => "Psychiatry Department specializes in mental health and emotional well-being. Our psychiatrists
                          offer counseling, therapy, and medication management for conditions such as anxiety, depression, 
                          stress disorders, and behavioral challenges, promoting overall psychological wellness.",
        "image" => "images/therapy.jpg",
        "gradient" => "linear-gradient(to right, #cfd9df, #e2ebf0)"
    ],
    "Dermatology" => [
        "description" => "Dermatology Department focuses on the diagnosis, treatment, and prevention of skin, hair, and nail 
                          disorders. Our dermatologists provide care for acne, eczema, psoriasis, skin infections, and cosmetic 
                          concerns, aiming to maintain healthy skin and enhance patient confidence.",
        "image" => "images/derm.jpg",
        "gradient" => "linear-gradient(to right, #a1c4fd, #c2e9fb)"
    ]
];

// GET ALL DISTINCT DEPARTMENTS ORDERED
$dep_query = mysqli_query($conn, "SELECT DISTINCT department_name FROM doctors ORDER BY department_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Our Doctors | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{
    margin:0; padding:0;
    background:#f5f5f5;
    font-family:Arial;
}

/* HERO */
.hero {
    position: relative;
    background-image: url('images/services1.jpg');
    background-repeat: no-repeat;
    background-position: center center;
    background-size: cover;
    height: 450px;
    color: #fff;
}
.hero-overlay {
    position: absolute;
    top:0; left:0; width:100%; height:100%;
    background: rgba(0,0,0,0.5);
    display:flex;
    flex-direction: column;
    justify-content:center;
    align-items:center;
    text-align:center;
}
.hero-overlay h1 { font-size: 48px; margin-bottom:15px; }
.hero-overlay p { font-size:18px; max-width:700px; }

/* Logo */
.logo {
    position: absolute;
    top:20px;
    left:20px;
    display:flex;
    align-items:center;
    gap:10px;
    z-index:10;
}
.logo img { height:70px; }
.logo span { color:white; font-size:27px; font-weight:bold; }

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
#suggestionBox{
    margin-top:10px; font-size:16px; color:#0077b6; cursor:pointer;
}
#suggestionBox:hover{text-decoration:underline;}

/* NEW — MESSAGE FOR NO RESULTS */
#noResultsMessage {
    font-size: 36px;
    font-weight: bold;
    color: #003366;
    text-align: center;
    margin-top: 120px;
    display: none;
}

/* Department Section */
.department-section{
    width:90%;
    margin:80px auto;
    padding:30px;
    border-radius:15px;
    color:#333;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
    opacity:0;
    transform:translateX(-80px);
    transition: opacity .8s ease, transform .8s ease;
}
.department-section.show{
    opacity:1;
    transform:translateX(0);
}

/* Header */
.department-header{
    display:flex;
    align-items:center;
    gap:25px;
}
.department-header img{
    width:150px; height:150px;
    border-radius:50%;
    object-fit:cover;
    border:2px solid black;
}
.department-info h2{
    font-size:32px;
    color:#003366;
    margin-bottom:10px;
}
.department-info p {
    color: #444;
    font-size:18px;
}

/* Doctor Cards */
.doctor-list{
    display:flex;
    gap:25px;
    flex-wrap:wrap;
    margin-top:30px;
}
.doctor-card{
    background:#fff;
    width:260px;
    padding:18px;
    border-radius:15px;
    box-shadow:0 5px 18px rgba(0,0,0,0.12);
    text-align:center;
    transition:.4s;
    cursor:pointer;
}
.doctor-card:hover{
    transform:scale(1.05);
    box-shadow:0 10px 30px rgba(0,0,0,0.25);
}
.doctor-card img{
    width:100%;
    height:190px;
    border-radius:12px;
    object-fit:cover;
    transition:.4s;
}
.doctor-card:hover img{ transform:scale(1.12); }

.doctor-card h3{
    color:#003366;
    margin:15px 0 6px;
    font-size:18px;
}
.rating{
    color:#f4b400;
    margin:6px 0;
}
.doctor-details{
    font-size:13px;
    color:#333;
}
.availability-box{
    text-align:left;
    background:#eef7ff;
    padding:10px;
    border-radius:10px;
    margin-top:12px;
    font-size:13px;
}
.availability-box b{
    color:#003366;
}
.view-ratings{
    display:inline-block;
    margin-top:8px;
    color:#0077b6;
    font-size:14px;
    text-decoration:underline;
}
#noResultsMessage {
    display: none; /* hidden by default, shown only when needed */
    text-align: center;
    margin-bottom: 20px;       /* spacing below the button */
    font-weight: bold;
    color: #0077b6;         /* match your theme */
    font-size: 18px;         /* readable size */
    padding: 10px 15px;      /* optional padding */
    border-radius: 8px;      /* optional rounded corners */
    background: #e0f0ff;     /* optional subtle background */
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
</style>
</head>
<body>

<div class="hero">
    <div class="logo">
        <img src="images/icon.png" alt="Hospital Logo">
        <span>MediCare Plus</span>
    </div>
    <div class="hero-overlay">
        <h1>Discover Our Specialty Departments</h1>
        <p>Browse all departments to find the care that best fits your needs.</p>
    </div>
</div>

<!-- Search Section -->
<div class="search-section">
    <h2>Search Our Doctors</h2>
    <div class="search-container">
        <input type="text" id="doctorSearch" placeholder="Search doctors by name, specialty, department or hospital">
        <select id="availabilityDay">
            <option value="">Any day</option>
            <option value="monday">Monday</option>
            <option value="tuesday">Tuesday</option>
            <option value="wednesday">Wednesday</option>
            <option value="thursday">Thursday</option>
            <option value="friday">Friday</option>
            <option value="saturday">Saturday</option>
            <option value="sunday">Sunday</option>
        </select>
        <button id="searchBtn">Search</button>
    </div>
    <div id="suggestionBox"></div>
</div>
<?php
$counter = 0;
$anyDepartmentsShown = false;
while($row = mysqli_fetch_assoc($dep_query)):
    $dept = $row['department_name'];
    if(!in_array($dept, $featured_departments)) continue;

    $anyDepartmentsShown = true;

    $dept_desc = isset($departments_manual[$dept]['description']) ? $departments_manual[$dept]['description'] : "Professional doctors dedicated to providing top-quality $dept care.";
    $dept_img  = isset($departments_manual[$dept]['image']) ? $departments_manual[$dept]['image'] : 'images/departments/default.jpg';
    $dept_gradient = isset($departments_manual[$dept]['gradient']) ? $departments_manual[$dept]['gradient'] : "linear-gradient(to right, #f5f7fa, #c3cfe2)";

    $doc_query = mysqli_query($conn,"SELECT d.*, u.profile_pic, (SELECT AVG(rating) FROM doctor_ratings WHERE doctor_id = d.doctor_id) AS avg_rating
                                   FROM doctors d
                                   JOIN users u ON d.user_id = u.user_id
                                   WHERE d.department_name='$dept'
                                   ORDER BY d.experience DESC");
?>
<section class="department-section" id="dept-<?php echo strtolower(str_replace(' ','-', $dept)); ?>" style="background:<?php echo $dept_gradient; ?>">
    <div class="department-header">
        <img src="<?php echo $dept_img; ?>" alt="<?php echo $dept; ?>">
        <div class="department-info">
            <h2><?php echo $dept; ?> Department</h2>
            <p><?php echo $dept_desc; ?></p>
        </div>
    </div>

    <div class="doctor-list">
    <?php while($doc = mysqli_fetch_assoc($doc_query)): 
        $avail_query = mysqli_query($conn,"SELECT * FROM doctor_availability WHERE doctor_id=".$doc['doctor_id']);
        $avail_days_arr = [];
        while($a = mysqli_fetch_assoc($avail_query)){
            $avail_days_arr[] = strtolower($a['day_of_week']);
        }
        $avail_days_str = implode(',', $avail_days_arr);
    ?>
        <div class="doctor-card" 
             data-doctor-name="<?php echo strtolower($doc['name']); ?>" 
             data-department="<?php echo strtolower($doc['department_name']); ?>" 
             data-speciality="<?php echo strtolower($doc['speciality']); ?>" 
             data-hospital="<?php echo strtolower($doc['hospital_name']); ?>" 
             data-availability="<?php echo $avail_days_str; ?>">
            <img src="<?php echo $doc['profile_pic']; ?>" alt="<?php echo $doc['name']; ?>">
            <h3><?php echo $doc['name']; ?></h3>
            <div class="rating">★ <?php echo number_format($doc['avg_rating'],1); ?>/5</div>
            <div class="doctor-details">
                <b style="color:#0077b6;"><?php echo $doc['speciality']; ?></b><br>
                <?php echo $doc['qualification']; ?><br>
                <?php echo $doc['hospital_name']; ?><br>
                Fee: Rs. <?php echo $doc['consultant_fee']; ?>
            </div>
            <div class="availability-box">
                <b>Available:</b><br>
                <?php
                if(empty($avail_days_arr)){
                    echo "No availability added";
                } else {
                    $avail_query2 = mysqli_query($conn,"SELECT * FROM doctor_availability WHERE doctor_id=".$doc['doctor_id']);
                    while($a = mysqli_fetch_assoc($avail_query2)){
                        echo $a['day_of_week']." — ".date("g:i A", strtotime($a['start_time']))." to ".date("g:i A", strtotime($a['end_time']))."<br>";
                    }
                }
                ?>
            </div>
            <a class="view-ratings" href="doctor_ratings2.php?doctor_id=<?php echo $doc['doctor_id']; ?>">View Ratings</a>
        </div>
    <?php endwhile; ?>
    </div>
</section>
<?php $counter++; endwhile; ?>

<!-- NO RESULTS MESSAGE -->
<div id="noResultsMessage">No search results found</div>
<!-- FOOTER -->
<footer>
    <div class="footer-container">
        <!-- Column 1: Quick Links -->
        <div class="footer-column">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="doctors.html">Doctors</a></li>
                <li><a href="services.html">Services</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if ($isLoggedIn): ?>
                <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="signup.php">Sign Up</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Contact Us</h3>
            <ul>
                <li><a href="mailto:info@medicareplus.lk">info@medicareplus.lk</a></li>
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
        <p>
            <form method="GET" style="display:inline;"><button type="submit" name="redirect" value="privacy">Privacy Policy</button></form> |
            <form method="GET" style="display:inline;"><button type="submit" name="redirect" value="terms">Terms & Conditions</button></form>
        </p>
    </div>
</footer>
<script>
// Continuous slide-in animation
const sections = document.querySelectorAll('.department-section');
function animateSections() {
    sections.forEach(sec => {
        const rect = sec.getBoundingClientRect();
        if(rect.top < window.innerHeight - 100 && rect.bottom > 0){
            sec.classList.add('show');
        } else {
            sec.classList.remove('show'); // allows re-animation when scrolling back
        }
    });
}
window.addEventListener('scroll', animateSections);
window.addEventListener('load', animateSections);

// Search & scroll functionality
const searchInput = document.getElementById('doctorSearch');
const searchBtn = document.getElementById('searchBtn');
const availabilitySelect = document.getElementById('availabilityDay');
const doctorCards = document.querySelectorAll('.doctor-card');
const noResultsMessage = document.getElementById('noResultsMessage');

function filterDoctors() {
    const query = searchInput.value.toLowerCase().trim();
    const day = availabilitySelect.value.toLowerCase().trim();
    let found = false;
    let firstVisible = null;

    doctorCards.forEach(card => {
        const name = card.dataset.doctorName;
        const dept = card.dataset.department;
        const spec = card.dataset.speciality;
        const hospital = card.dataset.hospital;
        const avail = card.dataset.availability;

        const matchQuery = query === "" || name.includes(query) || dept.includes(query) || spec.includes(query) || hospital.includes(query);
        const matchDay = day === "" || avail.includes(day);

        if(matchQuery && matchDay){
            card.style.display = "block";
            if(!firstVisible) firstVisible = card; // save first match
            found = true;
        } else {
            card.style.display = "none";
        }
    });

    if(found && firstVisible){
        firstVisible.scrollIntoView({behavior: "smooth", block: "center"});
        noResultsMessage.style.display = "none";
    }

    if(!found){
        noResultsMessage.style.display = "block";
        noResultsMessage.scrollIntoView({behavior: "smooth", block: "center"});
    }
}

// ONLY trigger search when button is clicked or Enter is pressed
searchBtn.addEventListener('click', filterDoctors);
searchInput.addEventListener('keypress', e => {
    if(e.key === 'Enter') filterDoctors();
});
</script>
</body>
</html>
