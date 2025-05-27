<?php
include('./dbConnection.php');
include('./mainInclude/header.php');
include('./mainInclude/footer.php');

// Check if student is logged in

$stu_id = $_SESSION['stu_id'];
$stu_email = $_SESSION['stuLogEmail'] ?? '';

// Check if student is enrolled
$stmt = $conn->prepare("SELECT co.*, c.course_name FROM courseorder co JOIN course c ON co.course_id = c.course_id WHERE co.stu_email = ?");
$stmt->bind_param("s", $stu_email);
$stmt->execute();
$result = $stmt->get_result();
$enrolled_courses = [];
$is_enrolled = $result->num_rows > 0;

// Get all courses the student is enrolled in
while ($row = $result->fetch_assoc()) {
    $enrolled_courses[] = $row;
}
$stmt->close();

// Get course filter if set
$course_filter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
?>

<div class="container mt-5 pt-5">
    <h1 class="text-center mb-4">Downloadable Content</h1>
    
    <?php if ($is_enrolled) { ?>
        <p class="text-center lead">Here are the resources available for enrolled students:</p>
        
        <!-- Filters -->
        <div class="row mb-4">
            <div class="col-md-6 mx-auto">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Filter by Course</h5>
                        <select class="form-control" id="course-filter" onchange="window.location.href=this.value">
                            <option value="download.php" <?php echo $course_filter == 0 ? 'selected' : ''; ?>>All Courses</option>
                            <?php foreach ($enrolled_courses as $course) { ?>
                                <option value="download.php?course_id=<?php echo $course['course_id']; ?>" <?php echo $course_filter == $course['course_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['course_name']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Resources by Course -->
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Course Materials</h5>
                        <ul class="list-group list-group-flush">
                            <?php
                            $sql = "SELECT r.*, c.course_name FROM resources r 
                                   LEFT JOIN course c ON r.course_id = c.course_id";
                            $where_clauses = [];
                            $params = [];
                            $types = "";
                            
                            if ($course_filter > 0) {
                                $where_clauses[] = "r.course_id = ?";
                                $params[] = $course_filter;
                                $types .= "i";
                            }
                            
                            if (!empty($where_clauses)) {
                                $sql .= " WHERE " . implode(" AND ", $where_clauses);
                            }
                            
                            $stmt = $conn->prepare($sql);
                            if (!empty($params)) {
                                $stmt->bind_param($types, ...$params);
                            }
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $file_path = str_replace('../', './', $row['resource_path']);
                                    $resource_type = isset($row['resource_type']) ? ucfirst($row['resource_type']) : 'Resource';
                                    $course_name = isset($row['course_name']) ? $row['course_name'] : 'General';
                                    
                                    echo '
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">' . htmlspecialchars($row['resource_name']) . '</h6>
                                            <small class="text-muted">Type: ' . $resource_type . ' | Course: ' . $course_name . '</small>
                                            ' . (isset($row['resource_desc']) ? '<p class="small mb-0 text-muted">' . htmlspecialchars($row['resource_desc']) . '</p>' : '') . '
                                        </div>
                                        <a href="' . $file_path . '" class="btn btn-sm btn-primary" download>
                                            <i class="fas fa-download mr-1"></i> Download
                                        </a>
                                    </li>';
                                }
                            } else {
                                echo '<li class="list-group-item">No downloadable content available for the selected filters.</li>';
                            }
                            $stmt->close();
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
    <?php } else { ?>
        <div class="alert alert-warning text-center" role="alert">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            You need to enroll in a course to access downloadable content. 
            <a href="courses.php" class="alert-link">Browse Courses</a>
        </div>
        
        <!-- Show preview of some resources -->
        <div class="card mt-4">
            <div class="card-body">
                <h5 class="card-title">Preview Available Resources</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-book fa-3x text-primary mb-3"></i>
                                <h5>Course Notes</h5>
                                <p class="text-muted">Comprehensive notes for all lectures</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-tasks fa-3x text-primary mb-3"></i>
                                <h5>Assignments</h5>
                                <p class="text-muted">Practice exercises and solutions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <i class="fas fa-file-pdf fa-3x text-primary mb-3"></i>
                                <h5>E-Books</h5>
                                <p class="text-muted">Reference materials and textbooks</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
</div>

<?php
include('./mainInclude/footer.php');
?>