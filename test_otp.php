<?php
require_once 'config.php';
require_once 'otp_handler.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing OTP System</h2>";

// Test database connection
echo "<h3>Testing Database Connection</h3>";
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Database connection successful<br>";

// Test OTP table
echo "<h3>Testing OTP Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'otp_verification'");
if ($result->num_rows > 0) {
    echo "OTP table exists<br>";
    
    // Show table structure
    $result = $conn->query("DESCRIBE otp_verification");
    echo "<pre>Table Structure:\n";
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
    echo "</pre>";
} else {
    echo "OTP table does not exist!<br>";
}

// Test OTP generation and storage
echo "<h3>Testing OTP Generation and Storage</h3>";
$otpHandler = new OTPHandler($conn);
$testEmail = "test@example.com";
$otp = $otpHandler->generateOTP();

echo "Generated OTP: " . $otp . "<br>";
if ($otpHandler->storeOTP($testEmail, $otp)) {
    echo "OTP stored successfully<br>";
    
    // Verify stored OTP
    if ($otpHandler->verifyOTP($testEmail, $otp)) {
        echo "OTP verification successful<br>";
    } else {
        echo "OTP verification failed<br>";
    }
} else {
    echo "Failed to store OTP<br>";
}

// Test email sending
echo "<h3>Testing Email Sending</h3>";
if ($otpHandler->sendOTPEmail($testEmail, $otp)) {
    echo "Test email sent successfully<br>";
} else {
    echo "Failed to send test email<br>";
}

// Show recent OTP records
echo "<h3>Recent OTP Records</h3>";
$result = $conn->query("SELECT * FROM otp_verification ORDER BY created_at DESC LIMIT 5");
if ($result->num_rows > 0) {
    echo "<pre>";
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
    echo "</pre>";
} else {
    echo "No OTP records found<br>";
}
?> 