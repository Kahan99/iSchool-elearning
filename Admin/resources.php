<?php
if(!isset($_SESSION)){ 
  session_start(); 
}
define('TITLE', 'Manage Resources');
define('PAGE', 'resources');
include('../dbConnection.php');
include('./adminInclude/header.php');

// Check if admin is logged in
if (!isset($_SESSION['is_admin_login']) || !isset($_SESSION['admin_id'])) {
    echo "<script>alert('Please log in as an admin to access this page.'); window.location.href='../index.php';</script>";
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Handle file upload
if (isset($_POST['upload'])) {
    $file = $_FILES['resource_file'];
    $file_name = $_FILES['resource_file']['name'];
    $resource_name = $_POST['resource_name'];
    $resource_type = $_POST['resource_type'];
    $resource_desc = $_POST['resource_desc'];
    $course_id = $_POST['course_id'] > 0 ? $_POST['course_id'] : NULL;
    
    $file_tmp = $file['tmp_name'];
    $upload_dir = "../downloads/";
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_path = $upload_dir . basename($file_name);

    if (move_uploaded_file($file_tmp, $file_path)) {
        $stmt = $conn->prepare("INSERT INTO resources (resource_name, resource_type, resource_desc, course_id, resource_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisi", $resource_name, $resource_type, $resource_desc, $course_id, $file_path, $admin_id);
        if ($stmt->execute()) {
            $msg = '<div class="alert alert-success col-sm-6 ml-5 mt-2" role="alert">File uploaded successfully.</div>';
        } else {
            $msg = '<div class="alert alert-danger col-sm-6 ml-5 mt-2" role="alert">Failed to save file metadata: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    } else {
        $msg = '<div class="alert alert-danger col-sm-6 ml-5 mt-2" role="alert">Failed to upload file.</div>';
    }
}

// Handle file deletion
if (isset($_GET['delete'])) {
    $resource_id = $_GET['delete'];
    $stmt = $conn->prepare("SELECT resource_path FROM resources WHERE resource_id = ?");
    $stmt->bind_param("i", $resource_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $file_path = $row['resource_path'];
    $stmt->close();

    if (file_exists($file_path) && unlink($file_path)) {
        $stmt = $conn->prepare("DELETE FROM resources WHERE resource_id = ?");
        $stmt->bind_param("i", $resource_id);
        if ($stmt->execute()) {
            $msg = '<div class="alert alert-success col-sm-6 ml-5 mt-2" role="alert">File deleted successfully.</div>';
        } else {
            $msg = '<div class="alert alert-danger col-sm-6 ml-5 mt-2" role="alert">Failed to delete file metadata.</div>';
        }
        $stmt->close();
    } else {
        $msg = '<div class="alert alert-danger col-sm-6 ml-5 mt-2" role="alert">Failed to delete file from server or file does not exist.</div>';
    }
}
?>

<div class="col-sm-9 mt-5 ml-3">
    <div class="row">
        <div class="col-sm-6">
            <h3 class="text-center">Available Resources</h3>
        </div>
        <div class="col-sm-6">
            <a class="btn btn-danger box" href="#addResourceModal" data-toggle="modal" data-target="#addResourceModal">
                <i class="fas fa-plus fa-2x"></i>
            </a>
        </div>
    </div>
    <div class="mt-4">
        <?php if(isset($msg)) { echo $msg; } ?>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">Name</th>
                <th scope="col">Type</th>
                <th scope="col">Course</th>
                <th scope="col">Description</th>
                <th scope="col">Downloads</th>
                <th scope="col">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT r.*, c.course_name FROM resources r 
                    LEFT JOIN course c ON r.course_id = c.course_id
                    ORDER BY r.created_at DESC";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                $count = 1;
                while ($row = $result->fetch_assoc()) {
                    $resource_type = ucfirst($row['resource_type'] ?? 'Other');
                    $course_name = $row['course_name'] ?? 'General';
                    $download_count = $row['download_count'] ?? 0;
                    $resource_desc = htmlspecialchars(substr($row['resource_desc'] ?? '', 0, 30)) . (strlen($row['resource_desc'] ?? '') > 30 ? '...' : '');
                    
                    echo '
                    <tr>
                        <th scope="row">'.$count.'</th>
                        <td>'.htmlspecialchars($row['resource_name']).'</td>
                        <td>'.$resource_type.'</td>
                        <td>'.$course_name.'</td>
                        <td>'.$resource_desc.'</td>
                        <td>'.$download_count.'</td>
                        <td>
                            <a href="'.$row['resource_path'].'" class="btn btn-info mr-3" target="_blank">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="?delete='.$row['resource_id'].'" class="btn btn-secondary" onclick="return confirm(\'Are you sure you want to delete this resource?\')">
                                <i class="far fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>';
                    $count++;
                }
            } else {
                echo '<tr><td colspan="7" class="text-center">No resources available yet.</td></tr>';
            }
            ?>
        </tbody>
    </table>
</div>

<!-- Add Resource Modal -->
<div class="modal fade" id="addResourceModal" tabindex="-1" role="dialog" aria-labelledby="addResourceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addResourceModalLabel">Add New Resource</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="resource_name">Resource Name</label>
                        <input type="text" class="resource-form" id="resource_name" name="resource_name" required>
                    </div>
                    <style>
                        .resource-form {
                            padding: 1.5rem;
                            background: var(--glass-bg);
                            border-radius: 10px;
                            border: 1px solid var(--glass-border);
                        }
                        
                        .resource-form .form-group {
                            margin-bottom: 1.5rem;
                        }
                        
                        .resource-form input[type="text"],
                        .resource-form select,
                        .resource-form textarea {
                            width: 100%;
                            padding: 0.75rem;
                            border: 1px solid #ced4da;
                            border-radius: 5px;
                            transition: var(--transition);
                        }
                        
                        .resource-form input[type="text"]:focus,
                        .resource-form select:focus,
                        .resource-form textarea:focus {
                            border-color: var(--secondary-color);
                            box-shadow: 0 0 0 0.2rem rgba(79, 140, 255, 0.25);
                            outline: none;
                        }
                        
                        .resource-form input[type="file"] {
                            padding: 0.5rem;
                            border: 1px dashed #ced4da;
                            border-radius: 5px;
                            background: rgba(255, 255, 255, 0.5);
                        }
                        
                        .resource-form label {
                            font-weight: 500;
                            margin-bottom: 0.5rem;
                            color: var(--primary-color);
                        }
                    </style>
                    <div class="form-group">
                        <label for="resource_type">Resource Type</label>
                        <select class="res" id="resource_type" name="resource_type" required>
                            <option value="lecture">Lecture Notes</option>
                            <option value="assignment">Assignment</option>
                            <option value="ebook">E-Book</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="resource_desc">Description</label>
                        <textarea class="res" id="resource_desc" name="resource_desc" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="course_id">Associated Course (Optional)</label>
                        <select class="res" id="course_id" name="course_id">
                            <option value="0">-- General Resource (No Specific Course) --</option>
                            <?php
                            $sql = "SELECT course_id, course_name FROM course ORDER BY course_name";
                            $result = $conn->query($sql);
                            while ($row = $result->fetch_assoc()) {
                                echo '<option value="' . $row['course_id'] . '">' . htmlspecialchars($row['course_name']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="resource_file">Select File</label>
                        <input type="file" class="form-control-file" id="resource_file" name="resource_file" required>
                        <small class="form-text text-muted">Max file size: 50MB</small>
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" name="upload" class="btn btn-danger">Upload Resource</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
include('./adminInclude/footer.php'); 
?>