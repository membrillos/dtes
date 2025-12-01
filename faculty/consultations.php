<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php';

if(!isset($_SESSION['login_id'])){
    die("Please login to view this page.");
}

$user_id = $_SESSION['login_id'];

// Handle status updates and deletions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['update_status'])) {
        $meeting_id = $_POST['meeting_id'];
        $new_status = $_POST['new_status'];
        $notes = $_POST['notes'] ?? '';
        
        $sql = "UPDATE consultation SET status = ?, notes = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $new_status, $notes, $meeting_id);
        
        if ($stmt->execute()) {
            $success = "Consultation status updated successfully!";
        } else {
            $error = "Error updating status: " . $stmt->error;
        }
        $stmt->close();
    }
    
    if (isset($_POST['delete_meeting'])) {
        $meeting_id = $_POST['meeting_id'];
        
        $sql = "DELETE FROM consultation WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $meeting_id);
        
        if ($stmt->execute()) {
            $success = "Consultation deleted successfully!";
        } else {
            $error = "Error deleting consultation: " . $stmt->error;
        }
        $stmt->close();
    }
}

function getStatusClass($status) {
    $classes = [
        'scheduled' => 'badge badge-warning',
        'completed' => 'badge badge-success',
        'cancelled' => 'badge badge-danger'
    ];
    return $classes[$status] ?? '';
}

// Get consultations for faculty member
$user_id = $_SESSION['login_id'];
$consultation_requests = [];

// Get current faculty member details
$faculty_query = "SELECT * FROM faculty_list WHERE id = $user_id";
$faculty_result = $conn->query($faculty_query);

if($faculty_result && $faculty_result->num_rows > 0) {
    $faculty_data = $faculty_result->fetch_assoc();
    $faculty_firstname = $faculty_data['firstname'];
    $faculty_lastname = $faculty_data['lastname'];
    $faculty_fullname = $faculty_firstname . ' ' . $faculty_lastname;
    
    // Method 1: Check if faculty_id in consultation matches user_id directly
    $direct_query = "SELECT c.id, c.meeting_type, 
                            DATE(c.meeting_date) as date, TIME(c.meeting_date) as time, 
                            c.status, c.reason, c.notes, c.faculty_id,
                            t.first_name, t.last_name, t.email
                     FROM consultation c 
                     LEFT JOIN teachers t ON c.faculty_id = t.id
                     WHERE c.faculty_id = $user_id
                     ORDER BY c.meeting_date DESC";
    
    $direct_result = $conn->query($direct_query);
    if($direct_result && $direct_result->num_rows > 0) {
        while ($row = $direct_result->fetch_assoc()) {
            $type_map = [
                'performance_review' => 'Performance Review',
                'improvement_planning' => 'Improvement Planning',
                'general_consultation' => 'General Consultation'
            ];
            $row['type'] = $type_map[$row['meeting_type']] ?? ucfirst($row['meeting_type']);
            $row['date'] = date('M d, Y', strtotime($row['date']));
            $row['time'] = date('h:i A', strtotime($row['time']));
            $row['display_name'] = $row['first_name'] . ' ' . $row['last_name'];
            $consultation_requests[] = $row;
        }
    }
    
    // Method 2: If no direct matches, find by name similarity
    if(empty($consultation_requests)) {
        $name_query = "SELECT c.id, c.meeting_type, 
                              DATE(c.meeting_date) as date, TIME(c.meeting_date) as time, 
                              c.status, c.reason, c.notes, c.faculty_id,
                              t.first_name, t.last_name, t.email
                       FROM consultation c 
                       INNER JOIN teachers t ON c.faculty_id = t.id
                       WHERE (t.first_name LIKE '%$faculty_firstname%' OR t.last_name LIKE '%$faculty_lastname%')
                       OR (t.first_name LIKE '%$faculty_lastname%' OR t.last_name LIKE '%$faculty_firstname%')
                       ORDER BY c.meeting_date DESC";
        
        $name_result = $conn->query($name_query);
        if($name_result && $name_result->num_rows > 0) {
            while ($row = $name_result->fetch_assoc()) {
                $type_map = [
                    'performance_review' => 'Performance Review',
                    'improvement_planning' => 'Improvement Planning',
                    'general_consultation' => 'General Consultation'
                ];
                $row['type'] = $type_map[$row['meeting_type']] ?? ucfirst($row['meeting_type']);
                $row['date'] = date('M d, Y', strtotime($row['date']));
                $row['time'] = date('h:i A', strtotime($row['time']));
                $row['display_name'] = $row['first_name'] . ' ' . $row['last_name'];
                $consultation_requests[] = $row;
            }
        }
    }
    
} else {
    $error = "Faculty member not found!";
    $faculty_fullname = "Unknown Faculty";
}

