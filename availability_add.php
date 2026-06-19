<?php
// ================================
// START SESSION & DATABASE CONNECTION
// ================================
session_start();
include('includes/dbconnect.php');
error_reporting(E_ALL);

// ================================
// RESTRICT ACCESS TO ADMINS ONLY
// ================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo '<script>
        alert("Access denied. Admins only.");
        window.location.href = "login.php";
    </script>';
    exit;
}

// ================================
// INITIALIZE STATUS VARIABLES
// ================================
$success = false;
$error = false;
$message = "";

// ================================
// HANDLE FORM SUBMISSION
// ================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve and sanitize form inputs
    $doctor_id = trim($_POST['doctor_id']);
    $day       = trim($_POST['day']);
    $start     = trim($_POST['start_time']);
    $end       = trim($_POST['end_time']);

    // ================================
    // VALIDATE FORM DATA
    // ================================
    if (empty($doctor_id) || empty($day) || empty($start) || empty($end)) {
        $error = true;
        $message = "All fields are required to add availability.";
    } elseif ($end <= $start) {
        $error = true;
        $message = "End time must be later than start time.";
    } else {
        // ================================
        // INSERT NEW AVAILABILITY INTO DATABASE
        // ================================
        $sql = "INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time)
                VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("isss", $doctor_id, $day, $start, $end);

            if ($stmt->execute()) {
                $success = true;
                $message = "Availability added successfully!";
            } else {
                $error = true;
                $message = "Database error: " . $stmt->error;
            }

            $stmt->close();
        } else {
            $error = true;
            $message = "Database prepare failed: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Availability | MediCare Plus</title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="images/icon.png" />

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- ================================
         STYLES
         ================================ -->
    <style>
        /* Body & Container */
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(90deg, #0077b6, #0096c7);
            padding: 40px 20px;
        }
        .container {
            max-width: 650px;
            margin: auto;
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
            animation: fadeIn 0.8s ease;
        }

        /* Fade-in animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Headings */
        h1 {
            text-align: center;
            color: #023e8a;
            margin-bottom: 25px;
        }

        /* Form elements */
        form label {
            display: block;
            margin: 10px 0 5px;
            font-weight: 500;
            color: #333;
        }
        form select, form input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 16px;
            margin-bottom: 15px;
            transition: 0.3s;
        }
        form select:focus, form input:focus {
            border-color: #0096c7;
            outline: none;
        }

        /* Submit Button */
        button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(90deg, #0077b6, #0096c7);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background: linear-gradient(90deg, #0096c7, #00b4d8);
        }

        /* Success & Error Messages */
        .message {
            text-align: center;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 15px;
            font-size: 16px;
        }
        .success { background: linear-gradient(90deg, #0077b6, #0096c7); color: #fff; }
        .error   { background: linear-gradient(90deg, #e63946, #f06543); color: #fff; }

        /* Back Link */
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #0077b6;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Add Doctor Availability</h1>

    <!-- ================================
         Display Success or Error Messages
         ================================ -->
    <?php if ($success || $error): ?>
        <div class="message <?php echo $success ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- ================================
         Availability Form
         ================================ -->
    <form method="POST">

        <!-- Doctor Selection -->
        <label for="doctor_id">Select Doctor:</label>
        <select name="doctor_id" id="doctor_id" required>
            <option value="">-- Select Doctor --</option>
            <?php
            // Fetch all doctors from database
            $res = mysqli_query($conn, "SELECT doctor_id, name, speciality FROM doctors ORDER BY name ASC");
            while ($row = mysqli_fetch_assoc($res)) {
                echo "<option value='{$row['doctor_id']}'>
                        {$row['name']} — {$row['speciality']}
                      </option>";
            }
            ?>
        </select>

        <!-- Day Selection -->
        <label for="day">Day:</label>
        <select name="day" id="day" required>
            <option value="">-- Select Day --</option>
            <option>Monday</option>
            <option>Tuesday</option>
            <option>Wednesday</option>
            <option>Thursday</option>
            <option>Friday</option>
            <option>Saturday</option>
            <option>Sunday</option>
        </select>

        <!-- Start Time Input -->
        <label for="start_time">Start Time:</label>
        <input type="time" name="start_time" id="start_time" required>

        <!-- End Time Input -->
        <label for="end_time">End Time:</label>
        <input type="time" name="end_time" id="end_time" required>

        <!-- Submit Button -->
        <button type="submit">Add Availability</button>
    </form>

    <!-- ================================
         Navigation Links
         ================================ -->
    <div class="back-link">
        <a href="admin_dashboard.php">⬅️ Go Back to Dashboard</a><br>
        <a href="doctor_availability.php">⬅️ Back to Doctor Availability</a>
    </div>
</div>

</body>
</html>

<?php
// Close database connection
$conn->close();
?>

