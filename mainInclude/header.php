<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" type="text/css" href="css/bootstrap.min.css">

    <!-- Font Awesome CSS -->
    <link rel="stylesheet" type="text/css" href="css/all.min.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css?family=Ubuntu" rel="stylesheet">

    <!-- Student Testimonial Owl Slider CSS -->
    <link rel="stylesheet" type="text/css" href="css/owl.min.css">
    <link rel="stylesheet" type="text/css" href="css/owl.theme.min.css">
    <link rel="stylesheet" type="text/css" href="css/testyslider.css">

    <!-- Custom Style CSS -->
    <link rel="stylesheet" type="text/css" href="./css/style.css" />
    <title>iSchool</title>
  </head>
  <body>
    <!-- Start Navigation -->
    <nav class="navbar navbar-expand-sm navbar-dark pl-5 fixed-top">
      <a href="index.php" class="navbar-brand">iSchool</a>
      <span class="navbar-text">Learn and Implement</span>
      <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#myMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="myMenu">
        <ul class="navbar-nav pl-5 custom-nav">
          <li class="nav-item custom-nav-item"><a href="index.php" class="nav-link">Home</a></li>
          <li class="nav-item custom-nav-item"><a href="courses.php" class="nav-link">Courses</a></li>
          <li class="nav-item dropdown custom-nav-item">
            <a class="nav-link dropdown-toggle" href="#" id="quizDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              Quiz
            </a>
            <div class="dropdown-menu" aria-labelledby="quizDropdown">
              <a class="dropdown-item" href="simple_quiz.php">AI Quiz Generator</a>
            </div>
          </li>
         
          <?php 
              // Start session only if not already active
              if (session_status() === PHP_SESSION_NONE) {
                  session_start();
              }
                
              if (isset($_SESSION['is_admin_login'])) { // Admin login
                echo '
                <li class="nav-item custom-nav-item"><a href="admin/adminDashboard.php" class="nav-link">Dashboard</a></li>
               
                <li class="nav-item custom-nav-item"><a href="admin/adminLogout.php" class="nav-link">Logout</a></li>';
              } elseif (isset($_SESSION['is_login'])) { // Student login
                echo '
                <li class="nav-item custom-nav-item"><a href="student/studentProfile.php" class="nav-link">My Profile</a></li>
                <li class="nav-item custom-nav-item"><a href="download.php" class="nav-link">Download</a></li>
                <li class="nav-item custom-nav-item"><a href="logout.php" class="nav-link">Logout</a></li>';
              } else { // Not logged in
                echo '
                <li class="nav-item custom-nav-item"><a href="#login" class="nav-link" data-toggle="modal" data-target="#stuLoginModalCenter">Login</a></li>
                <li class="nav-item custom-nav-item"><a href="#signup" class="nav-link" data-toggle="modal" data-target="#stuRegModalCenter">Signup</a></li>';
              }
          ?> 
          <li class="nav-item custom-nav-item"><a href="#Feedback" class="nav-link">Feedback</a></li>
          <li class="nav-item custom-nav-item"><a href="#Contact" class="nav-link">Contact</a></li>
          <?php if (!isset($_SESSION['is_admin_login'])) {
            echo '<li class="nav-item custom-nav-item"><a href="#adminlogin" class="nav-link" data-toggle="modal" data-target="#adminLoginModalCenter">Admin Login</a></li>';
          } ?>
        </ul>
      </div>
    </nav> <!-- End Navigation -->