<?php
// evaluation_results.php - UPDATED WITH SIMPLE DELETE (LIKE CONSULTATIONS)
include __DIR__ . '/../db_connect.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['login_id'])){
    die("Please login to view this page.");
}

$user_id = $_SESSION['login_id'];
$academic_id = $_SESSION['academic']['id'] ?? $_SESSION['academic_id'] ?? 1;

// Handle delete evaluation (SIMPLE POST LIKE CONSULTATIONS)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_evaluation'])) {
    $evaluation_id = $_POST['evaluation_id'];
    
    // First get evaluation details for confirmation message
    $get_sql = "SELECT el.evaluation_id, s.code, s.subject 
                FROM evaluation_list el 
                INNER JOIN subject_list s ON el.subject_id = s.id 
                WHERE el.evaluation_id = ?";
    $get_stmt = $conn->prepare($get_sql);
    $get_stmt->bind_param("i", $evaluation_id);
    $get_stmt->execute();
    $eval_data = $get_stmt->get_result()->fetch_assoc();
    $get_stmt->close();
    
    // Delete evaluation answers first (foreign key constraint)
    $delete_answers_sql = "DELETE FROM evaluation_answers WHERE evaluation_id = ?";
    $delete_answers_stmt = $conn->prepare($delete_answers_sql);
    $delete_answers_stmt->bind_param("i", $evaluation_id);
    $delete_answers_stmt->execute();
    $delete_answers_stmt->close();
    
    // Then delete the evaluation record
    $delete_sql = "DELETE FROM evaluation_list WHERE evaluation_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $evaluation_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success'] = "Evaluation deleted successfully!";
        $_SESSION['deleted_evaluation'] = [
            'code' => $eval_data['code'],
            'subject' => $eval_data['subject']
        ];
    } else {
        $_SESSION['error'] = "Error deleting evaluation: " . $delete_stmt->error;
    }
    $delete_stmt->close();
}

// Check for session messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
$deleted_evaluation = $_SESSION['deleted_evaluation'] ?? null;

// Clear session messages after displaying
unset($_SESSION['success'], $_SESSION['error'], $_SESSION['deleted_evaluation']);

// 🎯 BULLETPROOF TEACHER FINDING
$faculty = $conn->query("SELECT * FROM faculty_list WHERE id = $user_id")->fetch_assoc();

