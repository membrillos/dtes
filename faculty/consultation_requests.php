<?php include('db_connect.php'); ?>
<div class="col-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-handshake"></i> Consultation Requests from Admin
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <div class="row mb-3">
                        <div class="col-md-6">
                        </div>
                        <div class="col-md-6 text-right">
                            <button class="btn btn-success" onclick="exportRequests()">
                                <i class="fas fa-download"></i> Export Data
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
                                        $sql = "SELECT COUNT(*) as total FROM consultation_request WHERE faculty_id = $faculty_id";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'];
                                    ?></h3>
                                    <p>Total Requests</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-list"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3><?php
                                        $sql = "SELECT COUNT(*) as total FROM consultation WHERE faculty_id = $faculty_id AND status = 'scheduled'";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'];
                                    ?></h3>
                                    <p>Pending Confirmation</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3><?php
                                        $sql = "SELECT COUNT(*) as total FROM consultation WHERE faculty_id = $faculty_id AND status = 'confirmed'";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'];
                                    ?></h3>
                                    <p>Confirmed</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-danger">
                                <div class="inner">
                                    <h3><?php
                                        $sql = "SELECT COUNT(*) as total FROM consultation WHERE faculty_id = $faculty_id AND status = 'cancelled'";
                                        $result = $conn->query($sql);
                                        $row = $result->fetch_assoc();
                                        echo $row['total'];
                                    ?></h3>
                                    <p>Cancelled</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-times"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Consultation Requests Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="requestsTable">
                            <thead>
                                <tr>
                                    <th>Request ID</th>
                                    <th>Student</th>
                                    <th>Subject</th>
                                    <th>Consultation Type</th>
                                    <th>Meeting Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT c.*, s.firstname, s.lastname, s.school_id, sub.subject 
                                        FROM consultation c 
                                        LEFT JOIN student_list s ON c.student_id = s.id 
                                        LEFT JOIN subject_list sub ON c.subject_id = sub.id 
                                        WHERE c.faculty_id = $faculty_id 
                                        ORDER BY c.meeting_date DESC";
                                $result = $conn->query($sql);
                                
                                if($result->num_rows > 0):
                                    while($row = $result->fetch_assoc()):
                                        $status_class = '';
                                        switch($row['status']) {
                                            case 'scheduled': $status_class = 'badge badge-warning'; break;
                                            case 'confirmed': $status_class = 'badge badge-success'; break;
                                            case 'cancelled': $status_class = 'badge badge-danger'; break;
                                            case 'completed': $status_class = 'badge badge-info'; break;
                                        }
                                ?>
                                <tr>
                                    <td>#<?php echo $row['id']; ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']); ?>
                                        <br><small class="text-muted">ID: <?php echo $row['school_id']; ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                    <?php
                                        $type_map = [
                                            'performance_review' => 'Performance Review',
                                            'improvement_planning' => 'Improvement Planning',
                                            'general_consultation' => 'General Consultation'
                                        ];
                                        $meeting_type_label = isset($type_map[$row['meeting_type']]) ? $type_map[$row['meeting_type']] : ucwords(str_replace('_', ' ', $row['meeting_type']));
                                        $meeting_date_str = '';
                                        if(!empty($row['meeting_date'])){
                                            $meeting_date_str = date('M d, Y', strtotime($row['meeting_date'])) . '<br><small class="text-muted">' . date('h:i A', strtotime($row['meeting_date'])) . '</small>';
                                        }
                                    ?>
                                    <td><?php echo $meeting_type_label; ?></td>
                                    <td><?php echo $meeting_date_str; ?></td>
                                    <td><span class="<?php echo $status_class; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-info" onclick="viewReason('<?php echo htmlspecialchars($row['reason']); ?>')">
                                                <i class="fas fa-eye"></i> Reason
                                            </button>
                                            <?php if($row['notes']): ?>
                                            <button class="btn btn-sm btn-secondary" onclick="viewNotes('<?php echo htmlspecialchars($row['notes']); ?>')">
                                                <i class="fas fa-sticky-note"></i> Notes
                                            </button>
                                            <?php endif; ?>
                                            <?php if($row['status'] == 'scheduled'): ?>
                                            <button class="btn btn-sm btn-success" onclick="confirmConsultation(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-check"></i> Confirm
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="cancelConsultation(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                            <?php elseif($row['status'] == 'confirmed'): ?>
                                            <button class="btn btn-sm btn-primary" onclick="markCompleted(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-check-double"></i> Complete
                                            </button>
                                            <?php endif; ?>
                                            <?php if($row['status'] == 'completed'): ?>
                                            <button class="btn btn-sm btn-warning" onclick="createDevelopmentPlan(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-target"></i> Create Plan
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="7" class="text-center">No consultation requests found.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Development Planning Insights -->
                    <div class="row mt-4">
                        <div class="col-lg-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="fas fa-lightbulb"></i> Development Planning Insights
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Recent Consultation Themes</h6>
                                            <?php
                                            $sql = "SELECT meeting_type, COUNT(*) as count 
                                                    FROM consultation 
                                                    WHERE faculty_id = $faculty_id AND status = 'completed' 
                                                    GROUP BY meeting_type 
                                                    ORDER BY count DESC 
                                                    LIMIT 3";
                                            $result = $conn->query($sql);
                                            
                                            if($result->num_rows > 0):
                                            ?>
                                            <ul class="list-group list-group-flush">
                                                <?php while($row = $result->fetch_assoc()): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <?php echo ucwords(str_replace('_', ' ', $row['meeting_type'])); ?>
                                                    <span class="badge badge-primary badge-pill"><?php echo $row['count']; ?></span>
                                                </li>
                                                <?php endwhile; ?>
                                            </ul>
                                            <?php else: ?>
                                            <p class="text-muted">No completed consultations yet.</p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Suggested Development Areas</h6>
                                            <?php
                                            // Get evaluation data to suggest development areas
                                            $sql = "SELECT 
                                                        AVG(q1) as teaching_effectiveness,
                                                        AVG(q2) as communication,
                                                        AVG(q3) as organization,
                                                        AVG(q4) as knowledge
                                                    FROM evaluation_list 
                                                    WHERE faculty_id = $faculty_id";
                                            $result = $conn->query($sql);
                                            
                                            if($result->num_rows > 0):
                                                $eval_data = $result->fetch_assoc();
                                                $suggestions = array();
                                                
                                                if($eval_data['teaching_effectiveness'] < 3.5) {
                                                    $suggestions[] = 'Teaching Methods & Student Engagement';
                                                }
                                                if($eval_data['communication'] < 3.5) {
                                                    $suggestions[] = 'Communication Skills';
                                                }
                                                if($eval_data['organization'] < 3.5) {
                                                    $suggestions[] = 'Classroom Management & Organization';
                                                }
                                                if($eval_data['knowledge'] < 3.5) {
                                                    $suggestions[] = 'Subject Knowledge Enhancement';
                                                }
                                                
                                                if(!empty($suggestions)):
                                            ?>
                                            <ul class="list-group list-group-flush">
                                                <?php foreach($suggestions as $suggestion): ?>
                                                <li class="list-group-item">
                                                    <i class="fas fa-arrow-right text-warning"></i> <?php echo $suggestion; ?>
                                                </li>
                                                <?php endforeach; ?>
                                            </ul>
                                            <?php else: ?>
                                            <p class="text-success">Great job! Your evaluation scores are strong across all areas.</p>
                                            <?php endif; ?>
                                            <?php else: ?>
                                            <p class="text-muted">No evaluation data available yet.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle"></i>
                                                <strong>Tip:</strong> Use the insights above to create targeted development plans. 
                                                Click "Create Plan" on completed consultations to start your development journey.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reason View Modal -->
