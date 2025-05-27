<?php
if(!isset($_SESSION)){ 
  session_start(); 
}
define('TITLE', 'Student Profile');
define('PAGE', 'profile');
include('./stuInclude/header.php'); 
include_once('../dbConnection.php');

 if(isset($_SESSION['is_login'])){
  $stuEmail = $_SESSION['stuLogEmail'];
 } else {
  echo "<script> location.href='../index.php'; </script>";
 }

 $sql = "SELECT * FROM student WHERE stu_email='$stuEmail'";
 $result = $conn->query($sql);
 if($result->num_rows == 1){
 $row = $result->fetch_assoc();
 $stuId = $row["stu_id"];
 $stuName = $row["stu_name"]; 
 $stuOcc = $row["stu_occ"];
 $stuImg = $row["stu_img"];

}

 if(isset($_REQUEST['updateStuNameBtn'])){
  if(($_REQUEST['stuName'] == "")){
   // msg displayed if required field missing
   $passmsg = '<div class="alert alert-warning" role="alert"> Fill All Fields </div>';
  } else {
   $stuName = $_REQUEST["stuName"];
   $stuOcc = $_REQUEST["stuOcc"];
   $stu_image = $_FILES['stuImg']['name']; 
   $stu_image_temp = $_FILES['stuImg']['tmp_name'];
   if($stu_image) {
     $img_folder = '../image/stu/'. $stu_image; 
     move_uploaded_file($stu_image_temp, $img_folder);
   } else {
     $img_folder = $stuImg; // keep old image if not updated
   }
   $sql = "UPDATE student SET stu_name = '$stuName', stu_occ = '$stuOcc', stu_img = '$img_folder' WHERE stu_email = '$stuEmail'";
   if($conn->query($sql) == TRUE){
   // below msg display on form submit success
   $passmsg = '<div class="alert alert-success" role="alert"> Updated Successfully </div>';
   $stuImg = $img_folder;
   } else {
   // below msg display on form submit failed
   $passmsg = '<div class="alert alert-danger" role="alert"> Unable to Update </div>';
      }
    }
 }

?>

<div class="container mt-5 mb-5">
  <div class="row justify-content-center">
    <div class="col-lg-7 col-md-9">
      <div class="card shadow-lg border-0 rounded-lg animate-slide-in">
        <div class="card-body p-4">
          <h3 class="card-title text-center mb-4" style="color: #723480; font-weight: 700;">Profile Information</h3>
          <div class="d-flex flex-column align-items-center mb-4">
            <div class="profile-avatar mb-3" style="width: 120px; height: 120px; border-radius: 50%; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
              <img src="<?php echo ($stuImg && file_exists($stuImg)) ? $stuImg : '../image/default_avatar.png'; ?>" alt="Profile Image" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <form method="POST" enctype="multipart/form-data" class="w-100">
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label for="stuId">Student ID</label>
                  <input type="text" class="form-control" id="stuId" name="stuId" value="<?php if(isset($stuId)) {echo $stuId;} ?>" readonly>
                </div>
                <div class="form-group col-md-6">
                  <label for="stuEmail">Email</label>
                  <input type="email" class="form-control" id="stuEmail" value="<?php echo $stuEmail ?>" readonly>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label for="stuName">Name</label>
                  <input type="text" class="form-control" id="stuName" name="stuName" value="<?php if(isset($stuName)) {echo trim($stuName);} ?>">
                </div>
                <div class="form-group col-md-6">
                  <label for="stuOcc">Occupation</label>
                  <input type="text" class="form-control" id="stuOcc" name="stuOcc" value="<?php if(isset($stuOcc)) {echo trim($stuOcc);} ?>">
                </div>
              </div>
              <div class="form-group">
                <label for="stuImg">Upload New Image</label>
                <input type="file" class="form-control-file" id="stuImg" name="stuImg">
                <small class="form-text text-muted">Max size: 2MB. Allowed: jpg, png, jpeg.</small>
              </div>
              <div class="text-center mt-4">
                <button type="submit" class="btn btn-primary px-5" name="updateStuNameBtn">Update Profile</button>
              </div>
              <?php if(isset($passmsg)) {echo '<div class="mt-3">'.$passmsg.'</div>'; } ?>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
include('./stuInclude/footer.php'); 
?>
<style>
.profile-avatar img {
  border-radius: 50%;
  border: 3px solid #723480;
  background: #fff;
}
.animate-slide-in {
  animation: slideIn 0.5s ease-out forwards;
}
@keyframes slideIn {
  from { transform: translateY(30px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}
</style>