if(!$faculty) {
    die("<div class='alert alert-danger'>
        <h4>❌ Faculty Account Error</h4>
        <p>Please contact administrator. Your account is missing from faculty records.</p>
        <p>User ID: $user_id</p>
    </div>");
}

// 🎯 AUTOMATIC FIX: Use ALL Teacher IDs with similar names
$all_teacher_ids = [];

// Find ALL teacher records with the same name
$find_teachers = $conn->query("
    SELECT id, first_name, last_name 
    FROM teachers 
    WHERE first_name LIKE '%{$faculty['firstname']}%' 
    AND last_name LIKE '%{$faculty['lastname']}%'
");

while($teacher = $find_teachers->fetch_assoc()) {
    $all_teacher_ids[] = $teacher['id'];
}

// If nothing found, use faculty ID
if(empty($all_teacher_ids)) {
    $all_teacher_ids[] = $user_id;
}

// 🎯 AUTOMATIC FIX: Find other teachers with similar names that have evaluations
$auto_fix_query = $conn->query("
    SELECT DISTINCT t.id 
    FROM teachers t
    INNER JOIN evaluation_list el ON t.id = el.faculty_id
    WHERE (
        t.first_name LIKE '%{$faculty['firstname']}%' 
        OR t.last_name LIKE '%{$faculty['lastname']}%'
    )
    AND t.id NOT IN (" . (empty($all_teacher_ids) ? '0' : implode(',', $all_teacher_ids)) . ")
");

$added_ids = [];
while($row = $auto_fix_query->fetch_assoc()) {
    if(!in_array($row['id'], $all_teacher_ids)) {
        $all_teacher_ids[] = $row['id'];
        $added_ids[] = $row['id'];
    }
}

// Now use ALL IDs
$teacher_ids_str = implode(',', $all_teacher_ids);
$primary_teacher_name = $faculty['firstname'] . ' ' . $faculty['lastname'];
?>

<div class="col-12">
    <div class="card">
        <div class="card-header">
           <h3 class="card-title">
                <i class="fas fa-chart-bar"></i> My Evaluation Results - <?php echo $primary_teacher_name; ?>
            </h3>
        </div>
        <div class="card-body">
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-dismissible fade show auto-hide" role="alert" data-delay="1000">
                    <i class='fas fa-check-circle'></i> <?php echo $success; ?>
                    <?php if ($deleted_evaluation): ?>
                        <br><small>Deleted evaluation for: <?php echo $deleted_evaluation['code'] . ' - ' . $deleted_evaluation['subject']; ?></small>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show auto-hide" role="alert" data-delay="3000">
                    <i class='fas fa-exclamation-triangle'></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3>
                                <?php
                                $sql = "SELECT COUNT(DISTINCT el.student_id) as total 
                                        FROM evaluation_list el
                                        WHERE el.faculty_id IN ($teacher_ids_str) AND el.academic_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $academic_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo ($result && $row = $result->fetch_assoc()) ? $row['total'] : '0';
                                ?>
                            </h3>
                            <p>Total Students Evaluated</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
           
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3>
                                <?php
                                $sql = "SELECT ROUND(AVG(ea.rate), 2) as avg_rating 
                                        FROM evaluation_answers ea
                                        INNER JOIN evaluation_list el ON ea.evaluation_id = el.evaluation_id
                                        WHERE el.faculty_id IN ($teacher_ids_str) AND el.academic_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $academic_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo ($result && $row = $result->fetch_assoc()) ? $row['avg_rating'] : '0.00';
                                ?>
                            </h3>
                            <p>Average Rating</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3>
                                <?php
                                $sql = "SELECT COUNT(*) as high_ratings 
                                        FROM (
                                            SELECT el.evaluation_id, AVG(ea.rate) as avg_rating 
                                            FROM evaluation_answers ea
                                            INNER JOIN evaluation_list el ON ea.evaluation_id = el.evaluation_id
                                            WHERE el.faculty_id IN ($teacher_ids_str) AND el.academic_id = ?
                                            GROUP BY el.evaluation_id
                                            HAVING avg_rating >= 4.0
                                        ) as ratings";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $academic_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo ($result && $row = $result->fetch_assoc()) ? $row['high_ratings'] : '0';
                                ?>
                            </h3>
                            <p>High Ratings (≥4.0)</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-thumbs-up"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3>
                                <?php
                                $sql = "SELECT COUNT(*) as low_ratings 
                                        FROM (
                                            SELECT el.evaluation_id, AVG(ea.rate) as avg_rating 
                                            FROM evaluation_answers ea
                                            INNER JOIN evaluation_list el ON ea.evaluation_id = el.evaluation_id
                                            WHERE el.faculty_id IN ($teacher_ids_str) AND el.academic_id = ?
                                            GROUP BY el.evaluation_id
                                            HAVING avg_rating < 3.0
                                        ) as ratings";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $academic_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                echo ($result && $row = $result->fetch_assoc()) ? $row['low_ratings'] : '0';
                                ?>
                            </h3>
                            <p>Low Ratings (<3.0)</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Evaluations -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title"><i class="fas fa-list"></i> Recent Student Evaluations</h5>
                </div>
                <div class="card-body">
                    <?php
                    $sql = "SELECT el.evaluation_id, el.date_taken, el.student_id, s.subject, s.code,
                           (SELECT ROUND(AVG(rate), 2) FROM evaluation_answers WHERE evaluation_id = el.evaluation_id) as overall_rating
                           FROM evaluation_list el
                           INNER JOIN subject_list s ON el.subject_id = s.id
                           WHERE el.faculty_id IN ($teacher_ids_str) AND el.academic_id = ?
                           ORDER BY el.date_taken DESC 
                           LIMIT 10";
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $academic_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if($result && $result->num_rows > 0):
                    ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Overall Rating</th>
                                    <th>Date Evaluated</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): 
                                    $rating = $row['overall_rating'] ?? 0;
                                    $rating_class = 'secondary';
                                    if($rating >= 4.0) $rating_class = 'success';
                                    elseif($rating >= 3.0) $rating_class = 'warning';
                                    elseif($rating > 0) $rating_class = 'danger';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $row['code']; ?></strong><br>
                                        <small class="text-muted"><?php echo $row['subject']; ?></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $rating_class; ?>">
                                            <?php echo number_format($rating, 2); ?>/5.00
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['date_taken'])); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary view-details" 
                                                    data-id="<?php echo $row['evaluation_id']; ?>">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger delete-evaluation" 
                                                    onclick="deleteEvaluation(<?php echo $row['evaluation_id']; ?>, '<?php echo $row['code']; ?>')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Evaluations Yet</h5>
                        <p class="text-muted">Student evaluation results will appear here once they complete their evaluations.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Consultation Meeting Button -->
            <div class="text-center mt-4">
                <button class="btn btn-primary btn-lg see-consultation" style="padding: 10px 30px;">
                    <i class="fas fa-handshake mr-2"></i> See Consultation Meeting
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function deleteEvaluation(evaluationId, subjectCode) {
    if (confirm('Are you sure you want to delete the evaluation for ' + subjectCode + '? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        form.innerHTML = `
            <input type="hidden" name="delete_evaluation" value="1">
            <input type="hidden" name="evaluation_id" value="${evaluationId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

$(document).ready(function(){
    $('.auto-hide').each(function() {
        var delay = $(this).data('delay') || 1000;
        var alert = $(this);
        setTimeout(function() {
            alert.fadeTo(500, 0).slideUp(500, function(){
                alert.remove();
            });
        }, delay);
    });

    $('.view-details').click(function(){
        var evalId = $(this).data('id');
        uni_modal("Evaluation Details", "faculty/view_evaluation_details.php?id=" + evalId, 'large');
    });

    $('.see-consultation').click(function(){
        window.location.href = 'index.php?page=consultations';
    });
});
</script>