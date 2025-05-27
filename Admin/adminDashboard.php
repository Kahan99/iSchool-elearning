<?php
if(!isset($_SESSION)){ 
  session_start(); 
}
define('TITLE', 'Dashboard');
define('PAGE', 'dashboard');
include('./adminInclude/header.php'); 
include('../dbConnection.php');

 if(isset($_SESSION['is_admin_login'])){
  $adminEmail = $_SESSION['adminLogEmail'];
 } else {
  echo "<script> location.href='../index.php'; </script>";
 }
$sql = "SELECT * FROM course";
$result = $conn->query($sql);
$totalcourse = $result->num_rows;

 $sql = "SELECT * FROM student";
 $result = $conn->query($sql);
 $totalstu = $result->num_rows;

 $sql = "SELECT * FROM courseorder";
 $result = $conn->query($sql);
 $totalsold = $result->num_rows;

 // Count resources
 $sql = "SELECT * FROM resources";
 $result = $conn->query($sql);
 $totalresources = $result->num_rows;
?>
<!-- Admin Top Navbar (for this page only) -->
<div class="container-fluid" style="margin-top:80px;">
  <nav class="navbar navbar-expand-lg" style="background: var(--glass-bg); border-radius: 20px; box-shadow: var(--shadow); border: 1px solid var(--glass-border);">
    <ul class="navbar-nav mx-auto flex-row" style="gap: 1.5rem;">
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'dashboard') {echo 'active';} ?>" href="adminDashboard.php">
          <i class="fas fa-tachometer-alt me-2"></i> Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'courses') {echo 'active';} ?>" href="courses.php">
          <i class="fas fa-book-open me-2"></i> Courses
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'lessons') {echo 'active';} ?>" href="lessons.php">
          <i class="fas fa-chalkboard-teacher me-2"></i> Lessons
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'resources') {echo 'active';} ?>" href="resources.php">
          <i class="fas fa-file-download me-2"></i> Resources
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'students') {echo 'active';} ?>" href="students.php">
          <i class="fas fa-users me-2"></i> Students
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'sellreport') {echo 'active';} ?>" href="sellReport.php">
          <i class="fas fa-file-invoice-dollar me-2"></i> Sell Report
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'paymentstatus') {echo 'active';} ?>" href="adminPaymentStatus.php">
          <i class="fas fa-credit-card me-2"></i> Payment Status
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'feedback') {echo 'active';} ?>" href="feedback.php">
          <i class="fas fa-comment-dots me-2"></i> Feedback
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php if(PAGE == 'changepass') {echo 'active';} ?>" href="adminChangePass.php">
          <i class="fas fa-key me-2"></i> Change Password
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="../logout.php">
          <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
      </li>
    </ul>
  </nav>
