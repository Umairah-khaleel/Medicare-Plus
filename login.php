<?php
// login.php
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

$errorMsg = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

if ($conn) {
    $stmt = $conn->prepare("SELECT user_id, username, password, full_name, role FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Check the array keys first for debugging
            // var_dump($user);

            if (password_verify($password, $user['password'])) {
                // ✅ Correct session assignment
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name']; // Make sure key exists in array
                $_SESSION['role']      = $user['role'];

                // Redirect based on role
                switch ($user['role']) {
                    case 'admin':
                        header("Location: admin_dashboard.php");
                        break;
                    case 'doctor':
                        header("Location: doctor_dashboard.php");
                        break;
                    default:
                        header("Location: patient_dashboard.php");
                        break;
                }
                exit;
            } else {
                $errorMsg = "Invalid password.";
            }
        } else {
            $errorMsg = "User not found.";
        }

        $stmt->close();
        $conn->close();
    } else {
        $errorMsg = "Database connection failed.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Medicare Plus</title>
    <link rel="icon" type="image/x-icon" href="images/icon.png" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Reset & base styles */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Roboto', sans-serif; }
        body {
            height: 100vh;
            background: linear-gradient(90deg, #0077b6, #0096c7);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Card */
        .login-card {
            background: #fff;
            padding: 40px 30px;
            border-radius: 15px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        .login-card h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-weight: 700;
        }

        /* Form */
        form label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: #555;
        }

        form input[type="text"],
        form input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            border: 1px solid #ccc;
            transition: all 0.3s;
        }

        form input:focus {
            border-color: #2575fc;
            outline: none;
        }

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

        form input[type="submit"]:hover {
            background: linear-gradient(90deg, #0096d6, #00b4ff);
        }

        /* Password toggle */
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

        /* Links */
        .links {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            color: #555;
        }

        .links a {
            color: #2575fc;
            text-decoration: none;
            font-weight: 500;
        }

        .links a:hover { text-decoration: underline; }

        /* Error message */
        .message {
            text-align: center;
            margin-bottom: 15px;
            font-weight: 500;
            color: red;
        }

        @media(max-width: 480px) {
            .login-card { padding: 30px 20px; }
        }
    </style>
</head>
<body>

    <div class="login-card">
        <h2>Login</h2>

        <?php if (!empty($errorMsg)) : ?>
            <div class="message"><?php echo $errorMsg; ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="Enter your username" required>

            <label for="password">Password</label>
            <div class="password-toggle">
                <input type="password" name="password" id="password" placeholder="Enter your password" required>
                <span onclick="togglePassword()">Show</span>
            </div>

            <input type="submit" name="login" value="Login">
        </form>

        <div class="links">
            <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
            <p>Back to <a href="index.php">Home</a></p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const span = document.querySelector('.password-toggle span');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                span.textContent = 'Hide';
            } else {
                pwd.type = 'password';
                span.textContent = 'Show';
            }
        }
    </script>

</body>
</html>
