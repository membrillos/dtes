<?php
include 'db_connect.php';

// Create teachers table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS teachers (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(6) UNSIGNED,
    first_name VARCHAR(30) NOT NULL,
    last_name VARCHAR(30) NOT NULL,
    department TEXT,
    subjects TEXT,
    status VARCHAR(20) DEFAULT 'Active',
    reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (!$conn->query($sql)) {
    die("Error creating table: " . $conn->error);
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_teacher'])) {
        // Add new teacher
        $firstName = $conn->real_escape_string($_POST['firstName']);
        $lastName = $conn->real_escape_string($_POST['lastName']);
        $department = isset($_POST['department']) ? implode(", ", $_POST['department']) : "";
        $subjects = isset($_POST['subjects']) ? implode(", ", $_POST['subjects']) : "";
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "INSERT INTO teachers (first_name, last_name, department, subjects, status)
                VALUES ('$firstName', '$lastName', '$department', '$subjects', '$status')";
        
        if ($conn->query($sql)) {
            $success_message = "Teacher added successfully!";
            
            // Count unique subjects from all teachers
            $subjects_sql = "SELECT subjects FROM teachers";
            $subjects_result = $conn->query($subjects_sql);
            $all_subjects = [];
            
            if ($subjects_result && $subjects_result->num_rows > 0) {
                while($row = $subjects_result->fetch_assoc()) {
                    if (!empty($row['subjects'])) {
                        $teacher_subjects = explode(', ', $row['subjects']);
                        $all_subjects = array_merge($all_subjects, $teacher_subjects);
                    }
                }
            }
            
            // Remove duplicates and count
            $unique_subjects = array_unique($all_subjects);
            $total_subjects = count($unique_subjects);
            
            // Update subject_list table with new subjects
            foreach($unique_subjects as $subject) {
                $subject = trim($subject);
                if (!empty($subject)) {
                    $check_sql = "SELECT id FROM subject_list WHERE subject = '$subject'";
                    $check_result = $conn->query($check_sql);
                    if ($check_result->num_rows == 0) {
                        $insert_sql = "INSERT INTO subject_list (subject) VALUES ('$subject')";
                        $conn->query($insert_sql);
                    }
                }
            }
        } else {
            $error_message = "Error: " . $conn->error;
        }
    } elseif (isset($_POST['update_teacher'])) {
        // Update teacher
        $id = $conn->real_escape_string($_POST['teacher_id']);
        $firstName = $conn->real_escape_string($_POST['firstName']);
        $lastName = $conn->real_escape_string($_POST['lastName']);
        $department = isset($_POST['department']) ? implode(", ", $_POST['department']) : "";
        $subjects = isset($_POST['subjects']) ? implode(", ", $_POST['subjects']) : "";
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE teachers SET 
                first_name='$firstName', last_name='$lastName', 
                department='$department', subjects='$subjects', 
                status='$status'
                WHERE id=$id";
        
        if ($conn->query($sql)) {
            $success_message = "Teacher updated successfully!";
        } else {
            $error_message = "Error: " . $conn->error;
        }
    } elseif (isset($_POST['delete_teacher'])) {
        // Delete teacher
        $id = $conn->real_escape_string($_POST['teacher_id']);
        
        $sql = "DELETE FROM teachers WHERE id=$id";
        
        if ($conn->query($sql)) {
            $success_message = "Teacher deleted successfully!";
        } else {
            $error_message = "Error: " . $conn->error;
        }
    }
}

// Fetch all teachers
$sql = "SELECT * FROM teachers";
$result = $conn->query($sql);
$teachers = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $teachers[] = $row;
    }
}

// Count total teachers
$total_teachers = count($teachers);

// Fetch department list from class_list
$sql = "SELECT *,concat(curriculum,' ',level,'-',section) as `class` FROM class_list order by class asc";
$result = $conn->query($sql);
$departments = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $departments[] = $row['class'];
    }
}

// Set total departments to 4 (as requested)
$total_departments = 4;

// Count total unique subjects from all teachers
$subjects_sql = "SELECT subjects FROM teachers";
$subjects_result = $conn->query($subjects_sql);
$all_subjects = [];

if ($subjects_result && $subjects_result->num_rows > 0) {
    while($row = $subjects_result->fetch_assoc()) {
        if (!empty($row['subjects'])) {
            $teacher_subjects = explode(', ', $row['subjects']);
            $all_subjects = array_merge($all_subjects, $teacher_subjects);
        }
    }
}

// Remove duplicates and count
$unique_subjects = array_unique($all_subjects);
$total_subjects = count($unique_subjects);

