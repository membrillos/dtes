<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../db_connect.php';

// Handle status updates
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['update_status'])) {
        $meeting_id = $_POST['meeting_id'];
        $new_status = $_POST['new_status'];
        $notes = $_POST['notes'] ?? '';
        
        $sql = "UPDATE consultation SET status = ?, notes = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $new_status, $notes, $meeting_id);
        
        if ($stmt->execute()) {
            $success = "Meeting status updated successfully!";
        } else {
            $error = "Error updating status: " . $stmt->error;
        }
        $stmt->close();
    }
    
    // Handle meeting deletion
    if (isset($_POST['delete_meeting'])) {
        $meeting_id = $_POST['meeting_id'];
        
        $sql = "DELETE FROM consultation WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $meeting_id);
        
        if ($stmt->execute()) {
            $success = "Meeting deleted successfully!";
        } else {
            $error = "Error deleting meeting: " . $stmt->error;
        }
        $stmt->close();
    }
}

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

if (!$conn->query($create_table_sql)) {
    die("Error creating consultation table: " . $conn->error);
}

// Get all scheduled meetings - FIXED: Added missing comma
$sql = "SELECT 
            c.*,
            t.first_name as firstname, t.last_name as lastname, t.email,
            u.firstname as admin_firstname, u.lastname as admin_lastname
        FROM consultation c
        LEFT JOIN teachers t ON c.faculty_id = t.id
        LEFT JOIN users u ON c.admin_id = u.id
        ORDER BY c.meeting_date DESC";

$meetings = $conn->query($sql);
if (!$meetings) {
    die("Error querying meetings: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Scheduled Consultation Meetings</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .card { margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .table th { background-color: #007bff; color: white; }
        .status-scheduled { color: #007bff; font-weight: bold; }
        .status-completed { color: #28a745; font-weight: bold; }
        .status-cancelled { color: #dc3545; font-weight: bold; }
        .btn-action { margin: 2px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <h1 class="text-center mb-4">
                <i class="fas fa-calendar-alt"></i> Scheduled Consultation Meetings
            </h1>
            
            <div class="text-center mb-3">
                <a href="?page=consultation" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Schedule New Meeting
                </a>
            </div>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-primary text-dark">
                    <h5 class="mb-0">All Consultation Meetings</h5>
                </div>
                <div class="card-body">
                    <?php if ($meetings->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Faculty Member</th>
                                        <th>Meeting Type</th>
                                        <th>Date & Time</th>
                                        <th>Status</th>
                                        <th>Reason</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($meeting = $meetings->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <?php if ($meeting['firstname'] && $meeting['lastname']): ?>
                                                    <strong><?php echo htmlspecialchars($meeting['firstname'] . ' ' . $meeting['lastname']); ?></strong><br>
                                                    <small><?php echo htmlspecialchars($meeting['email'] ?? 'No email'); ?></small>
                                                <?php else: ?>
                                                    <strong class="text-warning">Faculty ID: <?php echo $meeting['faculty_id']; ?></strong><br>
                                                    <small class="text-muted">Faculty information not found</small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo ucfirst(str_replace('_', ' ', $meeting['meeting_type'])); ?></td>
                                            <td>
                                                <?php echo date('M d, Y h:i A', strtotime($meeting['meeting_date'])); ?>
                                            </td>
                                            <td>
                                                <span class="status-<?php echo $meeting['status']; ?>">
                                                    <?php echo ucfirst($meeting['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo htmlspecialchars(substr($meeting['reason'], 0, 50)) . '...'; ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group-vertical">
                                                    <?php if ($meeting['status'] == 'scheduled'): ?>
                                                       
                                                        <button class="btn btn-sm btn-warning btn-action" onclick="updateStatus(<?php echo $meeting['id']; ?>, 'cancelled')">
                                                            <i class="fas fa-times"></i> Cancel
                                                        </button>
                                                    <?php endif; ?>
                                                    <!-- Delete button - shown for all meetings -->
                                                    <button class="btn btn-sm btn-danger btn-action" onclick="deleteMeeting(<?php echo $meeting['id']; ?>)">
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
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No consultation meetings scheduled yet.</h5>
                            <a href="?page=consultation" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Schedule New Meeting
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
function updateStatus(meetingId, status) {
    if (confirm('Are you sure you want to mark this meeting as ' + status + '?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="update_status" value="1">
            <input type="hidden" name="meeting_id" value="${meetingId}">
            <input type="hidden" name="new_status" value="${status}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function deleteMeeting(meetingId) {
    if (confirm('Are you sure you want to delete this meeting? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="delete_meeting" value="1">
            <input type="hidden" name="meeting_id" value="${meetingId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

</body>
</html>

<?php $conn->close(); ?>