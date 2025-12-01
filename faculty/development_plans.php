<?php include('db_connect.php'); ?>
<div class="col-12">
    <div class="card">
        <div class="card-header">
            
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h5>Development Plans and Goals</h5>
                        </div>
                        <div class="col-md-6 text-right">
                            <button class="btn btn-primary" data-toggle="modal" data-target="#addPlanModal">
                                <i class="fas fa-plus"></i> Create New Plan
                            </button>
                        </div>
                    </div>
                    
                    <!-- Summary Cards -->
                    <div class="row mb-4">
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3><?php
                                        $faculty_id = $_SESSION['login_id'];
                                        $sql = "SELECT COUNT(*) as total FROM development_plans WHERE faculty_id = $faculty_id";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'] ? $row['total'] : 0;
                                    ?></h3>
                                    <p>Total Plans</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-list"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3><?php
                                        $sql = "SELECT COUNT(*) as total FROM development_plans WHERE faculty_id = $faculty_id AND status = 'completed'";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'] ? $row['total'] : 0;
                                    ?></h3>
                                    <p>Completed</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3><?php
                                        $sql = "SELECT COUNT(*) as total FROM development_plans WHERE faculty_id = $faculty_id AND status = 'in_progress'";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'] ? $row['total'] : 0;
                                    ?></h3>
                                    <p>In Progress</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-primary">
                                <div class="inner">
                                    <h3><?php
                                        $sql = "SELECT COUNT(*) as total FROM development_plans WHERE faculty_id = $faculty_id AND status = 'planned'";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'] ? $row['total'] : 0;
                                    ?></h3>
                                    <p>Planned</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-calendar"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Development Plans Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="plansTable">
                            <thead>
                                <tr>
                                    <th>Plan Title</th>
                                    <th>Category</th>
                                    <th>Priority</th>
                                    <th>Target Date</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT * FROM development_plans WHERE faculty_id = $faculty_id ORDER BY priority DESC, target_date ASC";
                                $result = $conn->query($sql);
                                
                                if($result && $result->num_rows > 0):
                                    while($row = $result->fetch_assoc()):
                                        $status_class = '';
                                        switch($row['status']) {
                                            case 'completed': $status_class = 'badge badge-success'; break;
                                            case 'in_progress': $status_class = 'badge badge-warning'; break;
                                            case 'planned': $status_class = 'badge badge-info'; break;
                                        }
                                        
                                        $priority_class = '';
                                        switch($row['priority']) {
                                            case 'high': $priority_class = 'badge badge-danger'; break;
                                            case 'medium': $priority_class = 'badge badge-warning'; break;
                                            case 'low': $priority_class = 'badge badge-info'; break;
                                        }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['plan_title']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($row['description'], 0, 50)) . (strlen($row['description']) > 50 ? '...' : ''); ?></small>
                                    </td>
                                    <td><?php echo ucwords(str_replace('_', ' ', $row['category'])); ?></td>
                                    <td><span class="<?php echo $priority_class; ?>"><?php echo ucfirst($row['priority']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($row['target_date'])); ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="progress flex-grow-1" style="height: 20px;">
                                                <div class="progress-bar" role="progressbar" style="width: <?php echo $row['progress']; ?>%" 
                                                     aria-valuenow="<?php echo $row['progress']; ?>" aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo $row['progress']; ?>%
                                                </div>
                                            </div>
                                            <button class="btn btn-sm btn-success ml-2" onclick="updateProgress(<?php echo $row['id']; ?>)"
                                                    data-toggle="tooltip" title="Update Progress">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?></span></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="editPlan(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deletePlan(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        <i class="fas fa-info-circle fa-2x mb-2"></i><br>
                                        No development plans found. Create your first plan to get started!
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Plan Modal -->
<div class="modal fade" id="addPlanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Development Plan</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="addPlanForm">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Plan Title *</label>
                                <input type="text" class="form-control" name="plan_title" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category *</label>
                                <select class="form-control" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="teaching_methods">Teaching Methods</option>
                                    <option value="student_engagement">Student Engagement</option>
                                    <option value="assessment_techniques">Assessment Techniques</option>
                                    <option value="technology_integration">Technology Integration</option>
                                    <option value="classroom_management">Classroom Management</option>
                                    <option value="subject_knowledge">Subject Knowledge</option>
                                    <option value="communication_skills">Communication Skills</option>
                                    <option value="professional_development">Professional Development</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Priority Level *</label>
                                <select class="form-control" name="priority" required>
                                    <option value="">Select Priority</option>
                                    <option value="high">High</option>
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Target Date *</label>
                                <input type="date" class="form-control" name="target_date" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Describe your development goal and how you plan to achieve it..." required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Action Steps</label>
                                <textarea class="form-control" name="action_steps" rows="3" placeholder="List the specific steps you will take to achieve this goal..."></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Success Criteria</label>
                                <textarea class="form-control" name="success_criteria" rows="3" placeholder="How will you measure success? What will indicate improvement?"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Related to Evaluation Feedback?</label>
                                <select class="form-control" name="evaluation_related">
                                    <option value="0">No</option>
                                    <option value="1">Yes</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Related to Consultation?</label>
                                <select class="form-control" name="consultation_related">
                                    <option value="0">No</option>
                                    <option value="1">Yes</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Plan Modal -->
