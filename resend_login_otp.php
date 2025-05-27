<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['temp_login'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_SESSION['temp_login']['email'];
    
    require_once 'otp_handler.php';
    $otpHandler = new OTPHandler($conn);
    $otp = $otpHandler->generateOTP();
    
    if ($otpHandler->storeOTP($email, $otp)) {
        if ($otpHandler->sendOTPEmail($email, $otp)) {
            $success = 'New OTP has been sent to your email.';
        } else {
            $error = 'Failed to send OTP email. Please try again.';
        }
    } else {
        $error = 'Failed to generate new OTP. Please try again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Login OTP - Your Learning Platform</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container">
        <form action="" method="post" class="glass-form">
            <h3>Resend Login OTP</h3>
            <?php if($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>
            <p class="info-text">Click the button below to resend the OTP to your email.</p>
            <input type="submit" name="submit" value="Resend OTP" class="btn">
            <p><a href="verify_login_otp.php">Back to OTP Verification</a></p>
        </form>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html> 