<?php
session_start();
require_once 'config.php';

class OTPHandler {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // Generate a 6-digit OTP
    public function generateOTP() {
        return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }
    
    // Store OTP in database
    public function storeOTP($email, $otp) {
        $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        $stmt = $this->conn->prepare("INSERT INTO otp_verification (email, otp, expiry) VALUES (?, ?, ?)");
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }
        $stmt->bind_param("sss", $email, $otp, $expiry);
        $result = $stmt->execute();
        if (!$result) {
            error_log("Execute failed: " . $stmt->error);
        }
        return $result;
    }
    
    // Verify OTP
    public function verifyOTP($email, $otp) {
        error_log("Verifying OTP for email: " . $email . ", OTP: " . $otp);
        
        $stmt = $this->conn->prepare("SELECT * FROM otp_verification WHERE email = ? AND otp = ? AND expiry > NOW() AND used = 0 ORDER BY created_at DESC LIMIT 1");
        if (!$stmt) {
            error_log("Prepare failed: " . $this->conn->error);
            return false;
        }
        
        $stmt->bind_param("ss", $email, $otp);
        if (!$stmt->execute()) {
            error_log("Execute failed: " . $stmt->error);
            return false;
        }
        
        $result = $stmt->get_result();
        error_log("Found " . $result->num_rows . " matching OTP records");
        
        if ($result->num_rows > 0) {
            // Mark OTP as used
            $updateStmt = $this->conn->prepare("UPDATE otp_verification SET used = 1 WHERE email = ? AND otp = ?");
            if (!$updateStmt) {
                error_log("Prepare update failed: " . $this->conn->error);
                return false;
            }
            
            $updateStmt->bind_param("ss", $email, $otp);
            if (!$updateStmt->execute()) {
                error_log("Execute update failed: " . $updateStmt->error);
                return false;
            }
            
            return true;
        }
        return false;
    }
    
    // Send OTP email
    public function sendOTPEmail($email, $otp) {
        error_log("Sending OTP email to: " . $email);
        
        $to = $email;
        $subject = "Your OTP for Verification";
        $message = "
        <html>
        <head>
            <title>OTP Verification</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
            <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>
                <h2 style='color: #2c3e50;'>OTP Verification</h2>
                <p>Your OTP for verification is:</p>
                <h1 style='color: #3498db; font-size: 32px; letter-spacing: 5px;'>{$otp}</h1>
                <p>This OTP will expire in 15 minutes.</p>
                <p>If you didn't request this OTP, please ignore this email.</p>
                <hr style='border: 1px solid #eee; margin: 20px 0;'>
                <p style='color: #666; font-size: 12px;'>This is an automated message, please do not reply.</p>
            </div>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= 'From: Your Learning Platform <noreply@yourdomain.com>' . "\r\n";
        
        $result = mail($to, $subject, $message, $headers);
        error_log("Email send result: " . ($result ? "Success" : "Failed"));
        return $result;
    }
}

// Create OTP table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS otp_verification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    otp VARCHAR(6) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expiry TIMESTAMP NOT NULL,
    used TINYINT(1) DEFAULT 0
)";

if ($conn->query($sql) === FALSE) {
    die("Error creating table: " . $conn->error);
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otpHandler = new OTPHandler($conn);
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'generate':
                if (isset($_POST['email'])) {
                    $email = $_POST['email'];
                    $otp = $otpHandler->generateOTP();
                    error_log("Generated OTP for {$email}: {$otp}");
                    
                    if ($otpHandler->storeOTP($email, $otp)) {
                        if ($otpHandler->sendOTPEmail($email, $otp)) {
                            echo json_encode(['success' => true, 'message' => 'OTP sent successfully']);
                        } else {
                            echo json_encode(['success' => false, 'message' => 'Failed to send OTP email']);
                        }
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to store OTP']);
                    }
                }
                break;
                
            case 'verify':
                if (isset($_POST['email']) && isset($_POST['otp'])) {
                    $email = $_POST['email'];
                    $otp = $_POST['otp'];
                    
                    if ($otpHandler->verifyOTP($email, $otp)) {
                        echo json_encode(['success' => true, 'message' => 'OTP verified successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Invalid or expired OTP']);
                    }
                }
                break;
        }
    }
}
?> 