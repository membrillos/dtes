<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../db_connect.php';

// Create consultation table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS `consultation` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `faculty_id` int(30) NOT NULL,
  `admin_id` int(30) NOT NULL,
  `meeting_date` datetime NOT NULL,
  `meeting_type` enum('performance_review','improvement_planning','general_consultation') NOT NULL,
  `reason` text NOT NULL,
  `evaluation_data` text,
  `status` enum('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `notes` text,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `faculty_id` (`faculty_id`),
  KEY `admin_id` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$conn->query($create_table_sql);

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['schedule_meeting'])) {
        $faculty_id = $_POST['faculty_id'];
        $meeting_date = $_POST['meeting_date'] . ' ' . $_POST['meeting_time'];
        $meeting_type = $_POST['meeting_type'];
        $reason = $_POST['reason'];
        $evaluation_data = $_POST['evaluation_data'];
        $admin_id = $_SESSION['login_id'] ?? 1; // Default admin ID

        $sql = "INSERT INTO consultation (faculty_id, admin_id, meeting_date, meeting_type, reason, evaluation_data) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissss", $faculty_id, $admin_id, $meeting_date, $meeting_type, $reason, $evaluation_data);

        if ($stmt->execute()) {
            $success = "Meeting scheduled successfully! Meeting ID: " . $conn->insert_id . ". Redirecting to meetings page...";
            // Set a flag to redirect after page load
            $redirect_to_meetings = true;
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Get faculty evaluation data
function getFacultyEvaluationData($conn, $faculty_id) {
    $data = array();
    
    // Get evaluation summary for the faculty
    $sql = "SELECT 
                f.id, f.first_name as firstname, f.last_name as lastname, f.email,
                COUNT(DISTINCT el.evaluation_id) as total_evaluations,
                AVG(ea.rate) as average_rating,
                MIN(ea.rate) as lowest_rating,
                MAX(ea.rate) as highest_rating
            FROM teachers f
            INNER JOIN evaluation_list el ON f.id = el.faculty_id
            INNER JOIN evaluation_answers ea ON el.evaluation_id = ea.evaluation_id
            WHERE f.id = ?  # ✅ IBALIK ANG WHERE CLAUSE
            GROUP BY f.id";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $faculty_id);  # ✅ KARON SAKTO NA ANG BINDING
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $data['faculty_info'] = $row;
    }
    
    // Get detailed evaluation by criteria
    $sql = "SELECT 
                c.criteria,
                AVG(ea.rate) as avg_rating,
                COUNT(ea.rate) as response_count
            FROM criteria_list c
            JOIN question_list q ON c.id = q.criteria_id
            JOIN evaluation_answers ea ON q.id = ea.question_id
            JOIN evaluation_list el ON ea.evaluation_id = el.evaluation_id
            WHERE el.faculty_id = ?
            GROUP BY c.id, c.criteria
            ORDER BY c.order_by";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $faculty_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data['criteria_ratings'] = array();
    while ($row = $result->fetch_assoc()) {
        $data['criteria_ratings'][] = $row;
    }
    
    return $data;
}

// Get all faculty with their evaluation summaries
function getAllFacultyEvaluations($conn) {
    // CHANGED: faculty_list to teachers and column names
    $sql = "SELECT 
                f.id, f.first_name as firstname, f.last_name as lastname, f.email,
                COUNT(DISTINCT el.evaluation_id) as total_evaluations,
                AVG(ea.rate) as average_rating,
                COUNT(CASE WHEN ea.rate <= 2 THEN 1 END) as low_ratings,
                COUNT(CASE WHEN ea.rate >= 4 THEN 1 END) as high_ratings
            FROM teachers f
            INNER JOIN evaluation_list el ON f.id = el.faculty_id      # ✅ FIX: Inner join para sa naay evaluations
            INNER JOIN evaluation_answers ea ON el.evaluation_id = ea.evaluation_id  # ✅ FIX: Inner join para sa naay ratings
            GROUP BY f.id, f.first_name, f.last_name, f.email
            HAVING total_evaluations > 0 AND average_rating IS NOT NULL  # ✅ IMPORTANTE: Sigurohon nga naay data
            ORDER BY average_rating ASC";
    
    $result = $conn->query($sql);
    $faculty_data = array();
    
    while ($row = $result->fetch_assoc()) {
        $faculty_data[] = $row;
    }
    
    return $faculty_data;
}