// Status summary
$status_counts = [
    'total' => count($consultation_requests),
    'scheduled' => 0,
    'completed' => 0,
    'cancelled' => 0
];

foreach ($consultation_requests as $r) {
    if ($r['status'] == 'scheduled') $status_counts['scheduled']++;
    elseif ($r['status'] == 'completed') $status_counts['completed']++;
    elseif ($r['status'] == 'cancelled') $status_counts['cancelled']++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Consultations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .btn-action { margin: 2px; }
        .badge-warning { background-color: #ffc107; color: #000; }
        .badge-success { background-color: #198754; color: #fff; }
        .badge-danger { background-color: #dc3545; color: #fff; }
        .dashboard-stat {
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 3px 5px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            color: white;   
        }
        .dashboard-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .stat-scheduled { 
            background: linear-gradient(135deg, #ffc107, #ffb300);
        }
        .stat-completed { 
            background: linear-gradient(135deg, #28a745, #20c997);
        }
        .stat-cancelled { 
            background: linear-gradient(135deg, #dc3545, #e83e8c);
        }
        .stat-icon {
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(255,255,255,0.5);
        }
        .countdown-timer {
            position: absolute;
            top: 10px;
            right: 70px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }
        .auto-hide {
            transition: all 0.5s ease-in-out;
        }
    </style>
</head>
<body class="bg-light">
<div class="container-fluid mt-4">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-black">
            <h4 class="mb-0"><i class="fas fa-handshake"></i> My Scheduled Consultations - <?php echo $faculty_fullname; ?></h4>
        </div>
        <div class="card-body">

            <?php if (!empty($success)): ?>
                <div class="alert alert-success auto-hide" id="successAlert">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger auto-hide" id="errorAlert">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="dashboard-stat stat-scheduled">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="fw-bold mb-1"><?= $status_counts['scheduled'] ?></h4>
                                <p class="mb-0 opacity-90 small"><i class="fas fa-clock me-1"></i>Scheduled</p>
                            </div>
                            <div class="ms-2">
                                <div class="stat-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-stat stat-completed">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="fw-bold mb-1"><?= $status_counts['completed'] ?></h4>
                                <p class="mb-0 opacity-90 small"><i class="fas fa-check-circle me-1"></i>Completed</p>
                            </div>
                            <div class="ms-2">
                                <div class="stat-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-stat stat-cancelled">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="fw-bold mb-1"><?= $status_counts['cancelled'] ?></h4>
                                <p class="mb-0 opacity-90 small"><i class="fas fa-times-circle me-1"></i>Cancelled</p>
                            </div>
                            <div class="ms-2">
                                <div class="stat-icon">
                                    <i class="fas fa-times-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Consultation Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-light">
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
                        <?php if (count($consultation_requests) > 0): ?>
                            <?php foreach ($consultation_requests as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($r['display_name'] ?? 'N/A') ?></strong>
                                </td>
                                <td><?= htmlspecialchars($r['type']) ?></td>
                                <td>
                                    <?= $r['date'] ?><br>
                                    <small class="text-muted"><?= $r['time'] ?></small>
                                </td>
                                <td>
                                    <span class="<?= getStatusClass($r['status']) ?>">
                                        <?= ucfirst($r['status']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-primary" onclick="showReasonModal(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($r['reason'])) ?>', '<?= htmlspecialchars(addslashes($r['display_name'])) ?>')">
                                        <i class="fas fa-eye"></i> View Reason
                                    </button>
                                </td>
                                <td>
                                    <div class="btn-group-vertical">
                                        <?php if ($r['status'] == 'scheduled'): ?>
                                            <button class="btn btn-sm btn-success" onclick="updateStatus(<?= $r['id'] ?>, 'completed')">
                                                <i class="fas fa-check"></i> Complete
                                            </button>
                                            <button class="btn btn-sm btn-warning" onclick="updateStatus(<?= $r['id'] ?>, 'cancelled')">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-danger" onclick="deleteConsultation(<?= $r['id'] ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="fas fa-calendar-times fa-2x mb-3"></i>
                                    <p>No consultation meetings scheduled for you yet.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="text-center mt-4">
                <a href="index.php?page=development_plans" class="btn btn-info btn-lg">
                    <i class="fas fa-chart-line"></i> Set Development Plan
                </a>
            </div>

        </div>
    </div>
</div>

<!-- Reason Modal -->
<div class="modal fade" id="reasonModal" tabindex="-1" aria-labelledby="reasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white position-relative">
                <h5 class="modal-title" id="reasonModalLabel">Consultation Reason</h5>
                <div class="countdown-timer" id="countdownTimer">10</div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6>Faculty Member: <span id="facultyName" class="fw-bold"></span></h6>
                <div class="mt-3 p-3 bg-light rounded">
                    <p id="fullReason" class="mb-0" style="white-space: pre-wrap; line-height: 1.6;"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Close Now</button>
            </div>
        </div>
    </div>
</div>

<!-- SIMPLE FIX: Use jQuery for simplicity -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
let countdownInterval;
let currentModal = null;

// Auto-hide success/error messages after 2 seconds
$(document).ready(function() {
    // Hide success message after 2 seconds
    if ($('#successAlert').length) {
        setTimeout(function() {
            $('#successAlert').fadeOut(500, function() {
                $(this).remove();
            });
        }, 2000);
    }
    
    // Hide error message after 2 seconds  
    if ($('#errorAlert').length) {
        setTimeout(function() {
            $('#errorAlert').fadeOut(500, function() {
                $(this).remove();
            });
        }, 2000);
    }
});

// SIMPLE FIX: Use basic JavaScript instead of Bootstrap instances
function showReasonModal(meetingId, reason, facultyName) {
    // Set modal content
    document.getElementById('facultyName').textContent = facultyName;
    document.getElementById('fullReason').textContent = reason;
    
    // Show modal using basic method
    $('#reasonModal').modal('show');
    currentModal = $('#reasonModal');
    
    // Start countdown
    startCountdown();
}

function startCountdown() {
    let seconds = 10;
    const countdownElement = document.getElementById('countdownTimer');
    
    // Clear existing interval
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }
    
    countdownElement.textContent = seconds;
    
    countdownInterval = setInterval(function() {
        seconds--;
        countdownElement.textContent = seconds;
        
        if (seconds <= 0) {
            clearInterval(countdownInterval);
            closeModal();
        }
    }, 1000);
}

function closeModal() {
    if (currentModal) {
        currentModal.modal('hide');
    } else {
        $('#reasonModal').modal('hide');
    }
    
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }
}

// Reset timer when modal is closed
$('#reasonModal').on('hidden.bs.modal', function () {
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }
});

// Original functions (unchanged)
function updateStatus(meetingId, status) {
    if (confirm('Mark as ' + status + '?')) {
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

function deleteConsultation(meetingId) {
    if (confirm('Delete this consultation?')) {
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