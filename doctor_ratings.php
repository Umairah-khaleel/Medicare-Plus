<?php
session_start();
include 'includes/dbconnect.php';

if (!isset($_GET['doctor_id'])) {
    die("Invalid doctor");
}

$doctor_id = intval($_GET['doctor_id']);

// FETCH DOCTOR DETAILS + AVG RATING
$doctor = mysqli_query($conn, "
    SELECT d.*, u.profile_pic,
           (SELECT AVG(rating) FROM doctor_ratings WHERE doctor_id = d.doctor_id) AS avg_rating,
           (SELECT COUNT(*) FROM doctor_ratings WHERE doctor_id = d.doctor_id) AS total_reviews
    FROM doctors d
    JOIN users u ON d.user_id = u.user_id
    WHERE doctor_id = $doctor_id
");

$doc = mysqli_fetch_assoc($doctor);

// FETCH ALL RATINGS
$reviews = mysqli_query($conn, "
    SELECT r.*, u.name AS username, u.profile_pic AS user_pic 
    FROM doctor_ratings r
    JOIN users u ON r.user_id = u.user_id
    WHERE doctor_id = $doctor_id
    ORDER BY created_at DESC
");

// HANDLE NEW RATING SUBMISSION
if (isset($_POST['submit_rating'])) {

    if (!isset($_SESSION['user_id'])) {
        echo "<script>alert('You must be logged in to rate.');</script>";
    } else {
        $user_id = $_SESSION['user_id'];
        $rating = intval($_POST['rating']);
        $comment = mysqli_real_escape_string($conn, $_POST['comment']);

        // Prevent duplicate ratings
        $check = mysqli_query($conn,"
            SELECT * FROM doctor_ratings 
            WHERE doctor_id=$doctor_id AND user_id=$user_id
        ");

        if (mysqli_num_rows($check) > 0) {
            echo "<script>alert('You have already rated this doctor.');</script>";
        } else {
            mysqli_query($conn, "
                INSERT INTO doctor_ratings(doctor_id, user_id, rating, comment)
                VALUES($doctor_id, $user_id, $rating, '$comment')
            ");
            echo "<script>alert('Thank you for your review!'); window.location='doctor_ratings.php?doctor_id=$doctor_id'; </script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Doctor Ratings | <?php echo $doc['name']; ?></title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}

.container {
    width: 90%;
    margin: 40px auto;
}

/* Doctor Profile Header */
.doctor-header {
    display: flex;
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    gap: 25px;
}

.doctor-header img {
    width: 180px;
    height: 180px;
    border-radius: 15px;
    object-fit: cover;
}

.doc-info h2 {
    font-size: 28px;
    color: #003366;
    margin-bottom: 5px;
}

.rating-stars {
    color: #ffb400;
    font-size: 22px;
    margin: 10px 0;
}

/* Review Box */
.review-box {
    background: white;
    padding: 25px;
    border-radius: 15px;
    margin-top: 40px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.review-item {
    border-bottom: 1px solid #ddd;
    padding: 15px 0;
    display: flex;
    gap: 15px;
}

.review-item:last-child {
    border-bottom: none;
}

.review-item img {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    object-fit: cover;
}

.review-content {
    flex: 1;
}

.review-content h4 {
    margin: 0;
    color: #003366;
}

.review-stars {
    color: #f4b400;
    font-size: 17px;
    margin-top: 4px;
}

/* Submit Review */
.rating-form {
    background: white;
    margin-top: 40px;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.rating-form h3 {
    margin-bottom: 15px;
    color: #003366;
}

textarea {
    width: 100%;
    height: 110px;
    padding: 10px;
    font-size: 14px;
    border-radius: 10px;
    border: 1px solid #aaa;
}

select, button {
    padding: 10px;
    font-size: 15px;
    border-radius: 8px;
    border: none;
}

button {
    background: #0077b6;
    color: white;
    cursor: pointer;
    transition: .3s;
}

button:hover {
    background: #005f92;
}

/* Back Button */
.back-btn {
    margin: 25px 0;
    display: inline-block;
    background: #0077b6;
    color: white;
    padding: 10px 25px;
    border-radius: 8px;
    text-decoration: none;
}
</style>
</head>
<body>

<div class="container">

<!-- Back -->
<a class="back-btn" href="doctors.php">← Back to Doctors</a>

<!-- DOCTOR HEADER -->
<div class="doctor-header">
    <img src="uploads/<?php echo $doc['profile_pic']; ?>">

    <div class="doc-info">
        <h2><?php echo $doc['name']; ?></h2>
        <p><strong>Speciality:</strong> <?php echo $doc['speciality']; ?></p>
        <p><strong>Qualification:</strong> <?php echo $doc['qualification']; ?></p>
        <p><strong>Hospital:</strong> <?php echo $doc['hospital_name']; ?></p>

        <div class="rating-stars">
            ★ <?php echo number_format($doc['avg_rating'],1); ?>/5  
            <small>(<?php echo $doc['total_reviews']; ?> reviews)</small>
        </div>
    </div>
</div>


<!-- REVIEW LIST -->
<div class="review-box">
    <h3>Patient Reviews</h3>

    <?php if (mysqli_num_rows($reviews) == 0): ?>
        <p>No reviews yet. Be the first to review!</p>
    <?php endif; ?>

    <?php while($r = mysqli_fetch_assoc($reviews)): ?>
        <div class="review-item">
            <img src="uploads/<?php echo $r['user_pic']; ?>">

            <div class="review-content">
                <h4><?php echo $r['username']; ?></h4>

                <div class="review-stars">
                    <?php echo str_repeat("★", $r['rating']); ?>
                    <?php echo str_repeat("☆", 5 - $r['rating']); ?>
                </div>

                <p><?php echo $r['comment']; ?></p>

                <small><?php echo $r['created_at']; ?></small>
            </div>
        </div>
    <?php endwhile; ?>
</div>


<!-- SUBMIT REVIEW -->
<div class="rating-form">
    <h3>Write a Review</h3>

    <form method="POST">
        <label>Rating:</label><br>
        <select name="rating" required>
            <option value="5">★★★★★ (5 - Excellent)</option>
            <option value="4">★★★★☆ (4 - Good)</option>
            <option value="3">★★★☆☆ (3 - Average)</option>
            <option value="2">★★☆☆☆ (2 - Poor)</option>
            <option value="1">★☆☆☆☆ (1 - Very Bad)</option>
        </select>

        <br><br>
        <label>Comment:</label><br>
        <textarea name="comment" placeholder="Write your feedback..." required></textarea>

        <br><br>
        <button type="submit" name="submit_rating">Submit Review</button>
    </form>
</div>

</div>
</body>
</html>
