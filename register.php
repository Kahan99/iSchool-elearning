<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $pass = $_POST['pass'];
    $cpass = $_POST['cpass'];
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = 'Email already exists!';
    } else {
        if ($pass != $cpass) {
            $error = 'Passwords do not match!';
        } else {
            // Generate and send OTP
            require_once 'otp_handler.php';
            $otpHandler = new OTPHandler($conn);
            $otp = $otpHandler->generateOTP();
            
            if ($otpHandler->storeOTP($email, $otp)) {
                if ($otpHandler->sendOTPEmail($email, $otp)) {
                    $_SESSION['temp_user'] = [
                        'name' => $name,
                        'email' => $email,
                        'pass' => password_hash($pass, PASSWORD_DEFAULT)
                    ];
                    header("Location: verify_otp.php");
                    exit();
                } else {
                    $error = 'Failed to send OTP email. Please try again.';
                }
            } else {
                $error = 'Failed to generate OTP. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Your Learning Platform</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container">
        <form action="" method="post" class="glass-form">
            <h3>Register Now</h3>
            <?php if($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>
            <input type="text" name="name" required placeholder="Enter your name" class="box">
            <input type="email" name="email" required placeholder="Enter your email" class="box">
            <input type="password" name="pass" required placeholder="Enter your password" class="box">
            <input type="password" name="cpass" required placeholder="Confirm your password" class="box">
            <input type="submit" name="submit" value="Register Now" class="btn">
            <p>Already have an account? <a href="login.php">Login Now</a></p>
        </form>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html> 