<?php 
include '../db_connect.php';
session_start();
if(!isset($_SESSION['login_id'])){
    echo "<script>alert('Session expired. Please login again.'); window.location.href='../login.php';</script>";
    exit;
}
if(isset($_GET['id'])){
	$evaluation_id = $_GET['id'];
	$qry = $conn->query("SELECT el.*, 
		CONCAT(s.firstname, ' ', s.lastname) as student_name,
		CONCAT(f.first_name, ' ', f.last_name) as faculty_name,
		subj.subject as subject_name,
		CONCAT(c.curriculum, ' ', c.level, ' - ', c.section) as class_name
		FROM evaluation_list el 
		INNER JOIN student_list s ON s.id = el.student_id 
		INNER JOIN teachers f ON f.id = el.faculty_id 
		INNER JOIN subject_list subj ON subj.id = el.subject_id 
		INNER JOIN class_list c ON c.id = el.class_id 
		WHERE el.evaluation_id = $evaluation_id");
	
	if(!$qry){
		echo "<div class='alert alert-danger'>Database error: " . $conn->error . "</div>";
		exit;
	}
	
	$qry = $qry->fetch_assoc();
	
	if(!$qry){
		echo "<div class='alert alert-warning'>No evaluation data found for ID: $evaluation_id</div>";
		exit;
	}
	
	foreach($qry as $k => $v){
		$$k = $v;
	}
	
	$answers = $conn->query("
    SELECT c.criteria, q.question, ea.rate
    FROM evaluation_answers ea
    LEFT JOIN question_list q ON q.id = ea.question_id
    LEFT JOIN criteria_list c ON c.id = q.criteria_id
    WHERE ea.evaluation_id = $evaluation_id
    ORDER BY c.order_by, q.order_by");

	
	if(!$answers){
		echo "<div class='alert alert-danger'>Error loading evaluation answers: " . $conn->error . "</div>";
		exit;
	}
}
?>
<div class="container-fluid">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><i class="fas fa-eye"></i> Student Evaluation Details</h4>
            </div>
            <div class="card-body">
                <?php if(isset($evaluation_id)): ?>
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="text-primary"><i class="fas fa-info-circle"></i> <a href="#" style="color:#3498db; text-decoration:none;">Evaluation Information</a></h5>
                        <dl>
                            <dt><b class="border-bottom border-primary">Student Name</b></dt>
                            <dd><?php echo $student_name ?></dd>
                        </dl>
                        <dl>
                            <dt><b>Faculty Member</b></dt>
                            <dd><?php echo ucwords($faculty_name) ?></dd>
                        </dl>
                        <dl>
                            <dt><b>Subject</b></dt>
                            <dd><?php echo ucwords($subject_name) ?></dd>
                        </dl>
                        <dl>
                            <dt><b>Class</b></dt>
                            <dd><?php echo ucwords($class_name) ?></dd>
                        </dl>
                        <dl>
                            <dt><b>Date Evaluated</b></dt>
                            <dd><?php echo date("F d, Y", strtotime($date_taken)) ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h5 class="text-success"><i class="fas fa-chart-bar"></i> <a href="#" style="color:#27ae60; text-decoration:none;">Overall Feedback</a></h5>
                        <dl>
                            <dt><b>Overall Satisfaction</b></dt>
                            <dd>
                                <?php 
                                if(!empty($overall_satisfaction)){
                                    $satisfaction_text = '';
                                    switch($overall_satisfaction){
                                        case 1: $satisfaction_text = 'Very Dissatisfied'; break;
                                        case 2: $satisfaction_text = 'Dissatisfied'; break;
                                        case 3: $satisfaction_text = 'Neutral'; break;
                                        case 4: $satisfaction_text = 'Satisfied'; break;
                                        case 5: $satisfaction_text = 'Very Satisfied'; break;
                                    }
                                    echo $satisfaction_text . ' (' . $overall_satisfaction . '/5)';
                                } else {
                                    echo '<span class="text-muted">Not provided</span>';
                                }
                                ?>
                            </dd>
                        </dl>
                        <dl>
                            <dt><b>Would Recommend</b></dt>
                            <dd>
                                <?php 
                                if(!empty($recommend)){
                                    echo ucfirst($recommend);
                                } else {
                                    echo '<span class="text-muted">Not provided</span>';
                                }
                                ?>
                            </dd>
                        </dl>
                    </div>
                </div>
                
                <hr>
                
                <!-- Detailed Ratings -->
                <div class="row">
                    <div class="col-md-12">
                        <h5 class="text-info"><i class="fas fa-star"></i> Detailed Ratings</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="bg-gradient-info">
                                    <tr>
                                        <th>Question</th>
                                        <th width="15%" class="text-center">Rating</th>
                                        <th width="15%" class="text-center">Score</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_rating = 0;
                                    $total_questions = 0;
                                    while($answer = $answers->fetch_assoc()):
                                        $total_rating += $answer['rate'];
                                        $total_questions++;
                                    ?>
                                    <tr>
                                        <td><?php echo $answer['question'] ?></td>
                                        <td class="text-center">
                                            <?php 
                                            $rating_text = '';
                                            switch($answer['rate']){
                                                case 1: $rating_text = 'Strongly Disagree'; break;
                                                case 2: $rating_text = 'Disagree'; break;
                                                case 3: $rating_text = 'Uncertain'; break;
                                                case 4: $rating_text = 'Agree'; break;
                                                case 5: $rating_text = 'Strongly Agree'; break;
                                            }
                                            echo $rating_text;
                                            ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-<?php echo $answer['rate'] >= 4 ? 'success' : ($answer['rate'] >= 3 ? 'warning' : 'danger') ?>">
                                                <?php echo $answer['rate'] ?>/5
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <tr class="bg-light">
                                        <td><strong>Overall Average</strong></td>
                                        <td></td>
                                        <td class="text-center">
                                            <strong class="text-primary">
                                                <?php echo $total_questions > 0 ? number_format($total_rating / $total_questions, 2) : '0.00' ?>/5
                                            </strong>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
<hr>

<!-- Qualitative Feedback -->
<div class="row">
    <div class="col-md-12">
        <h5 class="text-warning"><i class="fas fa-comments"></i> Qualitative Feedback</h5>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card shadow-sm rounded-3 border-0" style="background: #f9fafb;">
                    <div class="card-header bg-light d-flex align-items-center gap-2" style="border-bottom: 1px solid #e0e7ff;">
                        <i class="fas fa-thumbs-up text-muted"></i>
                        <span class="fw-semibold text-muted">Strengths</span>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?php if(!empty($strengths)) echo nl2br(htmlspecialchars($strengths)); else echo 'No strengths mentioned'; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm rounded-3 border-0" style="background: #f9fafb;">
                    <div class="card-header bg-light d-flex align-items-center gap-2" style="border-bottom: 1px solid #e0e7ff;">
                        <i class="fas fa-tools text-muted"></i>
                        <span class="fw-semibold text-muted">Areas for Improvement</span>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?php if(!empty($improvements)) echo nl2br(htmlspecialchars($improvements)); else echo 'No improvements suggested'; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-12">
                <div class="card shadow-sm rounded-3 border-0 mt-3" style="background: #f9fafb;">
                    <div class="card-header bg-light d-flex align-items-center gap-2" style="border-bottom: 1px solid #e0e7ff;">
                        <i class="fas fa-comment text-muted"></i>
                        <span class="fw-semibold text-muted">Additional Comments</span>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?php if(!empty($comments)) echo nl2br(htmlspecialchars($comments)); else echo 'No additional comments provided'; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
                
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> No evaluation data found.
                </div>
                <?php endif; ?>
            </div>
            <div class="mt-3">
    <button onclick="closeEvaluation()" class="btn btn-secondary">Close</button>
</div>

<script>
function closeEvaluation() {
    // Try to close modal first
    if (typeof window.parent.$ !== 'undefined' && window.parent.$('.modal').length) {
        window.parent.$('.modal').modal('hide');
    } 
    // If modal close fails, redirect to evaluations page
    else {
        window.location.href = 'index.php?page=student_evaluations';
    }
}
</script>
        </div>
    </div>
</div>
<style>
	/* Hide modal footer (Save/Cancel buttons) for view-only evaluation page */
	#uni_modal .modal-footer {
		display: none !important;
	}
</style>
</body>
</html>