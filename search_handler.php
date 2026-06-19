<?php
session_start();
include 'includes/dbconnect.php';

// Hardcoded services
$services = [
    "consultation" => "services.php?service=consultation",
    "outpatient services" => "services.php?service=outpatient",
    "opd" => "services.php?service=outpatient",
    "emergency" => "services.php?service=emergency",
    "emergency & trauma care" => "services.php?service=emergency",
    "surgery" => "services.php?service=surgery",
    "general surgery" => "services.php?service=surgery",
    "orthopedic surgery" => "services.php?service=surgery",
    "cardiology" => "services.php?service=cardiology",
    "pediatrics" => "services.php?service=pediatrics",
    "obgyn" => "services.php?service=obgyn",
    "oncology" => "services.php?service=oncology",
    "neurology" => "services.php?service=neurology",
    "psychiatry" => "services.php?service=psychiatry",
    "dentistry" => "services.php?service=dentistry",
    "radiology" => "services.php?service=radiology",
    "laboratory" => "services.php?service=laboratory",
    "x-ray" => "services.php?service=radiology",
    "ct scan" => "services.php?service=radiology",
    "mri" => "services.php?service=radiology",
    "ultrasound" => "services.php?service=radiology",
    "physiotherapy" => "services.php?service=physiotherapy",
    "telemedicine" => "services.php?service=telemedicine",
    "vaccinations" => "services.php?service=vaccinations",
    "health checkups" => "services.php?service=checkups",
    "nutrition" => "services.php?service=nutrition"
];

if (isset($_GET['query'])) {
    $query = strtolower(trim($_GET['query']));

    // 1️⃣ Check doctors
    $stmt = $conn->prepare("SELECT * FROM doctors WHERE LOWER(name) LIKE ? OR LOWER(speciality) LIKE ? OR LOWER(department_name) LIKE ? OR LOWER(hospital_name) LIKE ?");
    $likeQuery = "%".$query."%";
    $stmt->bind_param("ssss", $likeQuery, $likeQuery, $likeQuery, $likeQuery);
    $stmt->execute();
    $doctorResults = $stmt->get_result();

    if ($doctorResults->num_rows > 0) {
        // Match found → redirect to doctors.php
        header("Location: doctors.php?search=" . urlencode($query));
        exit();
    }

    // 2️⃣ Check hardcoded services
    foreach ($services as $key => $url) {
        if (strpos($query, $key) !== false) {
            // Match found → redirect to services.php
            header("Location: " . $url);
            exit();
        }
    }

    // 3️⃣ No match → stay on index.php with noresult
    header("Location: index.php?noresult=1&query=" . urlencode($query));
    exit();
} else {
    // No query provided → just go back to index.php
    header("Location: index.php");
    exit();
}