<div class="modal fade" id="reasonModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Consultation Reason</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="reasonContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Notes View Modal -->
<div class="modal fade" id="notesModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Admin Notes</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="notesContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#requestsTable').DataTable({
        "responsive": true,
        "autoWidth": false,
        "order": [[4, "desc"]], // Sort by date descending
        "pageLength": 25
    });
});

function viewReason(reason) {
    $('#reasonContent').html('<p>' + reason + '</p>');
    $('#reasonModal').modal('show');
}

function viewNotes(notes) {
    $('#notesContent').html('<p>' + notes + '</p>');
    $('#notesModal').modal('show');
}

function confirmConsultation(consultationId) {
    if(confirm('Are you sure you want to confirm this consultation?')) {
        $.ajax({
            url: 'ajax.php?action=confirm_consultation',
            method: 'POST',
            data: {consultation_id: consultationId, action: 'confirm'},
            success: function(resp) {
                if(resp == 1) {
                    alert('Consultation confirmed successfully!');
                    location.reload();
                } else {
                    alert('Error confirming consultation.');
                }
            }
        });
    }
}

function cancelConsultation(consultationId) {
    if(confirm('Are you sure you want to cancel this consultation?')) {
        $.ajax({
            url: 'ajax.php?action=confirm_consultation',
            method: 'POST',
            data: {consultation_id: consultationId, action: 'cancel'},
            success: function(resp) {
                if(resp == 1) {
                    alert('Consultation cancelled successfully!');
                    location.reload();
                } else {
                    alert('Error cancelling consultation.');
                }
            }
        });
    }
}

function markCompleted(consultationId) {
    if(confirm('Are you sure you want to mark this consultation as completed?')) {
        $.ajax({
            url: 'ajax.php?action=confirm_consultation',
            method: 'POST',
            data: {consultation_id: consultationId, action: 'complete'},
            success: function(resp) {
                if(resp == 1) {
                    alert('Consultation marked as completed!');
                    location.reload();
                } else {
                    alert('Error updating consultation status.');
                }
            }
        });
    }
}

function createDevelopmentPlan(consultationId) {
    if(confirm('Are you sure you want to create a development plan for this consultation?')) {
        $.ajax({
            url: 'ajax.php?action=create_development_plan',
            method: 'POST',
            data: {consultation_id: consultationId},
            success: function(resp) {
                if(resp == 1) {
                    alert('Development plan created successfully!');
                    location.reload();
                } else {
                    alert('Error creating development plan.');
                }
            }
        });
    }
}

function exportRequests() {
    var table = $('#requestsTable').DataTable();
    var data = table.data().toArray();
    
    if(data.length === 0) {
        alert('No data to export.');
        return;
    }
    
    // Create CSV content
    var csv = 'Request ID,Student,Subject,Consultation Type,Date,Time,Reason,Status,Admin Notes\n';
    
    data.forEach(function(row) {
        var reason = row[5].includes('View') ? 'Has reason' : 'No reason';
        var notes = row[7].includes('View') ? 'Has notes' : 'No notes';
        
        csv += row[0] + ',' + 
               row[1].split('<br>')[0] + ',' + 
               row[2] + ',' + 
               row[3] + ',' + 
               row[4].split('<br>')[0] + ',' + 
               row[4].split('<br>')[1] + ',' + 
               reason + ',' + 
               row[6].replace(/<[^>]*>/g, '') + ',' + 
               notes + '\n';
    });
    
    // Create download link
    var blob = new Blob([csv], {type: 'text/csv'});
    var url = window.URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'consultation_requests.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>
