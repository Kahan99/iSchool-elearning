<?php 
include('../dbConnection.php');
if (!isset($_SESSION)) { 
    session_start(); 
}
// Setting header type to JSON, we'll be outputting JSON data
header('Content-type: application/json');

// Admin Login Verification
if (!isset($_SESSION['is_admin_login'])) {
    if (isset($_POST['checkLogemail']) && isset($_POST['adminLogEmail']) && isset($_POST['adminLogPass'])) {
        $adminLogEmail = $_POST['adminLogEmail'];
        $adminLogPass = $_POST['adminLogPass'];

        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT admin_id, admin_email, admin_pass FROM admin WHERE admin_email = ? AND admin_pass = ?");
        $stmt->bind_param("ss", $adminLogEmail, $adminLogPass);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->num_rows;

        if ($row === 1) {
            $data = $result->fetch_assoc();
            $_SESSION['is_admin_login'] = true;
            $_SESSION['adminLogEmail'] = $adminLogEmail;
            $_SESSION['admin_id'] = $data['admin_id']; // Set admin_id in session
            echo json_encode($row); // Return 1 for success
        } else if ($row === 0) {
            echo json_encode($row); // Return 0 for failure
        }

        $stmt->close();
    }
}
?>