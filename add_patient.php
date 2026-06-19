<?php
// =========================
// Start session and include database connection
// =========================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// =========================
// SESSION CHECK: Only allow admin users
// =========================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>alert("Access denied. Admins only."); window.location.href="login.php";</script>';
    exit;
}

// Initialize message variable for feedback
$message = "";

// =========================
// HANDLE FORM SUBMISSION
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Trim and assign POST data safely
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    // =========================
    // VALIDATION
    // =========================

    // 1. Check all required fields
    if (empty($full_name) || empty($email) || empty($phone) || empty($dob) || empty($address)) {
        $message = "<div class='message error'>Please fill in all fields.</div>";

    // 2. Validate email format and ensure Gmail address
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[\w.+-]+@gmail\.com$/i', $email)) {
        $message = "<div class='message error'>Invalid Gmail address. Must be in the format example@gmail.com</div>";

    } else {

        // =========================
        // PREPARE DATA FOR INSERT
        // =========================

        // Generate username from full name
        $username = strtolower(str_replace(' ', '_', $full_name));

        // Default password hashed
        $password = password_hash('patient123', PASSWORD_DEFAULT);

        // Default role and status
        $role   = 'patient';
        $status = 'active';

        // =========================
        // CHECK IF USERNAME EXISTS
        // =========================
        $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            // Add random number if username already exists
            $username .= rand(10, 99);
        }
        $stmt_check->close();

        // =========================
        // CHECK IF EMAIL ALREADY EXISTS
        // =========================
        $stmt_email = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt_email->bind_param("s", $email);
        $stmt_email->execute();
        $stmt_email->store_result();

        if ($stmt_email->num_rows > 0) {
            $message = "<div class='message error'>Email already exists. Please use a different email.</div>";
            $stmt_email->close();

        } else {
            $stmt_email->close();

            // =========================
            // INSERT NEW PATIENT INTO DATABASE
            // =========================
            $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, dob, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssss", $username, $password, $full_name, $email, $phone, $dob, $address, $role, $status);

            if ($stmt->execute()) {
                $message = "<div class='message success'>
                                Patient added successfully!<br>
                                Username: <b>$username</b><br>
                                Default Password: <b>patient123</b>
                            </div>";
            } else {
                $message = "<div class='message error'>Error adding patient. Please try again.</div>";
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Patient | Medicare Plus</title>
    <link rel="icon" type="image/x-icon" href="images/icon.png" />
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- =========================
         STYLES
    ========================= -->
    <style>
        /* BODY STYLES */
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #0077b6, #00b4d8);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 40px 20px;
            min-height: 100vh;
        }

        /* CONTAINER */
        .container {
            background: #fff;
            padding: 30px 25px;
            border-radius: 15px;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
            animation: slideIn 0.8s ease;
        }

        @keyframes slideIn {
            from {opacity:0; transform: translateY(-20px);}
            to {opacity:1; transform: translateY(0);}
        }

        /* HEADINGS */
        h1 {
            text-align:center;
            margin-bottom:20px;
            color:#333;
        }

        /* FORM */
        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin:10px 0 5px;
            font-weight: 500;
            color:#555;
        }

        input {
            padding:10px;
            border-radius:6px;
            border:1px solid #ccc;
            font-size:16px;
            margin-bottom: 15px;
        }

        /* BUTTON */
        button {
            margin-top:20px;
            padding:12px;
            border:none;
            border-radius:8px;
            background:#0077b6;
            color:#fff;
            font-size:16px;
            cursor:pointer;
            transition:0.3s;
        }

        button:hover {
            background:#0096c7;
        }

        /* MESSAGES */
        .message {
            text-align: center;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 18px;
        }

        .success {
            background: linear-gradient(90deg, #0077b6, #0096c7);
            color: #fff;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .error {
            background: linear-gradient(90deg, #e63946, #f06543);
            color: #fff;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        /* LINKS */
        .links a {
            display:block;
            margin-top:10px;
            text-align:center;
            text-decoration:none;
            color:#0077b6;
            font-weight:500;
        }

        .links a:hover {
            text-decoration:underline;
        }
    </style>
</head>
<body>

    <!-- =========================
         MAIN CONTAINER
    ========================= -->
    <div class="container">
        <h1>Add New Patient</h1>

        <!-- DISPLAY FEEDBACK MESSAGE -->
        <?php echo $message; ?>

        <!-- =========================
             PATIENT FORM
        ========================= -->
        <form method="POST" action="">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="example@gmail.com" required>

            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" required>

            <label for="dob">Date of Birth</label>
            <input type="date" id="dob" name="dob" required>

            <label for="address">Address</label>
            <input type="text" id="address" name="address" required>

            <button type="submit">Add Patient</button>
        </form>

        <!-- NAVIGATION LINKS -->
        <div class="links">
            <a href="manage_users.php">Back to Manage Users</a>
            <a href="admin_dashboard.php">Go to Dashboard</a>
        </div>
    </div>

    <!-- CLOSE DATABASE CONNECTION -->
    <?php $conn->close(); ?>

</body>
</html>
