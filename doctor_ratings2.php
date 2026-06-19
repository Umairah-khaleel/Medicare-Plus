<?php
session_start();
include 'includes/dbconnect.php';

if(!isset($_GET['doctor_id'])) {
    die("No doctor selected.");
}

$doctor_id = intval($_GET['doctor_id']);

// Get doctor info
$doc_query = mysqli_query($conn, "SELECT d.*, u.profile_pic 
                                  FROM doctors d 
                                  JOIN users u ON d.user_id = u.user_id 
                                  WHERE d.doctor_id=$doctor_id");
$doctor = mysqli_fetch_assoc($doc_query);

if(!$doctor){
    die("Doctor not found.");
}

// Get doctor ratings with reviewer names & profile pics
$ratings_query = mysqli_query($conn, "
    SELECT dr.*, u.full_name AS reviewer_name, u.profile_pic AS reviewer_pic
    FROM doctor_ratings dr
    LEFT JOIN users u ON dr.user_id = u.user_id
    WHERE dr.doctor_id=$doctor_id
    ORDER BY dr.created_at DESC
");

$ratings = [];
while($r = mysqli_fetch_assoc($ratings_query)){
    $ratings[] = $r;
}

// Calculate average rating
$avg_rating_query = mysqli_query($conn, "SELECT AVG(rating) as avg_rating FROM doctor_ratings WHERE doctor_id=$doctor_id");
$avg_rating_row = mysqli_fetch_assoc($avg_rating_query);
$avg_rating = $avg_rating_row['avg_rating'] ? number_format($avg_rating_row['avg_rating'], 1) : "0.0";

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($doctor['name']); ?> | Ratings</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body{
    margin:0; padding:0;
    font-family: Arial;
    background:#f5f5f5;
    color:#333;
}
.header{
    background: linear-gradient(to right, #0077b6, #00b4d8);
    color:white;
    padding:25px 20px;
    text-align:center;
}
.header h1{ margin:0; font-size:32px; }
.header p{ margin:5px 0 0; font-size:18px; }

.doctor-info{
    display:flex;
    align-items:center;
    gap:25px;
    background:#fff;
    margin:30px auto;
    padding:25px;
    width:90%;
    border-radius:15px;
    box-shadow:0 5px 20px rgba(0,0,0,0.1);
}
.doctor-info img{
    width:180px;
    height:180px;
    border-radius:50%;
    object-fit:cover;
    border:2px solid #0077b6;
}
.doctor-info .details h2{
    margin:0 0 10px;
    color:#003366;
    font-size:28px;
}
.doctor-info .details p{
    margin:3px 0;
    font-size:16px;
}
.avg-rating{
    margin-top:10px;
    font-size:20px;
    color:#f4b400;
}

.ratings-section{
    width:90%;
    margin:40px auto;
    padding:20px;
    background:#fff;
    border-radius:15px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
    display:flex;
    flex-direction: column;
}

.rating-card{
    background:#eef7ff;
    padding:15px;
    margin-bottom:15px;
    border-radius:10px;
    transition: transform .3s, box-shadow .3s;
    display:flex;
    gap:15px;
    align-items:flex-start;
    cursor:pointer;
}
.rating-card:hover{
    transform: scale(1.03);
    box-shadow:0 10px 25px rgba(0,0,0,0.2);
}

.reviewer-pic{
    width:60px;
    height:60px;
    border-radius:50%;
    object-fit:cover;
    border:2px solid #0077b6;
    transition: transform .3s ease;
}
.rating-card:hover .reviewer-pic{
    transform: scale(1.15); /* Slightly zoom when card is hovered */
}
.reviewer-pic:hover{
    transform: scale(1.4); /* Zoom more if profile pic itself hovered */
}

.rating-details{
    flex:1;
}

.rating-card .stars{
    color:#f4b400;
    font-size:18px;
}
.rating-card .reviewer{
    font-weight:bold;
    color:#0077b6;
    margin-top:3px;
}
.rating-card .comment{
    margin-top:5px;
    font-size:15px;
}
.no-ratings{
    text-align:center;
    font-size:18px;
    padding:20px;
    color:#555;
}

.back-btn{
    display:inline-block;
    margin:30px auto 60px;
    background:#0077b6;
    color:white;
    padding:12px 25px;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;
    transition:.3s;
    text-decoration:none;
}
.back-btn:hover{
    background:#005f92;
}
</style>
</head>
<body>

<div class="header">
    <h1><?php echo htmlspecialchars($doctor['name']); ?></h1>
    <p><?php echo htmlspecialchars($doctor['speciality']); ?> | <?php echo htmlspecialchars($doctor['hospital_name']); ?></p>
    <div class="avg-rating">★ <?php echo $avg_rating; ?>/5</div>
</div>

<div class="doctor-info">
    <img src="<?php echo $doctor['profile_pic']; ?>" alt="<?php echo htmlspecialchars($doctor['name']); ?>">
    <div class="details">
        <h2><?php echo htmlspecialchars($doctor['name']); ?></h2>
        <p><b>Speciality:</b> <?php echo htmlspecialchars($doctor['speciality']); ?></p>
        <p><b>Qualification:</b> <?php echo htmlspecialchars($doctor['qualification']); ?></p>
        <p><b>Hospital:</b> <?php echo htmlspecialchars($doctor['hospital_name']); ?></p>
        <p><b>Consultation Fee:</b> Rs. <?php echo htmlspecialchars($doctor['consultant_fee']); ?></p>
    </div>
</div>

<div class="ratings-section">
    <?php if(count($ratings) === 0): ?>
        <div class="no-ratings">No ratings yet for this doctor.</div>
    <?php else: ?>
        <?php foreach($ratings as $r): ?>
            <div class="rating-card">
                <img class="reviewer-pic" src="<?php echo htmlspecialchars($r['reviewer_pic'] ?? 'images/default-user.png'); ?>" alt="<?php echo htmlspecialchars($r['reviewer_name'] ?? 'Anonymous'); ?>">
                <div class="rating-details">
                    <div class="stars">
                        <?php for($i=0; $i<floor($r['rating']); $i++) echo "★"; ?>
                        <?php for($i=floor($r['rating']); $i<5; $i++) echo "☆"; ?>
                        (<?php echo $r['rating']; ?>/5)
                    </div>
                    <div class="reviewer"><?php echo htmlspecialchars($r['reviewer_name'] ?? 'Anonymous'); ?></div>
                    <div class="comment"><?php echo htmlspecialchars($r['comment']); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div style="text-align:center;">
    <a class="back-btn" href="doctors.php">← Back to Doctors</a>
</div>

</body>
</html>
