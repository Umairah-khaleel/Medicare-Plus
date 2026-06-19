<?php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ==== CHECK LOGIN ====
if(!isset($_SESSION['user_id'])){
    echo '<script>alert("Please log in first."); window.location.href="login.php";</script>';
    exit;
}

$user_id = $_SESSION['user_id'];

// ==== GET USER INFO ====
$stmt = $conn->prepare("SELECT username, profile_pic, password FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$current_username = $user['username'];
$current_profile_pic = $user['profile_pic'];
$current_password_hash = $user['password'];

// ==== MESSAGE VARIABLES ====
$success = false;
$errors = [
    'old_password' => '',
    'new_username' => '',
    'new_password' => '',
    'confirm_password' => ''
];

// ==== HANDLE FORM SUBMISSION ====
if(isset($_POST['update_credentials'])){
    
    $old_password = trim($_POST['old_password']);
    $new_username = trim($_POST['new_username']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    $error = false;

    // ----- Validate old password -----
    if(!password_verify($old_password, $current_password_hash)){
        $errors['old_password'] = "Your current password is incorrect.";
        $error = true;
    }

    // ----- Validate new username -----
    if($new_username !== $current_username){
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check_stmt->bind_param("s", $new_username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if($check_result->num_rows > 0){
            $errors['new_username'] = "Username already taken.";
            $error = true;
        }
        $check_stmt->close();
    }

    // ----- Validate new password length -----
    if(strlen($new_password) < 6 || strlen($new_password) > 15){
        $errors['new_password'] = "Password must be 6–15 characters long must include uppercase, lowercase, and a number.";
        $error = true;
    }

    // ----- Validate password confirmation -----
    if($new_password !== $confirm_password){
        $errors['confirm_password'] = "Passwords do not match.";
        $error = true;
    }

    // ----- Update credentials -----
    if(!$error){
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update_stmt = $conn->prepare("UPDATE users SET username=?, password=? WHERE user_id=?");
        $update_stmt->bind_param("ssi", $new_username, $hashed_new_password, $user_id);

        if($update_stmt->execute()){
            $success = true;
            $current_username = $new_username;
        } else {
            $errors['new_password'] = "Error updating credentials: " . $update_stmt->error;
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
<title>Change Credentials | MediCare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />

<style>
/* General Body & Container */
body {
    font-family: 'Roboto', sans-serif;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    padding: 20px;
}
.container {
    max-width: 600px;
    margin: auto;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

/* Headings */
h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

/* Labels & Input Groups */
label {
    display: block;
    margin: 12px 0 6px;
    font-weight: 500;
}
.input-group, input, textarea {
    width: 100%;
    box-sizing: border-box;
}
input, textarea {
    padding: 10px 40px 10px 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    margin-bottom: 5px;
    font-size: 16px;
}
input.error-field {
    border-color: red;
}
.input-group {
    position: relative;
}

/* Toggle password button */
.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 14px;
    color: #0077b6;
    font-weight: 500;
}

/* Buttons */
button {
    padding: 12px;
    border: none;
    border-radius: 8px;
    background: #0077b6;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    width: 100%;
    transition: 0.3s;
}
button:hover { background: #0096c7; }

/* Error & Success Messages */
.error-message {
    color: red;
    font-size: 14px;
    margin-bottom: 12px;
}
.success-message {
    color: green;
    font-weight: 500;
    text-align: center;
    margin-bottom: 15px;
}

/* Profile Picture */
.profile-pic {
    display: block;
    margin: 10px auto 20px auto;
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 50%;
    border: 2px solid #0077b6;
}

/* Back link */
.back-link {
    text-align: center;
    margin-top: 15px;
}
.back-link a {
    color: #0077b6;
    font-weight: 500;
    text-decoration: none;
}
.back-link a:hover { text-decoration: underline; }

</style>
</head>
<body>

<div class="container">

    <h2>Change Username & Password</h2>

    <!-- Success Message -->
    <?php if($success): ?>
        <div class="success-message">
            Credentials updated successfully! Please use your new login details next time.
        </div>
    <?php endif; ?>

    <!-- Profile Picture -->
    <?php if($current_profile_pic): ?>
        <img src="<?php echo htmlspecialchars($current_profile_pic); ?>" class="profile-pic">
    <?php endif; ?>

    <form method="POST">

        <!-- CURRENT USERNAME (Read-only) -->
        <label>Current Username</label>
        <input type="text" value="<?php echo htmlspecialchars($current_username); ?>" disabled>

        <!-- NEW USERNAME -->
        <label for="new_username">New Username</label>
        <input type="text" 
               id="new_username" 
               name="new_username" 
               value="<?php echo htmlspecialchars($new_username ?? $current_username); ?>" 
               class="<?php echo !empty($errors['new_username']) ? 'error-field' : ''; ?>" 
               required>
        <?php if(!empty($errors['new_username'])): ?>
            <div class="error-message"><?php echo $errors['new_username']; ?></div>
        <?php endif; ?>

        <!-- CURRENT PASSWORD -->
        <label for="old_password">Current Password</label>
        <div class="input-group">
            <input type="password" id="old_password" name="old_password" 
                   class="<?php echo !empty($errors['old_password']) ? 'error-field' : ''; ?>" 
                   required>
            <span class="toggle-password" onclick="toggle('old_password', this)">Show</span>
        </div>
        <?php if(!empty($errors['old_password'])): ?>
            <div class="error-message"><?php echo $errors['old_password']; ?></div>
        <?php endif; ?>

        <!-- NEW PASSWORD -->
        <label for="new_password">New Password</label>
        <div class="input-group">
            <input type="password" id="new_password" name="new_password" 
                   class="<?php echo !empty($errors['new_password']) ? 'error-field' : ''; ?>" 
                   required>
            <span class="toggle-password" onclick="toggle('new_password', this)">Show</span>
        </div>
        <?php if(!empty($errors['new_password'])): ?>
            <div class="error-message"><?php echo $errors['new_password']; ?></div>
        <?php endif; ?>

        <!-- CONFIRM NEW PASSWORD -->
        <label for="confirm_password">Confirm New Password</label>
        <div class="input-group">
            <input type="password" id="confirm_password" name="confirm_password" 
                   class="<?php echo !empty($errors['confirm_password']) ? 'error-field' : ''; ?>" 
                   required>
            <span class="toggle-password" onclick="toggle('confirm_password', this)">Show</span>
        </div>
        <?php if(!empty($errors['confirm_password'])): ?>
            <div class="error-message"><?php echo $errors['confirm_password']; ?></div>
        <?php endif; ?>

        <!-- SUBMIT BUTTON -->
        <button type="submit" name="update_credentials">Update Credentials</button>

    </form>

    <!-- Back Link -->
    <div class="back-link">
        <a href="edit_profile.php">← Back to Profile</a>
    </div>

</div>

<!-- Toggle Password Script -->
<script>
function toggle(id, el){
    const input = document.getElementById(id);
    if(input.type === "password"){
        input.type = "text";
        el.textContent = "Hide";
    } else {
        input.type = "password";
        el.textContent = "Show";
    }
}
</script>

</body>
</html>
