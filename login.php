<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass = $_POST['pass'];
    
    $stmt = $conn->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($pass, $row['password'])) {
            // Generate and send OTP for login verification
            require_once 'otp_handler.php';
            $otpHandler = new OTPHandler($conn);
            $otp = $otpHandler->generateOTP();
            
            if ($otpHandler->storeOTP($email, $otp)) {
                if ($otpHandler->sendOTPEmail($email, $otp)) {
                    $_SESSION['temp_login'] = [
                        'user_id' => $row['id'],
                        'name' => $row['name'],
                        'email' => $row['email']
                    ];
                    header("Location: verify_login_otp.php");
                    exit();
                } else {
                    $error = 'Failed to send OTP email. Please try again.';
                }
            } else {
                $error = 'Failed to generate OTP. Please try again.';
            }
        } else {
            $error = 'Incorrect password!';
        }
    } else {
        $error = 'User not found!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Your Learning Platform</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container">
        <form action="" method="post" class="glass-form">
            <h3>Login Now</h3>
            <?php if($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>
            <input type="email" name="email" required placeholder="Enter your email" class="box">
            <input type="password" name="pass" required placeholder="Enter your password" class="box">
            <input type="submit" name="submit" value="Login Now" class="btn">
            <p>Don't have an account? <a href="register.php">Register Now</a></p>
        </form>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html> 