// Fetch subjects from subject_list for dropdown
$sql = "SELECT * FROM subject_list ORDER BY subject ASC";
$result = $conn->query($sql);
$subject_options = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $subject_options[] = $row;
    }
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
 <style>
    :root {
        --primary: #3b5bdb;
        --secondary: #4c6ef5;
        --light: #f8f9fa;
        --dark: #343a40;
        --success: #40c057;
        --danger: #fa5252;
        --teacher-color: #4dabf7;
        --subject-color: #ffa94d;
        --department-color: #da77f2;
    }
    
    body {
        background-color: #f5f7fb;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: #495057;
    }
    
    .container-main {
        max-width: 1400px;
        margin: 20px auto;
        padding: 20px;
    }
    
    .card {
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        border: none;
        margin-bottom: 24px;
    }
    
    .card-header {
        background: white;
        border-bottom: 1px solid #e9ecef;
        padding: 15px 20px;
        border-radius: 12px 12px 0 0 !important;
        font-weight: 600;
        font-size: 1.1rem;
        color: var(--dark);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .card-body {
        padding: 20px;
    }
    
    .btn-primary {
        background: var(--primary);
        border: none;
        padding: 8px 16px;
        font-weight: 500;
        border-radius: 8px;
        font-size: 0.9rem;
    }
    
    .btn-primary:hover {
        background: var(--secondary);
    }
    
    .btn-sm {
        padding: 5px 10px;
        font-size: 0.8rem;
    }
    
    /* TABLE STYLES WITH BORDERS */
    .table {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
    }
    
    .table th {
        font-weight: 600;
        color: #495057;
        border: 1px solid #dee2e6;
        background-color: #f8f9fa;
        font-size: 0.85rem;
        padding: 12px 8px;
        white-space: nowrap;
        border-bottom: 2px solid #dee2e6;
    }
    
    .table td {
        font-size: 0.8rem;
        padding: 10px 8px;
        vertical-align: middle;
        border: 1px solid #dee2e6;
    }
    
    .table-hover tbody tr:hover {
        background-color: rgba(59, 91, 219, 0.05);
    }
    
    .badge-success {
        background-color: var(--success);
    }
    
    .badge-warning {
        background-color: #fcc419;
    }
    
    .badge-secondary {
        background-color: #6c757d;
    }
    
    .teacher-img {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #e9ecef;
    }
    
    .action-buttons .btn {
        margin-left: 3px;
    }
    
    .modal-content {
        border-radius: 12px;
        border: none;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
    }
    
    .modal-header {
        background-color: #f8f9fa;
        border-radius: 12px 12px 0 0;
        border-bottom: 1px solid #e9ecef;
        padding: 15px 20px;
    }
    
    .modal-title {
        font-weight: 600;
        color: var(--dark);
        font-size: 1.1rem;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .form-label {
        font-weight: 500;
        margin-bottom: 6px;
        color: #495057;
        font-size: 0.9rem;
    }
    
    .stats-container {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
        gap: 12px;
    }
    
    .stats-box {
        background: white;
        border-radius: 8px;
        padding: 12px 15px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        flex: 1;
        text-align: center;
        border-left: 3px solid;
        transition: transform 0.2s ease;
        min-height: 80px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    
    .stats-box:hover {
        transform: translateY(-1px);
    }
    
    .stats-box.teacher-box {
        border-left-color: var(--teacher-color);
    }
    
    .stats-box.subject-box {
        border-left-color: var(--subject-color);
    }
    
    .stats-box.department-box {
        border-left-color: var(--department-color);
    }
    
    .stats-box h3 {
        font-size: 1.3rem;
        margin-bottom: 4px;
        font-weight: 600;
        color: var(--dark);
        line-height: 1.2;
    }
    
    .stats-box p {
        margin-bottom: 0;
        font-size: 0.8rem;
        color: #6c757d;
        line-height: 1.2;
    }
    
    .stats-icon {
        font-size: 1.4rem;
        margin-bottom: 8px;
    }
    
    .teacher-box .stats-icon {
        color: var(--teacher-color);
    }
    
    .subject-box .stats-icon {
        color: var(--subject-color);
    }
    
    .department-box .stats-icon {
        color: var(--department-color);
    }
    
    .search-box {
        position: relative;
        max-width: 250px;
    }
    
    .search-box i {
        position: absolute;
        left: 12px;
        top: 10px;
        color: #adb5bd;
        font-size: 0.9rem;
    }
    
    .search-box input {
        padding-left: 35px;
        border-radius: 8px;
        font-size: 0.85rem;
        height: 36px;
    }
    
    .email-column {
        max-width: 180px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    
    .subjects-column {
        max-width: 200px;
    }
    
    .department-column {
        max-width: 150px;
    }
    
    /* Enhanced multiple selection styles */
    select[multiple] {
        min-height: 100px;
        font-size: 0.85rem;
    }
    
    select[multiple] option {
        padding: 6px 10px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    select[multiple] option:hover {
        background-color: #e9ecef;
    }
    
    select[multiple] option:checked {
        background-color: #3b5bdb;
        color: white;
    }
    
    kbd {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 2px 6px;
        font-size: 0.8em;
        font-family: monospace;
    }
    
    .form-select:focus {
        border-color: #3b5bdb;
        box-shadow: 0 0 0 0.2rem rgba(59, 91, 219, 0.25);
    }
    
    .pagination .page-link {
        font-size: 0.85rem;
        padding: 6px 12px;
    }
    
    @media (max-width: 1200px) {
        .container-main {
            padding: 15px;
        }
        
        .table-responsive {
            font-size: 0.8rem;
        }
    }
    
    @media (max-width: 768px) {
        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .card-header .btn {
            margin-top: 10px;
        }
        
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
        }
        
        .action-buttons .btn {
            margin-bottom: 5px;
        }
        
        .stats-container {
            flex-direction: column;
            gap: 8px;
        }
        
        .stats-box {
            margin: 0;
        }
    }
</style>
</head>
<body>
    <!-- Main Content -->
    <div class="container container-main">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
       <!-- Stats Boxes - Compact size -->
<div class="stats-container">
    <div class="stats-box teacher-box">
        <div class="stats-icon">
            <i class="fas fa-chalkboard-teacher"></i>
        </div>
        <h3><?php echo $total_teachers; ?></h3>
        <p>Total Teachers</p>
    </div>
    <div class="stats-box subject-box">
        <div class="stats-icon">
            <i class="fas fa-book"></i>
        </div>
        <h3><?php echo $total_subjects; ?></h3>
        <p>Subjects</p>
    </div>
    <div class="stats-box department-box">
        <div class="stats-icon">
            <i class="fas fa-users"></i>
        </div>
        <h3><?php echo $total_departments; ?></h3>
        <p>Departments</p>
    </div>
</div>

        <div class="card">
            <div class="card-header">
                <span><i class="fas fa-chalkboard-teacher me-2"></i> Teacher Management</span>
                <div>
                    <div class="search-box me-2 d-inline-block">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control form-control-sm" id="searchInput" placeholder="Search teachers...">
                    </div>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                        <i class="fas fa-plus me-1"></i> Add Teacher
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Teacher</th>
                                <th>Department</th>
                                <th>Subjects</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="teachersTableBody">
                            <?php if (count($teachers) > 0): ?>
                                <?php foreach ($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo $teacher['id']; ?></td>
                                    <td>
                                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode(($teacher['first_name'] ?? '') . '+' . ($teacher['last_name'] ?? '')); ?>&background=3b5bdb&color=fff" class="teacher-img me-2">
                                        <?php echo ($teacher['first_name'] ?? '') . ' ' . ($teacher['last_name'] ?? ''); ?>
                                    </td>
                                   
                                    <td><?php echo $teacher['department'] ?? ''; ?></td>
                                    <td><?php echo $teacher['subjects'] ?? ''; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo ($teacher['status'] ?? '') == 'Active' ? 'success' : 'warning'; ?>">
                                            <?php echo $teacher['status'] ?? ''; ?>
                                        </span>
                                    </td>
                                    <td class="action-buttons">
                                        <button class="btn btn-sm btn-primary edit-teacher-btn"
                                            data-bs-toggle="modal" data-bs-target="#editTeacherModal"
                                            data-id="<?php echo $teacher['id']; ?>"
                                            data-firstname="<?php echo htmlspecialchars($teacher['first_name'] ?? ''); ?>"
                                            data-lastname="<?php echo htmlspecialchars($teacher['last_name'] ?? ''); ?>"
                                            data-department="<?php echo htmlspecialchars($teacher['department'] ?? ''); ?>"
                                            data-subjects="<?php echo htmlspecialchars($teacher['subjects'] ?? ''); ?>"
                                            data-status="<?php echo htmlspecialchars($teacher['status'] ?? ''); ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger delete-teacher-btn"
                                            data-bs-toggle="modal" data-bs-target="#deleteTeacherModal"
                                            data-id="<?php echo $teacher['id']; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No teachers found. Add your first teacher using the button above.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <nav>
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled">
                            <a class="page-link" href="#">Previous</a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item">
                            <a class="page-link" href="#">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>

   <!-- Add Teacher Modal -->
<div class="modal fade" id="addTeacherModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i> Add New Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="firstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstName" name="firstName" required>
                        </div>
                        <div class="col-md-6">
                            <label for="lastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastName" name="lastName" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department</label>
                            <select class="form-select" id="department" name="department[]" multiple>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl to select multiple departments</small>
                        </div>
                        <div class="col-md-6">
                            <label for="subjects" class="form-label">Subjects</label>
                            <select class="form-select" id="subjects" name="subjects[]" multiple>
                                <?php foreach ($subject_options as $subj): ?>
                                    <option value="<?php echo htmlspecialchars($subj['subject']); ?>"><?php echo htmlspecialchars($subj['subject']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl to select multiple subjects</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="Active">Active</option>
                                <option value="On Leave">On Leave</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" name="add_teacher">Add Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Teacher Modal -->
<div class="modal fade" id="editTeacherModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" id="edit_teacher_id" name="teacher_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i> Edit Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_firstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="edit_firstName" name="firstName" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_lastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="edit_lastName" name="lastName" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_department" class="form-label">Department</label>
                            <select class="form-select" id="edit_department" name="department[]" multiple>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl to select multiple departments</small>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_subjects" class="form-label">Subjects</label>
                            <select class="form-select" id="edit_subjects" name="subjects[]" multiple>
                                <?php foreach ($subject_options as $subj): ?>
                                    <option value="<?php echo htmlspecialchars($subj['subject']); ?>"><?php echo htmlspecialchars($subj['subject']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Hold Ctrl to select multiple subjects</small>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="Active">Active</option>
                                <option value="On Leave">On Leave</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" name="update_teacher">Update Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteTeacherModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" id="delete_teacher_id" name="teacher_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-trash me-2"></i> Delete Teacher</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Are you sure you want to delete this teacher? This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" name="delete_teacher">Delete Teacher</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        // Auto-hide alerts after 2 seconds
        if ($('.alert').length > 0) {
            setTimeout(function() {
                $('.alert').fadeOut('slow', function() {
                    $(this).remove();
                });
            }, 2000); // 2000 milliseconds = 2 seconds
        }

        // Edit button click - use event delegation for dynamically loaded content
        $(document).on('click', '.edit-teacher-btn', function() {
            const id = $(this).data('id');
            const firstName = $(this).data('firstname');
            const lastName = $(this).data('lastname');
            const department = $(this).data('department');
            const subjects = $(this).data('subjects');
            const status = $(this).data('status');

            // Populate the edit form
            $('#edit_teacher_id').val(id);
            $('#edit_firstName').val(firstName);
            $('#edit_lastName').val(lastName);
            $('#edit_status').val(status);

            // Clear all selections first
            $('#edit_department option').prop('selected', false);
            $('#edit_subjects option').prop('selected', false);

            // Select the appropriate departments
            if (department) {
                const departmentArray = department.split(', ');
                departmentArray.forEach(dept => {
                    $('#edit_department option').each(function() {
                        if ($(this).val().trim() === dept.trim()) {
                            $(this).prop('selected', true);
                        }
                    });
                });
            }

            // Select the appropriate subjects
            if (subjects) {
                const subjectArray = subjects.split(', ');
                subjectArray.forEach(subject => {
                    $('#edit_subjects option').each(function() {
                        if ($(this).val().trim() === subject.trim()) {
                            $(this).prop('selected', true);
                        }
                    });
                });
            }
            
            // Show the modal
            $('#editTeacherModal').modal('show');
        });

        // Delete button click - use event delegation
        $(document).on('click', '.delete-teacher-btn', function() {
            const id = $(this).data('id');
            $('#delete_teacher_id').val(id);
            $('#deleteTeacherModal').modal('show');
        });

        // Search functionality
        $('#searchInput').on('keyup', function() {
            const searchText = $(this).val().toLowerCase();
            $('#teachersTableBody tr').each(function() {
                const name = $(this).find('td:nth-child(2)').text().toLowerCase();
                const department = $(this).find('td:nth-child(3)').text().toLowerCase();

                if (name.includes(searchText) || department.includes(searchText)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Enhanced multiple selection instructions
        $(document).on('focus', '#subjects, #edit_subjects, #department, #edit_department', function() {
            $(this).next('small').html('Hold <kbd>Ctrl</kbd> (Windows/Linux) or <kbd>Cmd</kbd> (Mac) to select multiple items');
        });

        $(document).on('blur', '#subjects, #edit_subjects, #department, #edit_department', function() {
            $(this).next('small').html('Hold Ctrl to select multiple items');
        });

        // Show selected count for better UX
        $(document).on('change', '#subjects, #edit_subjects, #department, #edit_department', function() {
            const selectedCount = $(this).find('option:selected').length;
            const $small = $(this).next('small');
            
            if (selectedCount > 0) {
                $small.html(`${selectedCount} item(s) selected - Hold Ctrl to select more`);
            } else {
                $small.html('Hold Ctrl to select multiple items');
            }
        });
    });
    </script>
</body>
</html>