<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "evaluation_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to get teachers who have development plans
function getTeachersWithPlans($conn) {
    $sql = "SELECT DISTINCT fl.id, fl.school_id, CONCAT(fl.firstname,' ',fl.lastname) as name, fl.email 
            FROM faculty_list fl
            JOIN development_plans dp ON fl.id = dp.faculty_id
            ORDER BY name ASC";
    $result = $conn->query($sql);
    $teachers = [];

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $teachers[] = $row;
        }
    }

    return $teachers;
}

// Function to get development plans for a specific teacher
function getTeacherDevelopmentPlans($conn, $teacher_id) {
    $sql = "SELECT dp.*, fl.school_id, CONCAT(fl.firstname,' ',fl.lastname) as teacher_name
            FROM development_plans dp
            JOIN faculty_list fl ON dp.faculty_id = fl.id
            WHERE dp.faculty_id = $teacher_id
            ORDER BY dp.created_at DESC";

    $result = $conn->query($sql);
    $plans = [];

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $plans[] = $row;
        }
    }

    return $plans;
}

// Function to update plan status
function updatePlanStatus($conn, $plan_id, $status) {
    $sql = "UPDATE development_plans SET status = '$status', updated_at = NOW() WHERE id = $plan_id";
    return $conn->query($sql);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_plan'])) {
        $plan_id = $_POST['plan_id'];
        if (updatePlanStatus($conn, $plan_id, 'in_progress')) {
            $success_message = "Development plan approved and set to in progress!";
        } else {
            $error_message = "Error approving development plan.";
        }
    } elseif (isset($_POST['reject_plan'])) {
        $plan_id = $_POST['plan_id'];
        if (updatePlanStatus($conn, $plan_id, 'completed')) {
            $success_message = "Development plan completed.";
        } else {
            $error_message = "Error completing development plan.";
        }
    } elseif (isset($_POST['update_progress'])) {
        $plan_id = $_POST['plan_id'];
        $progress = $_POST['progress'];
        $sql = "UPDATE development_plans SET progress = $progress WHERE id = $plan_id";
        if ($conn->query($sql)) {
            $success_message = "Progress updated successfully!";
        } else {
            $error_message = "Error updating progress.";
        }
    }
}

// Get teachers with development plans
$teachers = getTeachersWithPlans($conn);

// Get selected teacher's plans if a teacher is selected
$selected_teacher_id = isset($_GET['teacher_id']) ? intval($_GET['teacher_id']) : null;
$teacher_plans = [];

if ($selected_teacher_id) {
    $teacher_plans = getTeacherDevelopmentPlans($conn, $selected_teacher_id);
}

