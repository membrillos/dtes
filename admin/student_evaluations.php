<?php include'db_connect.php' ?>
<div class="col-lg-12">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Student Evaluations</h3>
            <div class="card-tools">
                <button class="btn btn-sm btn-default btn-flat border-primary" onclick="location.reload()">
                    <i class="fa fa-refresh"></i> Refresh
                </button>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover table-bordered" id="list">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Student Name</th>
                        <th>Faculty Member</th>
                        <th>Subject</th>
                        <th>Class</th>
                        <th width="15%">Overall Rating</th>
                        <th width="15%">Satisfaction</th>
                        <th>Date Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    $qry = $conn->query("SELECT el.*, 
                        CONCAT(s.firstname, ' ', s.lastname) as student_name,
                        CONCAT(t.first_name, ' ', t.last_name) as faculty_name,
                        subj.subject as subject_name,
                        CONCAT(c.curriculum, ' ', c.level, ' - ', c.section) as class_name,
                        (SELECT AVG(rate) FROM evaluation_answers WHERE evaluation_id = el.evaluation_id) as avg_rating
                        FROM evaluation_list el 
                        INNER JOIN student_list s ON s.id = el.student_id 
                        INNER JOIN teachers t ON t.id = el.faculty_id 
                        INNER JOIN subject_list subj ON subj.id = el.subject_id 
                        INNER JOIN class_list c ON c.id = el.class_id 
                        WHERE el.academic_id = {$_SESSION['academic']['id']}
                        ORDER BY el.date_taken DESC");
                    while($row= $qry->fetch_assoc()):
                        $avg_rating = $row['avg_rating'] ? number_format($row['avg_rating'], 2) : 'N/A';
                        $satisfaction_text = '';
                        if(!empty($row['overall_satisfaction'])){
                            switch($row['overall_satisfaction']){
                                case 1: $satisfaction_text = 'Very Dissatisfied'; break;
                                case 2: $satisfaction_text = 'Dissatisfied'; break;
                                case 3: $satisfaction_text = 'Neutral'; break;
                                case 4: $satisfaction_text = 'Satisfied'; break;
                                case 5: $satisfaction_text = 'Very Satisfied'; break;
                            }
                        }
                    ?>
                    <tr>
                        <th class="text-center"><?php echo $i++ ?></th>
                        <td><b><?php echo ucwords($row['student_name']) ?></b></td>
                        <td><b><?php echo ucwords($row['faculty_name']) ?></b></td>
                        <td><b><?php echo ucwords($row['subject_name']) ?></b></td>
                        <td><b><?php echo ucwords($row['class_name']) ?></b></td>
                        <td class="text-center">
                            <span class="badge badge-<?php echo $avg_rating != 'N/A' && $avg_rating >= 4 ? 'success' : ($avg_rating >= 3 ? 'warning' : 'danger') ?>">
                                <?php echo $avg_rating ?>/5
                            </span>
                        </td>
                        <td class="text-center">
                            <?php if(!empty($satisfaction_text)): ?>
                                <span class="badge badge-<?php echo $row['overall_satisfaction'] >= 4 ? 'success' : ($row['overall_satisfaction'] >= 3 ? 'warning' : 'danger') ?>">
                                    <?php echo $satisfaction_text ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">Not provided</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php echo date("M d, Y", strtotime($row['date_taken'])) ?>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-default btn-sm btn-flat border-info wave-effect text-info dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
                                Action
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item view_student_evaluation" href="javascript:void(0)" data-id="<?php echo $row['evaluation_id'] ?>">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item delete_student_evaluation" href="javascript:void(0)" data-id="<?php echo $row['evaluation_id'] ?>">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </div>
                        </td>
                    </tr>  
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .card { border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .table th { background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%); color: white; border: none; }
    .badge { font-size: 0.8em; padding: 0.4em 0.6em; }
</style>

<script>
$(document).ready(function(){
    $('#list').dataTable({ "order": [[7,"desc"]], "pageLength": 25 });

    // View button
    $('.view_student_evaluation').click(function(){
        uni_modal("Student Evaluation Details","<?php echo $_SESSION['login_view_folder'] ?>view_student_evaluation.php?id="+$(this).attr('data-id'),'large')
    });

    // Delete button (without page reload)
    $('.delete_student_evaluation').click(function(){
        var tr = $(this).closest('tr'); // row to remove
        if(confirm("Are you sure to delete this student evaluation?")){
            var id = $(this).attr('data-id');
            $.ajax({
                url: 'ajax.php?action=delete_student_evaluation',
                method: 'POST',
                data: {id: id},
                success: function(resp){
                    resp = resp.trim();
                    if(resp == "1"){
                        alert("Deleted successfully!");
                        tr.fadeOut(500, function(){ $(this).remove(); });
                    } else {
                        alert("Error deleting evaluation. Server says: " + resp);
                    }
                },
                error: function(xhr){
                    alert("AJAX error: " + xhr.responseText);
                }
            });
        }
    });
});
</script>