</div>
<!-- Main Content -->
<div class="container-fluid py-5" style="min-height:100vh; background: linear-gradient(135deg, #e0e7ff 0%, #f8fafc 100%);">
  <div class="row justify-content-center">
    <div class="col-lg-10">
      <div class="p-4 mb-5" style="background: var(--glass-bg); border-radius: 24px; box-shadow: var(--shadow); backdrop-filter: blur(16px) saturate(180%); border: 1px solid var(--glass-border);">
        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between">
          <div>
            <h1 class="mb-2" style="color: var(--primary-color); font-weight: 800; letter-spacing: 1px; font-size: 2.5rem;">Welcome, Admin!</h1>
            <p class="mb-0" style="color: var(--secondary-color); font-size: 1.2rem;">Here's a quick overview of your platform's performance.</p>
          </div>
          <div class="d-none d-md-block">
            <i class="fas fa-user-shield" style="font-size: 3rem; color: var(--secondary-color);"></i>
          </div>
        </div>
      </div>
      <div class="row g-4 text-center mb-5">
        <div class="col-md-3">
          <div class="card mb-4 p-3 animate-fade-in">
            <div class="card-header bg-transparent border-0 pb-0">
              <i class="fas fa-book-open fa-2x mb-2" style="color: var(--secondary-color);"></i>
              <div style="font-weight:600; color:var(--primary-color);">Courses</div>
            </div>
            <div class="card-body">
              <h2 class="card-title mb-2" style="font-weight:700; color:var(--secondary-color);">
                <?php echo $totalcourse; ?>
              </h2>
              <a class="btn btn-primary" href="courses.php">View</a>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card mb-4 p-3 animate-fade-in">
            <div class="card-header bg-transparent border-0 pb-0">
              <i class="fas fa-users fa-2x mb-2" style="color: var(--secondary-color);"></i>
              <div style="font-weight:600; color:var(--primary-color);">Students</div>
            </div>
            <div class="card-body">
              <h2 class="card-title mb-2" style="font-weight:700; color:var(--secondary-color);">
                <?php echo $totalstu; ?>
              </h2>
              <a class="btn btn-primary" href="students.php">View</a>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card mb-4 p-3 animate-fade-in">
            <div class="card-header bg-transparent border-0 pb-0">
              <i class="fas fa-shopping-cart fa-2x mb-2" style="color: var(--secondary-color);"></i>
              <div style="font-weight:600; color:var(--primary-color);">Sold Courses</div>
            </div>
            <div class="card-body">
              <h2 class="card-title mb-2" style="font-weight:700; color:var(--secondary-color);">
                <?php echo $totalsold; ?>
              </h2>
              <a class="btn btn-primary" href="sellReport.php">View</a>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card mb-4 p-3 animate-fade-in">
            <div class="card-header bg-transparent border-0 pb-0">
              <i class="fas fa-file-download fa-2x mb-2" style="color: var(--secondary-color);"></i>
              <div style="font-weight:600; color:var(--primary-color);">Resources</div>
            </div>
            <div class="card-body">
              <h2 class="card-title mb-2" style="font-weight:700; color:var(--secondary-color);">
                <?php echo $totalresources; ?>
              </h2>
              <a class="btn btn-primary" href="resources.php">View</a>
            </div>
          </div>
        </div>
      </div>
      <hr class="my-5" style="border-top: 2px solid var(--glass-border);">
      <div class="mt-5 p-4" style="background: var(--glass-bg); border-radius: 20px; box-shadow: var(--shadow); border: 1px solid var(--glass-border);">
        <h3 class="mb-4" style="color: var(--primary-color); font-weight: 700;"><i class="fas fa-list-alt me-2"></i>Course Orders</h3>
        <?php
        $sql = "SELECT * FROM courseorder";
        $result = $conn->query($sql);
        if($result->num_rows > 0){
          echo '<div class="table-responsive"><table class="table admin-table">
            <thead>
            <tr>
              <th scope="col">Order ID</th>
              <th scope="col">Course ID</th>
              <th scope="col">Student Email</th>
              <th scope="col">Order Date</th>
              <th scope="col">Amount</th>
              <th scope="col">Action</th>
            </tr>
            </thead>
            <tbody>';
          while($row = $result->fetch_assoc()){
            echo '<tr>';
            echo '<th scope="row">'.$row["order_id"].'</th>';
            echo '<td>'. $row["course_id"].'</td>';
            echo '<td>'.$row["stu_email"].'</td>';
            echo '<td>'.$row["order_date"].'</td>';
            echo '<td>'.$row["amount"].'</td>';
            echo '<td><form action="" method="POST" class="d-inline"><input type="hidden" name="id" value='. $row["co_id"] .'><button type="submit" class="btn btn-danger btn-sm" name="delete" value="Delete"><i class="far fa-trash-alt"></i></button></form></td>';
            echo '</tr>';
          }
          echo '</tbody></table></div>';
        } else {
          echo "<div class='alert alert-info text-center'>No course orders found.</div>";
        }
        if(isset($_REQUEST['delete'])){
          $sql = "DELETE FROM courseorder WHERE co_id = {$_REQUEST['id']}";
          if($conn->query($sql) === TRUE){
            echo '<meta http-equiv="refresh" content= "0;URL=?deleted" />';
          } else {
            echo "<div class='alert alert-danger'>Unable to Delete Data</div>";
          }
        }
        ?>
      </div>
    </div>
  </div>
</div>
<?php
include('./adminInclude/footer.php'); 
?>