<div class="modal fade" id="editPlanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Development Plan</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="editPlanForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>Plan Title *</label>
                                <input type="text" class="form-control" name="plan_title" id="edit_plan_title" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Category *</label>
                                <select class="form-control" name="category" id="edit_category" required>
                                    <option value="teaching_methods">Teaching Methods</option>
                                    <option value="student_engagement">Student Engagement</option>
                                    <option value="assessment_techniques">Assessment Techniques</option>
                                    <option value="technology_integration">Technology Integration</option>
                                    <option value="classroom_management">Classroom Management</option>
                                    <option value="subject_knowledge">Subject Knowledge</option>
                                    <option value="communication_skills">Communication Skills</option>
                                    <option value="professional_development">Professional Development</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Priority Level *</label>
                                <select class="form-control" name="priority" id="edit_priority" required>
                                    <option value="high">High</option>
                                    <option value="medium">Medium</option>
                                    <option value="low">Low</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Target Date *</label>
                                <input type="date" class="form-control" name="target_date" id="edit_target_date" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3" required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Action Steps</label>
                                <textarea class="form-control" name="action_steps" id="edit_action_steps" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Success Criteria</label>
                                <textarea class="form-control" name="success_criteria" id="edit_success_criteria" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Status</label>
                                <select class="form-control" name="status" id="edit_status">
                                    <option value="planned">Planned</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Progress (%)</label>
                                <input type="number" class="form-control" name="progress" id="edit_progress" min="0" max="100" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Progress Update Modal -->
<div class="modal fade" id="progressModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Progress</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="progressForm">
                <input type="hidden" name="id" id="progress_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Current Progress (%)</label>
                        <input type="number" class="form-control" name="progress" id="progress_value" min="0" max="100" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select class="form-control" name="status" id="progress_status">
                            <option value="planned">Planned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Progress Notes</label>
                        <textarea class="form-control" name="progress_notes" id="progress_notes" rows="3" placeholder="Describe what you've accomplished and any challenges faced..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Progress</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#plansTable').DataTable({
        "responsive": true,
        "autoWidth": false,
        "order": [[3, "asc"]], // Sort by target date ascending
        "pageLength": 25
    });
    
    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();
});

$('#addPlanForm').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'ajax.php?action=add_development_plan',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(resp) {
            if(resp == 1) {
                alert('Development plan created successfully!');
                location.reload();
            } else {
                alert('Error creating development plan.');
            }
        }
    });
});

function editPlan(planId) {
    $.ajax({
        url: 'ajax.php?action=get_development_plan',
        method: 'POST',
        data: {plan_id: planId},
        success: function(resp) {
            const data = JSON.parse(resp);
            $('#edit_id').val(data.id);
            $('#edit_plan_title').val(data.plan_title);
            $('#edit_category').val(data.category);
            $('#edit_priority').val(data.priority);
            $('#edit_target_date').val(data.target_date);
            $('#edit_description').val(data.description);
            $('#edit_action_steps').val(data.action_steps);
            $('#edit_success_criteria').val(data.success_criteria);
            $('#edit_status').val(data.status);
            $('#edit_progress').val(data.progress);
            
            $('#editPlanModal').modal('show');
        }
    });
}

$('#editPlanForm').on('submit', function(e){
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'ajax.php?action=update_development_plan',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(resp){
            if(resp == 1){
                alert('Development plan updated successfully!');
                location.reload();
            }else{
                alert('Error updating development plan.');
            }
        }
    });
});

function updateProgress(planId) {
    $.ajax({
        url: 'ajax.php?action=get_development_plan',
        method: 'POST',
        data: {plan_id: planId},
        success: function(resp) {
            const data = JSON.parse(resp);
            $('#progress_id').val(data.id);
            $('#progress_value').val(data.progress);
            $('#progress_status').val(data.status);
            $('#progressModal').modal('show');
        }
    });
}

$('#progressForm').on('submit', function(e){
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'ajax.php?action=update_plan_progress',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(resp){
            if(resp == 1){
                alert('Progress updated successfully!');
                location.reload();
            }else{
                alert('Error updating progress.');
            }
        }
    });
});

function deletePlan(planId) {
    if(confirm('Are you sure you want to delete this development plan?')) {
        $.ajax({
            url: 'ajax.php?action=delete_development_plan',
            method: 'POST',
            data: {plan_id: planId},
            success: function(resp) {
                if(resp == 1) {
                    alert('Development plan deleted successfully!');
                    location.reload();
                } else {
                    alert('Error deleting development plan.');
                }
            }
        });
    }
}
</script>