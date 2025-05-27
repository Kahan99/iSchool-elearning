<?php
session_start();
session_destroy();

// Set a success message in session
$_SESSION['logout_message'] = "You have been successfully logged out from admin panel!";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Logout - iSchool</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background: linear-gradient(120deg, #4a90e2, #7b68ee);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logout-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: fadeIn 0.5s ease-out;
        }
        .logout-icon {
            font-size: 4rem;
            color: #4a90e2;
            margin-bottom: 1rem;
            animation: bounce 1s infinite;
        }
        .btn-primary {
            background: linear-gradient(120deg, #4a90e2, #7b68ee);
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .loading-bar {
            width: 100%;
            height: 4px;
            background: #f0f0f0;
            border-radius: 2px;
            margin: 1rem 0;
            overflow: hidden;
        }
        .loading-bar::after {
            content: '';
            display: block;
            width: 40%;
            height: 100%;
            background: linear-gradient(120deg, #4a90e2, #7b68ee);
            animation: loading 2s infinite;
            border-radius: 2px;
        }
        @keyframes loading {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(300%); }
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <i class="fas fa-user-shield logout-icon"></i>
        <h2 class="mb-3">Admin Logout</h2>
        <p class="text-muted mb-4">You have been successfully logged out from the admin panel.</p>
        <div class="loading-bar"></div>
        <p class="text-muted small mb-4">Redirecting to homepage...</p>
        <a href="../index.php" class="btn btn-primary">
            <i class="fas fa-home mr-2"></i>Return to Homepage
        </a>
    </div>

    <script>
        // Redirect after 3 seconds
        setTimeout(function() {
            window.location.href = '../index.php';
        }, 3000);
    </script>
</body>
</html> 