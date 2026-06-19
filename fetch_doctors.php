<?php
// Include database connection
include('includes/dbconnect.php');

// Check if a department was sent via POST
if (isset($_POST['department'])) {
    // Get the department name from the POST request
    $department = $_POST['department'];

    // Prepare SQL query to fetch doctors in the given department
    $stmt = $conn->prepare("SELECT doctor_id, name, speciality FROM doctors WHERE department_name = ?");
    $stmt->bind_param("s", $department); // Bind the department parameter
    $stmt->execute(); // Execute the query
    $result = $stmt->get_result(); // Get the result set

    // Initialize an array to store doctors
    $doctors = [];

    // Fetch each row and add it to the doctors array
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }

    // Return the doctors array as JSON
    echo json_encode($doctors);
}
?>