$faculty_evaluations = getAllFacultyEvaluations($conn);
$selected_faculty_id = $_GET['faculty_id'] ?? null;
$faculty_detail = null;

if ($selected_faculty_id) {
    $faculty_detail = getFacultyEvaluationData($conn, $selected_faculty_id);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Faculty Consultation Management</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            padding: 20px; 
            background-color: #f8f9fa;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .alert {
            margin-bottom: 20px;
        }
        .table th {
            background-color: #007bff;
            color: white;
        }
        .rating-low { color: #dc3545; font-weight: bold; }
        .rating-medium { color: #ffc107; font-weight: bold; }
        .rating-high { color: #28a745; font-weight: bold; }
        .btn-schedule {
            margin: 5px;
        }
        .evaluation-summary {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .criteria-card {
            border-left: 4px solid #007bff;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="text-center mb-4">
                <i class="fas fa-chalkboard-teacher"></i> 
                Faculty Consultation Management
            </h1>
            
            <div class="text-center mb-3">
                <a href="?page=meetings" class="btn btn-info">
                    <i class="fas fa-calendar-alt"></i> View Scheduled Meetings
                </a>
            </div>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Faculty Evaluation Overview -->
            <div class="card">
                <div class="card-header bg-primary text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar"></i> Faculty Evaluation Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Faculty Name</th>
                                    <th>Total Evaluations</th>
                                    <th>Average Rating</th>
                                    <th>Low Ratings (≤2)</th>
                                    <th>High Ratings (≥4)</th>
                                    <th>Performance Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($faculty_evaluations as $faculty): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($faculty['firstname'] . ' ' . $faculty['lastname']); ?></strong>
                                        </td>
                                        <td><?php echo $faculty['total_evaluations']; ?></td>
                                        <td>
                                            <?php 
                                            $avg = round($faculty['average_rating'], 2);
                                            $class = '';
                                            if ($avg < 3) $class = 'rating-low';
                                            elseif ($avg < 4) $class = 'rating-medium';
                                            else $class = 'rating-high';
                                            ?>
                                            <span class="<?php echo $class; ?>"><?php echo $avg; ?>/5</span>
                                        </td>
                                        <td>
                                            <span class="text-danger"><?php echo $faculty['low_ratings']; ?></span>
                                        </td>
                                        <td>
                                            <span class="text-success"><?php echo $faculty['high_ratings']; ?></span>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($faculty['average_rating'] < 3) {
                                                echo '<span class="badge badge-danger">Needs Improvement</span>';
                                            } elseif ($faculty['average_rating'] < 4) {
                                                echo '<span class="badge badge-warning">Satisfactory</span>';
                                            } else {
                                                echo '<span class="badge badge-success">Excellent</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <a href="?page=consultation&faculty_id=<?php echo $faculty['id']; ?>" 
                                               class="btn btn-sm btn-info btn-schedule">
                                                <i class="fas fa-eye"></i> View Details
                                            </a>
                                            <?php if ($faculty['average_rating'] < 3.5): ?>
                                               
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Faculty Detail View -->
            <?php if ($selected_faculty_id && $faculty_detail): ?>
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-user-tie"></i> 
                            Detailed Evaluation: <?php echo htmlspecialchars($faculty_detail['faculty_info']['firstname'] . ' ' . $faculty_detail['faculty_info']['lastname']); ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="evaluation-summary">
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>Total Evaluations:</strong> <?php echo $faculty_detail['faculty_info']['total_evaluations']; ?>
                                </div>
                                <div class="col-md-3">
                                    <strong>Average Rating:</strong> 
                                    <span class="<?php echo $faculty_detail['faculty_info']['average_rating'] < 3 ? 'rating-low' : ($faculty_detail['faculty_info']['average_rating'] < 4 ? 'rating-medium' : 'rating-high'); ?>">
                                        <?php echo round($faculty_detail['faculty_info']['average_rating'], 2); ?>/5
                                    </span>
                                </div>
                                <div class="col-md-3">
                                    <strong>Lowest Rating:</strong> <?php echo $faculty_detail['faculty_info']['lowest_rating']; ?>/5
                                </div>
                                <div class="col-md-3">
                                    <strong>Highest Rating:</strong> <?php echo $faculty_detail['faculty_info']['highest_rating']; ?>/5
                                </div>
                            </div>
                        </div>

                        <h6>Performance by Criteria:</h6>
                        <?php foreach ($faculty_detail['criteria_ratings'] as $criteria): ?>
                            <div class="card criteria-card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong><?php echo htmlspecialchars($criteria['criteria']); ?></strong>
                                        </div>
                                        <div class="col-md-3">
                                            Average: 
                                            <span class="<?php echo $criteria['avg_rating'] < 3 ? 'rating-low' : ($criteria['avg_rating'] < 4 ? 'rating-medium' : 'rating-high'); ?>">
                                                <?php echo round($criteria['avg_rating'], 2); ?>/5
                                            </span>
                                        </div>
                                        <div class="col-md-3">
                                            Responses: <?php echo $criteria['response_count']; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Individual Student Evaluations -->
                        <h6 class="mt-4">Individual Student Evaluations</h6>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Faculty</th>
                                        <th>Subject</th>
                                        <th>Overall Rating</th>
                                        <th>Satisfaction</th>
                                        <th>Date Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // CHANGED: faculty_list to teachers and column names
                                    $faculty_evaluations_query = $conn->query("SELECT el.*, CONCAT(s.firstname, ' ', s.lastname) as student_name, CONCAT(t.first_name, ' ', t.last_name) as faculty_name, subj.subject as subject_name, CONCAT(c.curriculum, ' ', c.level, ' - ', c.section) as class_name, (SELECT AVG(rate) FROM evaluation_answers WHERE evaluation_id = el.evaluation_id) as avg_rating FROM evaluation_list el INNER JOIN student_list s ON s.id = el.student_id INNER JOIN teachers t ON t.id = el.faculty_id INNER JOIN subject_list subj ON subj.id = el.subject_id INNER JOIN class_list c ON c.id = el.class_id WHERE el.faculty_id = $selected_faculty_id AND el.academic_id = {$_SESSION['academic']['id']} ORDER BY el.date_taken DESC");
                                    if($faculty_evaluations_query->num_rows > 0):
                                        while($eval = $faculty_evaluations_query->fetch_assoc()):
                                            $avg_rating = $eval['avg_rating'] ? number_format($eval['avg_rating'], 2) : 'N/A';
                                            $satisfaction_text = '';
                                            if(!empty($eval['overall_satisfaction'])){
                                                switch($eval['overall_satisfaction']){
                                                    case 1: $satisfaction_text = 'Very Dissatisfied'; break;
                                                    case 2: $satisfaction_text = 'Dissatisfied'; break;
                                                    case 3: $satisfaction_text = 'Neutral'; break;
                                                    case 4: $satisfaction_text = 'Satisfied'; break;
                                                    case 5: $satisfaction_text = 'Very Satisfied'; break;
                                                }
                                            }
                                    ?>
                                    <tr>
                                        <td><?php echo ucwords($eval['student_name']) ?></td>
                                        <td><?php echo ucwords($eval['faculty_name']) ?></td>
                                        <td><?php echo ucwords($eval['subject_name']) ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $avg_rating != 'N/A' && $avg_rating >= 4 ? 'success' : ($avg_rating >= 3 ? 'warning' : 'danger') ?>">
                                                <?php echo $avg_rating ?>/5
                                            </span>
                                        </td>
                                        <td>
                                            <?php if(!empty($satisfaction_text)): ?>
                                                <span class="badge badge-<?php echo $eval['overall_satisfaction'] >= 4 ? 'success' : ($eval['overall_satisfaction'] >= 3 ? 'warning' : 'danger') ?>">
                                                    <?php echo $satisfaction_text ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Not provided</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date("M d, Y", strtotime($eval['date_taken'])) ?></td>
                                        <td>
                                            <button type="button" class="btn btn-default btn-sm btn-flat border-info wave-effect text-info" onclick="viewEvaluation(<?php echo $eval['evaluation_id'] ?>)">
                                                <i class="fas fa-eye"></i> View Details
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No evaluations found for this faculty member.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            <button class="btn btn-warning" onclick="scheduleMeeting(<?php echo $selected_faculty_id; ?>, '<?php echo htmlspecialchars($faculty_detail['faculty_info']['firstname'] . ' ' . $faculty_detail['faculty_info']['lastname']); ?>')">
                                <i class="fas fa-calendar-plus"></i> Schedule Consultation Meeting
                            </button>
                            <a href="?page=consultation" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Overview
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Meeting Scheduling Modal -->
            <div class="modal fade" id="meetingModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-warning text-dark">
                            <h5 class="modal-title">
                                <i class="fas fa-calendar-plus"></i> Schedule Consultation Meeting
                            </h5>
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <form method="POST" action="">
                            <div class="modal-body">
                                <input type="hidden" name="schedule_meeting" value="1">
                                <input type="hidden" name="faculty_id" id="modal_faculty_id">
                                <input type="hidden" name="evaluation_data" id="modal_evaluation_data">
                                
                                <div class="form-group">
                                    <label><strong>Faculty Member:</strong></label>
                                    <input type="text" class="form-control" id="modal_faculty_name" readonly>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Meeting Type:</strong></label>
                                    <select name="meeting_type" class="form-control" required>
                                        <option value="">Select Meeting Type</option>
                                        <option value="performance_review">Performance Review</option>
                                        <option value="improvement_planning">Improvement Planning</option>
                                        <option value="general_consultation">General Consultation</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Meeting Date:</strong></label>
                                    <input type="date" name="meeting_date" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Meeting Time:</strong></label>
                                    <input type="time" name="meeting_time" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Reason for Meeting:</strong></label>
                                    <textarea name="reason" class="form-control" rows="4" required 
                                              placeholder="Please provide the reason for scheduling this consultation meeting..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-calendar-check"></i> Schedule Meeting
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
function scheduleMeeting(facultyId, facultyName) {
    document.getElementById('modal_faculty_id').value = facultyId;
    document.getElementById('modal_faculty_name').value = facultyName;

    // Set default meeting date to tomorrow
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    document.querySelector('input[name="meeting_date"]').value = tomorrow.toISOString().split('T')[0];

    // Set default time to 9:00 AM
    document.querySelector('input[name="meeting_time"]').value = '09:00';

    // Auto-fill reason based on performance
    const reasonText = `Performance consultation meeting scheduled for ${facultyName} based on evaluation results. This meeting will focus on discussing areas for improvement and developing an action plan for enhanced teaching effectiveness.`;
    document.querySelector('textarea[name="reason"]').value = reasonText;

    $('#meetingModal').modal('show');
}

function viewEvaluation(evaluationId) {
    uni_modal("Student Evaluation Details", "<?php echo $_SESSION['login_view_folder'] ?>view_student_evaluation.php?id=" + evaluationId, 'large');
}

// Auto-hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);

<?php if (isset($redirect_to_meetings) && $redirect_to_meetings): ?>
// Redirect to meetings page after successful scheduling
setTimeout(function() {
    window.location.href = '?page=meetings';
}, 2000);
<?php endif; ?>
</script>

</body>
</html>

<?php $conn->close(); ?>