// Get teacher name for display
$selected_teacher_name = "";
$selected_teacher_school_id = "";
if ($selected_teacher_id) {
    foreach ($teachers as $teacher) {
        if ($teacher['id'] == $selected_teacher_id) {
            $selected_teacher_name = $teacher['name'];
            $selected_teacher_school_id = $teacher['school_id'];
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Development Plan Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #325685ff;
            --secondary-color: #5741aeff;
            --success-color: #59c5a4ff;
            --light-bg: #809fa6ff;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        /* Updated Compact Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .page-header h1 {
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
            font-weight: 600;
        }
        
        .page-header p {
            font-size: 0.85rem;
            margin-bottom: 0;
            opacity: 0.9;
        }
        
        .teacher-count-badge {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 1.5rem;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .card-header {
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            padding: 1rem 1.5rem;
        }
        
        .teacher-list-container {
            background: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }
        
        .teacher-list-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.75rem 1.25rem;
        }
        
        .teacher-list-header h5 {
            font-size: 1rem;
            margin-bottom: 0;
            font-weight: 600;
        }
        
        .teacher-list {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .teacher-item {
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
            cursor: pointer;
            border-left: 4px solid transparent;
        }
        
        .teacher-item:hover {
            background-color: #f0f9f0;
            border-left-color: var(--primary-color);
        }
        
        .teacher-item.active {
            background-color: #e8f5e8;
            border-left-color: var(--primary-color);
        }
        
        .teacher-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.2rem;
            font-size: 0.95rem;
        }
        
        .teacher-details {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .plan-card {
            border-left: 4px solid var(--primary-color);
            margin-bottom: 1.5rem;
            transition: all 0.3s;
        }
        
        .plan-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
        }
        
        .plan-title {
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .plan-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .meta-item i {
            margin-right: 0.5rem;
            color: var(--primary-color);
        }
        
        .progress-container {
            margin: 1rem 0;
        }
        
        .progress-label {
            display: flex;
            justify-content: between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: #555;
        }
        
        .progress {
            height: 10px;
            border-radius: 10px;
            background-color: #e9ecef;
        }
        
        .progress-bar {
            border-radius: 10px;
            transition: width 0.5s ease-in-out;
            background-color: var(--primary-color);
        }
        
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-planned {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-in_progress {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-action {
            border-radius: 6px;
            font-weight: 500;
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem 1.5rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }
        
        .refresh-btn {
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.85rem;
            padding: 0.4rem 0.8rem;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            box-shadow: var(--card-shadow);
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        
        /* Custom scrollbar */
        .teacher-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .teacher-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .teacher-list::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }
        
        .teacher-list::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }
        
        /* Green theme adjustments */
        .text-primary {
            color: var(--primary-color) !important;
        }
        
        .border-primary {
            border-color: var(--primary-color) !important;
        }
        
        .bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        @media (max-width: 768px) {
            .page-header {
                padding: 0.75rem 1rem;
            }
            
            .page-header h1 {
                font-size: 1.3rem;
            }
            
            .plan-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .progress-form {
                flex-direction: column;
                align-items: flex-start !important;
            }
            
            .progress-form .form-control {
                margin-bottom: 0.5rem;
                width: 100% !important;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid main-container mt-3">
        <!-- Updated Compact Header -->
        <div class="page-header">
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    <h1 class="mb-1"><i class="fas fa-chalkboard-teacher me-2"></i>Teacher Development Plan Management</h1>
                    <p class="mb-0">Monitor and manage faculty development plans and progress</p>
                </div>
                <div class="header-actions">
                    <span class="teacher-count-badge">
                        <i class="fas fa-users me-1"></i><?php echo count($teachers); ?> Teachers with Plans
                    </span>
                </div>
            </div>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success d-flex align-items-center">
                <i class="fas fa-check-circle me-2"></i>
                <div><?php echo $success_message; ?></div>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger d-flex align-items-center">
                <i class="fas fa-exclamation-circle me-2"></i>
                <div><?php echo $error_message; ?></div>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Teacher List Section -->
            <div class="col-lg-4">
                <div class="teacher-list-container">
                    <div class="teacher-list-header">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Faculty with Development Plans</h5>
                    </div>
                    <div class="teacher-list">
                        <?php if (count($teachers) > 0): ?>
                            <?php foreach ($teachers as $teacher): ?>
                                <a href="?page=development_plan&teacher_id=<?php echo $teacher['id']; ?>" class="text-decoration-none">
                                    <div class="teacher-item <?php echo ($selected_teacher_id == $teacher['id']) ? 'active' : ''; ?>">
                                        <div class="teacher-name"><?php echo $teacher['name']; ?></div>
                                        <div class="teacher-details">
                                            <div><i class="fas fa-id-badge me-1"></i>ID: <?php echo $teacher['school_id']; ?></div>
                                            <div><i class="fas fa-envelope me-1"></i><?php echo $teacher['email']; ?></div>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state py-4">
                                <i class="fas fa-clipboard-question"></i>
                                <h5>No Development Plans Found</h5>
                                <p class="mb-0">No faculty members have created development plans yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Development Plans Section -->
            <div class="col-lg-8">
                <?php if ($selected_teacher_id): ?>
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                            <div>
                                <h5 class="mb-1" style="font-size: 1.1rem;">
                                    <i class="fas fa-user-graduate me-2"></i>Development Plans
                                </h5>
                                <p class="mb-0 text-muted" style="font-size: 0.85rem;">
                                    for <?php echo $selected_teacher_name; ?> (ID: <?php echo $selected_teacher_school_id; ?>)
                                </p>
                            </div>
                            <a href="?page=development_plan&teacher_id=<?php echo $selected_teacher_id; ?>" class="btn btn-primary refresh-btn">
                                <i class="fas fa-sync-alt me-1"></i> Refresh
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (count($teacher_plans) > 0): ?>
                                <?php foreach ($teacher_plans as $plan): ?>
                                <div class="card plan-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div class="flex-grow-1">
                                                <h5 class="plan-title">
                                                    <?php echo isset($plan['plan_title']) ? $plan['plan_title'] : 'No title specified'; ?>
                                                </h5>
                                                <div class="plan-meta">
                                                    <div class="meta-item">
                                                        <i class="fas fa-tag"></i>
                                                        <?php echo isset($plan['category']) ? ucfirst(str_replace('_', ' ', $plan['category'])) : 'No category specified'; ?>
                                                    </div>
                                                    <div class="meta-item">
                                                        <i class="fas fa-calendar-alt"></i>
                                                        Target Date: 
                                                        <?php
                                                        if (!empty($plan['target_date']) && $plan['target_date'] != '0000-00-00') {
                                                            echo date('M d, Y', strtotime($plan['target_date']));
                                                        } else {
                                                            echo 'Not set';
                                                        }
                                                        ?>
                                                    </div>
                                                    <div class="meta-item">
                                                        <i class="fas fa-clock"></i>
                                                        Updated: 
                                                        <?php 
                                                        if (!empty($plan['updated_at']) && $plan['updated_at'] != '0000-00-00 00:00:00') {
                                                            echo date('M d, Y', strtotime($plan['updated_at']));
                                                        } else {
                                                            echo 'Not updated';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <span class="status-badge status-<?php echo str_replace(' ', '_', $plan['status']); ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $plan['status'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <?php if (isset($plan['resources_needed']) && !empty($plan['resources_needed'])): ?>
                                        <div class="mb-3">
                                            <div class="d-flex align-items-start">
                                                <i class="fas fa-tools mt-1 me-2 text-primary"></i>
                                                <div>
                                                    <strong class="d-block mb-1">Resources Needed</strong>
                                                    <p class="mb-0 text-muted"><?php echo $plan['resources_needed']; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="progress-container">
                                            <div class="progress-label d-flex justify-content-between">
                                                <span>Progress</span>
                                                <span><?php echo isset($plan['progress']) ? $plan['progress'] : 0; ?>%</span>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo isset($plan['progress']) ? $plan['progress'] : 0; ?>%;"
                                                     aria-valuenow="<?php echo isset($plan['progress']) ? $plan['progress'] : 0; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap">
                                            <div class="action-buttons">
                                                <?php if ($plan['status'] == 'planned'): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                                        <button type="submit" name="approve_plan" class="btn btn-success btn-action">
                                                            <i class="fas fa-play me-1"></i> Start Plan
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                                        <button type="submit" name="reject_plan" class="btn btn-danger btn-action">
                                                            <i class="fas fa-check me-1"></i> Mark Complete
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted small">
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        Plan is <?php echo $plan['status']; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <form method="POST" class="d-flex align-items-center progress-form">
                                                <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                                                <div class="input-group me-2" style="width: 120px;">
                                                    <input type="number" name="progress" min="0" max="100" 
                                                           value="<?php echo isset($plan['progress']) ? $plan['progress'] : 0; ?>" 
                                                           class="form-control form-control-sm">
                                                    <span class="input-group-text">%</span>
                                                </div>
                                                <button type="submit" name="update_progress" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-sync me-1"></i> Update
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="fas fa-clipboard-list"></i>
                                    <h4>No Development Plans</h4>
                                    <p class="mb-3"><?php echo $selected_teacher_name; ?> doesn't have any development plans yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="empty-state">
                            <i class="fas fa-hand-pointer"></i>
                            <h4>Select a Teacher</h4>
                            <p class="mb-0">Choose a faculty member from the directory to view their development plans and progress.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>