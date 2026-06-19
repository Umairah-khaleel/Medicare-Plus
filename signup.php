<?php
session_start();
session_regenerate_id(true);
include('includes/dbconnect.php');
error_reporting(E_ALL);

$email_err = $phone_err = $password_err = $general_err = "";
$prefill = [
    'username' => '',
    'full_name' => '',
    'phone' => '',
    'dob' => '',
    'address' => '',
    'email' => '',
    'password' => ''
];

if(isset($_POST['signup'])){
    $username   = trim($_POST['username']);
    $full_name  = trim($_POST['full_name']);
    $phone      = trim($_POST['phone']);
    $dob        = trim($_POST['dob']);
    $address    = trim($_POST['address']);
    $email      = trim($_POST['email']);
    $password   = trim($_POST['password']);
    $role       = 'patient';

    // Prefill fields
    $prefill = [
        'username' => htmlspecialchars($username),
        'full_name' => htmlspecialchars($full_name),
        'phone' => htmlspecialchars($phone),
        'dob' => $dob,
        'address' => htmlspecialchars($address),
        'email' => htmlspecialchars($email),
        'password' => htmlspecialchars($password)
    ];

    $hasError = false;

    // =========================
    // EMAIL VALIDATION
    // =========================
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
        $hasError = true;
    }

    // =========================
    // PHONE VALIDATION
    // Only digits, 7–15 length
    // =========================
    $phone = preg_replace('/\D/', '', $_POST['phone']); // Remove non-digits
if (!preg_match("/^[0-9]{7,15}$/", $phone)) {
    $phone_err = "Phone number must be 7-15 digits only.";
    $hasError = true;
}

    // =========================
    // PASSWORD VALIDATION
    // At least 6 chars
    // Must include uppercase, lowercase, number
    // =========================
    if (!preg_match("/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).{6,}$/", $password)) {
        $password_err = "Password must be 6+ characters and include upper-case letters, lower-case letters, and a number.";
        $hasError = true;
    }

    // =========================
    // CHECK EMAIL UNIQUE
    // =========================
    if (!$hasError) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if($stmt->num_rows > 0){
            $email_err = "Email already registered.";
            $hasError = true;
        }
        $stmt->close();
    }

    // =========================
    // INSERT USER IF NO ERRORS
    // =========================
    if(!$hasError){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, full_name, phone, dob, address, email, password, role) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssss", $username, $full_name, $phone, $dob, $address, $email, $hashed_password, $role);

        if($stmt->execute()){
            echo '<script>alert("Registration successful! You can now login."); window.location="login.php";</script>';
            exit();
        } else {
            $general_err = "Error: ".$stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up | Medicare Plus</title>
<link rel="icon" type="image/x-icon" href="images/icon.png" />
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family:'Roboto',sans-serif; }
body {
    min-height: 100vh;
    background: linear-gradient(90deg, #0077b6, #0096c7);
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    overflow-y: auto;
}
.signup-card {
    background: #fff;
    padding: 40px 30px;
    border-radius: 15px;
    width: 100%;
    max-width: 700px;
    max-height: 95vh;
    overflow-y: auto;
    box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    animation: slideIn 0.8s ease;
}
@keyframes slideIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
}
.signup-card h2 { text-align: center; color: #333; margin-bottom: 30px; font-weight: 700; }

form label { display:block; margin-bottom:6px; font-weight:500; color:#555; }
form input[type="text"], 
form input[type="email"], 
form input[type="password"], 
form input[type="tel"], 
form input[type="date"] {
    width: 100%;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 8px;
    border: 1px solid #ccc;
    transition: all 0.3s;
}
input.error-field { border-color: #e63946; background: #ffe6e6; }
form input:focus { border-color: #2575fc; outline: none; }
form input[type="submit"] {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 8px;
    background: linear-gradient(90deg, #0077b6, #0096c7); 
    color: #fff;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
}
form input[type="submit"]:hover { background: linear-gradient(90deg, #0096d6, #00b4ff); }
.password-toggle { position: relative; }
.password-toggle span {
    position: absolute;
    right: 10px;
    top: 12px;
    cursor: pointer;
    color: #2575fc;
    font-size: 14px;
    user-select: none;
}
.error-message { color:#e63946; font-size: 14px; margin-top:-15px; margin-bottom:10px; }
.links { text-align: center; margin-top: 15px; font-size: 14px; color: #555; }
.links a { color:#2575fc; text-decoration:none; font-weight:500; }
.links a:hover { text-decoration:underline; }

@media(max-width:600px){ .signup-card{ padding: 30px 20px; width: 100%; } }
</style>
</head>
<body>

<div class="signup-card">
    <h2>Create Account</h2>
    <?php if($general_err): ?>
        <p class="error-message"><?php echo $general_err; ?></p>
    <?php endif; ?>
    <form method="post">

    <!-- FULL NAME -->
    <label for="full_name">Full Name</label>
    <input type="text" name="full_name" id="full_name" 
           placeholder="Enter your full name" required
           value="<?php echo $prefill['full_name']; ?>">

    <!-- PHONE -->
    <label for="phone">Phone</label>
    <input type="tel" name="phone" id="phone"
           placeholder="Enter your phone number" required
           value="<?php echo $prefill['phone']; ?>"
           class="<?php echo $phone_err ? 'error-field' : ''; ?>">
    <?php if($phone_err): ?>
        <p class="error-message"><?php echo $phone_err; ?></p>
    <?php endif; ?>

    <!-- DOB -->
    <label for="dob">Date of Birth</label>
    <input type="date" name="dob" id="dob" required
           value="<?php echo $prefill['dob']; ?>">

    <!-- ADDRESS -->
    <label for="address">Address</label>
    <input type="text" name="address" id="address"
           placeholder="Enter your address" required
           value="<?php echo $prefill['address']; ?>">

    <!-- USERNAME -->
    <label for="username">Username</label>
    <input type="text" name="username" id="username"
           placeholder="Enter your username" required
           value="<?php echo $prefill['username']; ?>">
    <!-- No username validation (as you requested) -->

    <!-- EMAIL -->
    <label for="email">Email</label>
    <input type="email" name="email" id="email" 
           placeholder="Enter your email" required
           value="<?php echo $prefill['email']; ?>"
           class="<?php echo $email_err ? 'error-field' : ''; ?>">
    <?php if($email_err): ?>
        <p class="error-message"><?php echo $email_err; ?></p>
    <?php endif; ?>

    <!-- PASSWORD -->
    <label for="password">Password</label>
    <div class="password-toggle">
        <input type="password" name="password" id="password"
               placeholder="Enter your password" required
               value="<?php echo $prefill['password']; ?>"
               class="<?php echo $password_err ? 'error-field' : ''; ?>">
        <span onclick="togglePassword()">Show</span>
    </div>
    <?php if($password_err): ?>
        <p class="error-message"><?php echo $password_err; ?></p>
    <?php endif; ?>

    <!-- SUBMIT -->
    <input type="submit" value="Sign Up" name="signup">

</form>

<div class="links">
    <p>Already have an account? <a href="login.php">Login</a></p>
    <p>Back to <a href="index.php">Home</a></p>
</div>

</div>

<script>
function togglePassword(){
    const pwd = document.getElementById('password');
    const span = document.querySelector('.password-toggle span');
    if(pwd.type === 'password'){ pwd.type='text'; span.textContent='Hide'; }
    else { pwd.type='password'; span.textContent='Show'; }
}
</script>
</body>
</html>
