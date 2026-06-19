<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// Check if user is logged in
if(!isset($_SESSION['user_id'])){
    echo '<script>alert("Please log in first."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch current user data
$stmt = $conn->prepare("SELECT username, full_name, email, phone, dob, address, profile_pic FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Initialize messages
$success = false;
$error = false;
$message = "";

// Handle form submission
if(isset($_POST['update_profile'])){
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dob = $_POST['dob'];
    $address = trim($_POST['address']);
    $profile_pic_path = $user['profile_pic']; // keep current pic by default

    // Handle profile picture upload
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0){
        $allowed_types = ['jpg','jpeg','png','gif'];
        $file_name = $_FILES['profile_pic']['name'];
        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if(in_array($file_ext, $allowed_types)){
            $new_file_name = "user_".$user_id."_".time().".".$file_ext;
            $upload_dir = "uploads/";
            if(!is_dir($upload_dir)){
                mkdir($upload_dir, 0755, true);
            }
            $upload_path = $upload_dir.$new_file_name;
            if(move_uploaded_file($file_tmp, $upload_path)){
                $profile_pic_path = $upload_path;
            } else {
                $error = true;
                $message = "Failed to upload profile picture.";
            }
        } else {
            $error = true;
            $message = "Invalid file type. Only JPG, JPEG, PNG, GIF allowed.";
        }
    }

    if(!$error){
        $update_stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, phone=?, dob=?, address=?, profile_pic=? WHERE user_id=?");
        $update_stmt->bind_param("ssssssi", $full_name, $email, $phone, $dob, $address, $profile_pic_path, $user_id);

        if($update_stmt->execute()){
            $success = true;
            $message = "Profile updated successfully!";
            // Refresh user data
            $user['full_name'] = $full_name;
            $user['email'] = $email;
            $user['phone'] = $phone;
            $user['dob'] = $dob;
            $user['address'] = $address;
            $user['profile_pic'] = $profile_pic_path;
        } else {
            $error = true;
            $message = "Error updating profile: ".$update_stmt->error;
        }
        $update_stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profile | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Roboto',sans-serif; background: linear-gradient(90deg, #0077b6, #0096c7); padding:20px; }
.container { max-width:600px; margin:auto; background:#fff; padding:30px; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,0.1);}
h2 { text-align:center; margin-bottom:20px; color:#333;}
form label { display:block; margin:10px 0 5px; font-weight:500;}
form input, form textarea { width:100%; padding:10px; border-radius:6px; border:1px solid #ccc; margin-bottom:15px; font-size:16px;}
form input[type="file"] { padding:3px; }
button { padding:12px; border:none; border-radius:8px; background:#0077b6; color:#fff; font-size:16px; cursor:pointer; width:100%; transition:0.3s;}
button:hover { background:#0096c7;}
.message { text-align:center; margin-bottom:15px; font-weight:500;}
.success { color:green;}
.error { color:red;}
.profile-pic { display:block; margin:10px auto; width:120px; height:120px; object-fit:cover; border-radius:50%; border:2px solid #0077b6;}
.change-link {
    text-align:center;
    margin-bottom: 20px;
}
.change-link a {
    color:#0077b6;
    font-weight:500;
    text-decoration:none;
}
.change-link a:hover {
    text-decoration:underline;
}
.back-link {
    text-align: center;
    margin-top: 15px;
}
</style>
</head>
<body>

<div class="container">
<h2>Edit Profile</h2>

<?php if($success || $error): ?>
    <div class="message <?php echo $success ? 'success' : 'error'; ?>">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

    <?php if($user['profile_pic']): ?>
        <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile Picture" class="profile-pic">
    <?php endif; ?>

    <!-- ✅ NEW LINK ADDED BELOW PROFILE PICTURE -->
    <div class="change-link">
        <a href="change_credentials.php">Change Username & Password</a>
    </div>

    <label for="full_name">Full Name</label>
    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>

    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

    <label for="phone">Phone</label>
    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>

    <label for="dob">Date of Birth</label>
    <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($user['dob']); ?>" required>

    <label for="address">Address</label>
    <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>

    <label for="profile_pic">Profile Picture</label>
    <input type="file" id="profile_pic" name="profile_pic" accept="image/*">

    <button type="submit" name="update_profile">Update Profile</button>
</form>

<div class="back-link">
    <?php
    // Determine dashboard based on user role
    $role = $_SESSION['role'] ?? 'patient'; // default
    $dashboard = 'patient_dashboard.php';

    if($role === 'admin') $dashboard = 'admin_dashboard.php';
    if($role === 'doctor') $dashboard = 'doctor_dashboard.php';

    echo '<a href="' . $dashboard . '">Back to Dashboard</a>';
    ?>
</div>

</div>

</body>
</html>
