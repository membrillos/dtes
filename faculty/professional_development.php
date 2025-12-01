<?php include('db_connect.php'); ?>
<div class="col-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-graduation-cap"></i> Professional Development Tracking
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h5>My Training Records</h5>
                        </div>
                        <div class="col-md-6 text-right">
                            <button class="btn btn-primary" data-toggle="modal" data-target="#addTrainingModal">
                                <i class="fas fa-plus"></i> Add Training Record
                            </button>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Training Title</th>
                                    <th>Date</th>
                                    <th>Duration</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Certificate</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $faculty_id = $_SESSION['login_id'];
                                $sql = "SELECT * FROM professional_development 
                                        WHERE faculty_id = $faculty_id 
                                        ORDER BY training_date DESC";
                                $result = $conn->query($sql);
                                
                                if($result->num_rows > 0):
                                    while($row = $result->fetch_assoc()):
                                        $status_class = '';
                                        switch($row['status']) {
                                            case 'completed': $status_class = 'badge badge-success'; break;
                                            case 'in_progress': $status_class = 'badge badge-warning'; break;
                                            case 'planned': $status_class = 'badge badge-info'; break;
                                        }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['training_title']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['training_date'])); ?></td>
                                    <td><?php echo $row['duration_hours']; ?> hours</td>
                                    <td><?php echo ucwords(str_replace('_', ' ', $row['training_type'])); ?></td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?></span></td>
                                    <td>
                                        <?php if($row['certificate_file']): ?>
                                            <a href="uploads/certificates/<?php echo $row['certificate_file']; ?>" target="_blank" class="btn btn-sm btn-info">
                                                <i class="fas fa-download"></i> View
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">No certificate</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="editTraining(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteTraining(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="7" class="text-center">No training records found.</td>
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

<!-- Add Training Modal -->
<div class="modal fade" id="addTrainingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Training Record</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="addTrainingForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Training Title</label>
                        <input type="text" class="form-control" name="training_title" required>
                    </div>
                    <div class="form-group">
                        <label>Training Date</label>
                        <input type="date" class="form-control" name="training_date" required>
                    </div>
                    <div class="form-group">
                        <label>Duration (Hours)</label>
                        <input type="number" class="form-control" name="duration_hours" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Training Type</label>
                        <select class="form-control" name="training_type" required>
                            <option value="">Select Type</option>
                            <option value="workshop">Workshop</option>
                            <option value="seminar">Seminar</option>
                            <option value="conference">Conference</option>
                            <option value="online_course">Online Course</option>
                            <option value="certification">Certification</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select class="form-control" name="status" required>
                            <option value="completed">Completed</option>
                            <option value="in_progress">In Progress</option>
                            <option value="planned">Planned</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Certificate File (PDF, JPG, PNG)</label>
                        <input type="file" class="form-control" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">Optional: Upload training certificate</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Training</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Training Modal -->
<div class="modal fade" id="editTrainingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Training Record</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="editTrainingForm" enctype="multipart/form-data">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Training Title</label>
                        <input type="text" class="form-control" name="training_title" id="edit_training_title" required>
                    </div>
                    <div class="form-group">
                        <label>Training Date</label>
                        <input type="date" class="form-control" name="training_date" id="edit_training_date" required>
                    </div>
                    <div class="form-group">
                        <label>Duration (Hours)</label>
                        <input type="number" class="form-control" name="duration_hours" id="edit_duration_hours" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Training Type</label>
                        <select class="form-control" name="training_type" id="edit_training_type" required>
                            <option value="workshop">Workshop</option>
                            <option value="seminar">Seminar</option>
                            <option value="conference">Conference</option>
                            <option value="online_course">Online Course</option>
                            <option value="certification">Certification</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select class="form-control" name="status" id="edit_status" required>
                            <option value="completed">Completed</option>
                            <option value="in_progress">In Progress</option>
                            <option value="planned">Planned</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Certificate File (PDF, JPG, PNG)</label>
                        <input type="file" class="form-control" name="certificate_file" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">Optional: Upload new certificate file</small>
                        <div id="current_certificate" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Training</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$('#addTrainingForm').on('submit', function(e) {
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'ajax.php?action=add_training',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(resp) {
            if(resp == 1) {
                alert('Training record added successfully!');
                location.reload();
            } else {
                alert('Error adding training record.');
            }
        }
    });
});

function editTraining(trainingId) {
    $.ajax({
        url: 'ajax.php?action=get_training',
        method: 'POST',
        data: {training_id: trainingId},
        success: function(resp) {
            const data = JSON.parse(resp);
            $('#edit_id').val(data.id);
            $('#edit_training_title').val(data.training_title);
            $('#edit_training_date').val(data.training_date);
            $('#edit_duration_hours').val(data.duration_hours);
            $('#edit_training_type').val(data.training_type);
            $('#edit_status').val(data.status);
            $('#edit_description').val(data.description);
            
            // Show current certificate if exists
            if(data.certificate_file) {
                $('#current_certificate').html('<small class="text-info">Current: <a href="uploads/certificates/' + data.certificate_file + '" target="_blank">' + data.certificate_file + '</a></small>');
            } else {
                $('#current_certificate').html('<small class="text-muted">No certificate uploaded</small>');
            }
            
            $('#editTrainingModal').modal('show');
        }
    });
}

$('#editTrainingForm').on('submit', function(e){
    e.preventDefault();
    var formData = new FormData(this);
    $.ajax({
        url: 'ajax.php?action=update_training',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(resp){
            if(resp == 1){
                alert('Training record updated successfully!');
                location.reload();
            }else{
                alert('Error updating training record.');
            }
        }
    });
});

function deleteTraining(trainingId) {
    if(confirm('Are you sure you want to delete this training record?')) {
        $.ajax({
            url: 'ajax.php?action=delete_training',
            method: 'POST',
            data: {training_id: trainingId},
            success: function(resp) {
                if(resp == 1) {
                    alert('Training record deleted successfully!');
                    location.reload();
                } else {
                    alert('Error deleting training record.');
                }
            }
        });
    }
}
</script>
