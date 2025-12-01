<?php
// evaluation_results.php - UPDATED WITHOUT STATUS
include __DIR__ . '/../db_connect.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['login_id'])){
    die("Please login to view this page.");
}

$user_id = $_SESSION['login_id'];
$academic_id = $_SESSION['academic']['id'] ?? $_SESSION['academic_id'] ?? 1;

// 🎯 BULLETPROOF TEACHER FINDING
$faculty = $conn->query("SELECT * FROM faculty_list WHERE id = $user_id")->fetch_assoc();

if(!$faculty) {
    die("<div class='alert alert-danger'>
        <h4>❌ Faculty Account Error</h4>
        <p>Please contact administrator. Your account is missing from faculty records.</p>
        <p>User ID: $user_id</p>
    </div>");
}

// METHOD 1: Find teacher by exact name match (NO STATUS CHECK)
$teacher = $conn->query("
    SELECT * FROM teachers 
    WHERE first_name = '{$faculty['firstname']}' 
    AND last_name = '{$faculty['lastname']}'
")->fetch_assoc();

// METHOD 2: If not found, CREATE IMMEDIATELY
if(!$teacher) {
    $insert_sql = "
        INSERT INTO teachers (first_name, last_name, email, department, subjects, status, reg_date)
        VALUES (
            '{$faculty['firstname']}',
            '{$faculty['lastname']}', 
            '{$faculty['email']}',
            '{$faculty['department']}',
            '{$faculty['subjects']}',
            'Active',
            NOW()
        )
    ";
    
    if($conn->query($insert_sql)) {
        $teacher_id = $conn->insert_id;
        $teacher_name = $faculty['first_name'] . ' ' . $faculty['last_name'];
        
        // Show success message
        echo "<div class='alert alert-success mb-2'>
                <i class='fas fa-check-circle'></i> 
                <strong>System Auto-Fixed:</strong> Created teacher record for $teacher_name
              </div>";
    } else {
        die("<div class='alert alert-danger'>Failed to create teacher record: " . $conn->error . "</div>");
    }
} else {
    $teacher_id = $teacher['id'];
    $teacher_name = $teacher['first_name'] . ' ' . $teacher['last_name'];
}

// 🎯 NOW USE THE TEACHER ID FOR EVERYTHING
$teacher_ids_str = $teacher_id;
$primary_teacher_name = $teacher_name;
?>