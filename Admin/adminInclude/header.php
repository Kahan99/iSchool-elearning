<!DOCTYPE html>
<html lang="en">

<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <meta http-equiv="X-UA-Compatible" content="ie=edge">
 <title>
  <?php echo TITLE ?>
 </title>
 <!-- Bootstrap CSS -->
 <link rel="stylesheet" href="../css/bootstrap.min.css">

 <!-- Font Awesome CSS -->
 <link rel="stylesheet" href="../css/all.min.css">

  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css?family=Ubuntu" rel="stylesheet">

 <!-- Custom CSS -->
 <link rel="stylesheet" href="../css/adminstyle.css">

</head>

<body>
 <!-- Main Navbar (reuse from main site, adjust paths) -->
 <nav class="navbar navbar-expand-sm navbar-dark pl-5 fixed-top" style="z-index:1050;">
  <a href="../index.php" class="navbar-brand">iSchool</a>
  <span class="navbar-text">Learn and Implement</span>
  <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#myMenu">
    <span class="navbar-toggler-icon"></span>
  </button>
  <div class="collapse navbar-collapse" id="myMenu">
    <ul class="navbar-nav pl-5 custom-nav">
      <li class="nav-item custom-nav-item"><a href="../index.php" class="nav-link">Home</a></li>
      <li class="nav-item custom-nav-item"><a href="../courses.php" class="nav-link">Courses</a></li>
      <li class="nav-item custom-nav-item"><a href="adminDashboard.php" class="nav-link">Admin Dashboard</a></li>
      <li class="nav-item custom-nav-item"><a href="../logout.php" class="nav-link">Logout</a></li>
    </ul>
  </div>
</nav>

<!-- Side Bar -->
<?php if (!(defined('PAGE') && PAGE === 'dashboard')): ?>
<div class="container-fluid" style="margin-top:80px;">
  <div class="row">
    <nav class="col-sm-3 col-md-2 sidebar d-print-none" style="min-height:90vh; background: var(--glass-bg); border-radius: 20px; box-shadow: var(--shadow); border: 1px solid var(--glass-border); margin-top: 20px; margin-left: 10px;">
      <div class="sidebar-sticky pt-4">
        <ul class="nav flex-column" style="gap: 0.5rem;">
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'dashboard') {echo 'active';} ?>" href="adminDashboard.php">
              <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'courses') {echo 'active';} ?>" href="courses.php">
              <i class="fas fa-book-open me-2"></i> Courses
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'lessons') {echo 'active';} ?>" href="lessons.php">
              <i class="fas fa-chalkboard-teacher me-2"></i> Lessons
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'resources') {echo 'active';} ?>" href="resources.php">
              <i class="fas fa-file-download me-2"></i> Resources
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'students') {echo 'active';} ?>" href="students.php">
              <i class="fas fa-users me-2"></i> Students
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'sellreport') {echo 'active';} ?>" href="sellReport.php">
              <i class="fas fa-file-invoice-dollar me-2"></i> Sell Report
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'paymentstatus') {echo 'active';} ?>" href="adminPaymentStatus.php">
              <i class="fas fa-credit-card me-2"></i> Payment Status
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'feedback') {echo 'active';} ?>" href="feedback.php">
              <i class="fas fa-comment-dots me-2"></i> Feedback
            </a>
          </li>
          <li class="nav-item mb-2">
            <a class="nav-link <?php if(PAGE == 'changepass') {echo 'active';} ?>" href="adminChangePass.php">
              <i class="fas fa-key me-2"></i> Change Password
            </a>
          </li>
          <li class="nav-item mt-4">
            <a class="nav-link" href="../logout.php">
              <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
          </li>
        </ul>
      </div>
    </nav>
<?php endif; ?>