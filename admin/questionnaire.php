<?php
// Check if session is not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db_connect.php';

// Create academic_years table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS academic_years (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    year VARCHAR(9) NOT NULL,
    semester VARCHAR(20) NOT NULL,
    questions INT DEFAULT 0,
    answers INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'Active',
    reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_year_semester (year, semester)
)";

if (!$conn->query($sql)) {
    die("Error creating table: " . $conn->error);
}

// Insert sample data if table is empty
$result = $conn->query("SELECT COUNT(*) as count FROM academic_years");
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    $sample_data = [
        ['2023-2024', 'Second Semester', 25, 184, 'Active'],
        ['2023-2024', 'First Semester', 22, 192, 'Completed'],
        ['2022-2023', 'Second Semester', 20, 165, 'Completed'],
        ['2022-2023', 'First Semester', 18, 158, 'Completed']
    ];
    
    foreach ($sample_data as $data) {
        $stmt = $conn->prepare("INSERT INTO academic_years (year, semester, questions, answers, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdds", $data[0], $data[1], $data[2], $data[3], $data[4]);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch academic years from database
$sql = "SELECT * FROM academic_years ORDER BY year DESC, semester DESC";
$result = $conn->query($sql);
$academic_years = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $academic_years[] = $row;
    }
}

// Get the current default academic year from session or database
if (!isset($_SESSION['default_academic_year'])) {
    // Set the first active one as default, or the first one
    $default_id = 1;
    foreach ($academic_years as $year) {
        if ($year['status'] == 'Active') {
            $default_id = $year['id'];
            break;
        }
    }
    $_SESSION['default_academic_year'] = $default_id;
}

// Handle actions if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'set_default':
                if (isset($_POST['id'])) {
                    $_SESSION['default_academic_year'] = intval($_POST['id']);
                    echo json_encode(['success' => true, 'message' => 'Default academic year updated']);
                }
                exit;

            case 'delete':
                if (isset($_POST['id'])) {
                    $id = intval($_POST['id']);
                    $stmt = $conn->prepare("DELETE FROM academic_years WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Academic year deleted']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Error deleting academic year']);
                    }
                    $stmt->close();
                }
                exit;

            case 'save':
                $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
                $year = $_POST['year'] ?? '';
                $semester = $_POST['semester'] ?? '';
                $status = $_POST['status'] ?? '';

                if ($id > 0) {
                    // Update existing
                    $stmt = $conn->prepare("UPDATE academic_years SET year = ?, semester = ?, status = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $year, $semester, $status, $id);
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Academic year updated']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Error updating academic year']);
                    }
                    $stmt->close();
                } else {
                    // Add new
                    $stmt = $conn->prepare("INSERT INTO academic_years (year, semester, status) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $year, $semester, $status);
                    if ($stmt->execute()) {
                        $newId = $conn->insert_id;
                        echo json_encode(['success' => true, 'message' => 'Academic year added', 'id' => $newId]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Error adding academic year']);
                    }
                    $stmt->close();
                }
                exit;
        }
    }
}

// Close connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Year Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #6f42c1;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: none;
            margin-bottom: 20px;
        }
        
        .card-header {
            background: linear-gradient(120deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px 10px 0 0 !important;
            padding: 15px 20px;
        }
        
        .btn-primary {
            background: linear-gradient(120deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
        }
        
        .btn-primary:hover {
            background: linear-gradient(120deg, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: #4e73df;
        }
        
        .academic-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .stats-number {
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .action-btn {
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            transform: scale(1.05);
        }
        
        .search-container {
            position: relative;
            max-width: 300px;
        }
        
        .search-container i {
            position: absolute;
            left: 12px;
            top: 10px;
            color: #b7b7b7;
        }
        
        .search-input {
            padding-left: 35px;
            border-radius: 20px;
        }
        
        .filter-btn {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 20px;
            padding: 5px 15px;
        }
        
        .academic-year {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2e59d9;
        }
        
        .semester {
            font-weight: 500;
            color: #6c757d;
        }
        
        .pagination {
            margin-bottom: 0;
        }
        
        .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .page-link {
            color: var(--primary-color);
        }
        
        .dropdown-menu {
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid #e3e6f0;
        }
        
        .dropdown-item {
            padding: 8px 15px;
            border-radius: 5px;
            margin: 3px 8px;
            width: auto;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fc;
            color: var(--primary-color);
        }
        
        .card-tools {
            display: flex;
            gap: 10px;
        }
        
        .highlight {
            background-color: rgba(78, 115, 223, 0.15);
            border-radius: 4px;
            padding: 2px 0;
        }
        
        .default-badge {
            background-color: var(--warning-color);
            color: #000;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 5px;
        }
        
        .filter-panel {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: none;
        }
        
        @media (max-width: 768px) {
            .card-tools {
                flex-direction: column;
            }
            
            .search-container {
                max-width: 100%;
            }
        }
        
        .modal-content {
            border-radius: 10px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(120deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px 10px 0 0;
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .toast {
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body>
    <div class="toast-container"></div>
    
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="m-0">Academic Year Management</h3>
                        <div class="card-tools">
                            <div class="search-container">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control search-input" placeholder="Search academic years...">
                            </div>
                            <button class="btn btn-light filter-btn" id="filterToggle">
                                <i class="fas fa-filter"></i> Filters
                            </button>
                            <button class="btn btn-light btn-flat new_academic" data-bs-toggle="modal" data-bs-target="#academicModal">
                                <i class="fa fa-plus"></i> Add New Academic Year
                            </button>
                        </div>
                    </div>
                    
                    <!-- Filter Panel -->
                    <div class="filter-panel" id="filterPanel">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select status-filter">
                                    <option value="">All Statuses</option>
                                    <option value="Active">Active</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Upcoming">Upcoming</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Academic Year</label>
                                <select class="form-select year-filter">
                                    <option value="">All Years</option>
                                    <option value="2023-2024">2023-2024</option>
                                    <option value="2022-2023">2022-2023</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Semester</label>
                                <select class="form-select semester-filter">
                                    <option value="">All Semesters</option>
                                    <option value="First Semester">First Semester</option>
                                    <option value="Second Semester">Second Semester</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button class="btn btn-secondary w-100" id="resetFilters">Reset Filters</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="list">
                                <thead>
                                    <tr>
                                        <th class="text-center">#</th>
                                        <th>Academic Year & Semester</th>
                                        <th class="text-center">Questions</th>
                                        <th class="text-center">Evaluations</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($academic_years as $index => $year): ?>
                                    <tr class="academic-row" data-id="<?php echo $year['id']; ?>" data-year="<?php echo $year['year']; ?>" data-semester="<?php echo $year['semester']; ?>" data-status="<?php echo $year['status']; ?>">
                                        <td class="text-center"><?php echo $index + 1; ?></td>
                                        <td>
                                            <div class="academic-year"><?php echo $year['year']; ?>
                                                <?php if ($year['id'] == $_SESSION['default_academic_year']): ?>
                                                    <span class="default-badge">Default</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="semester"><?php echo $year['semester']; ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="stats-number text-primary"><?php echo $year['questions']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="stats-number text-info"><?php echo $year['answers']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                            $badge_class = '';
                                            if ($year['status'] == 'Active') {
                                                $badge_class = 'bg-success';
                                            } elseif ($year['status'] == 'Completed') {
                                                $badge_class = 'bg-secondary';
                                            } elseif ($year['status'] == 'Upcoming') {
                                                $badge_class = 'bg-warning text-dark';
                                            }
                                            ?>
                                            <span class="academic-badge <?php echo $badge_class; ?>"><?php echo $year['status']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-light action-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-cog"></i> Actions
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item manage_questionnaire" href="index.php?page=manage_questionnaire&id=<?php echo $year['id']; ?>"><i class="fas fa-tasks me-2"></i> Manage Questionnaires</a></li>
                                                    <li><a class="dropdown-item edit_academic" href="javascript:void(0)" data-id="<?php echo $year['id']; ?>"><i class="fas fa-edit me-2"></i> Edit Academic Year</a></li>
                                                    <li><a class="dropdown-item make_default" href="javascript:void(0)" data-id="<?php echo $year['id']; ?>"><i class="fas fa-star me-2"></i> Set as Default</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger delete_academic" href="javascript:void(0)" data-id="<?php echo $year['id']; ?>"><i class="fas fa-trash me-2"></i> Delete</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted" id="showing-text">
                                Showing 1 to <?php echo count($academic_years); ?> of <?php echo count($academic_years); ?> entries
                            </div>
                            <nav>
                                <ul class="pagination" id="pagination">
                                    <!-- Pagination will be generated dynamically -->
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Academic Year Modal -->
    <div class="modal fade" id="academicModal" tabindex="-1" aria-labelledby="academicModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="academicModalLabel">Add Academic Year</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="academicForm">
                        <input type="hidden" id="academic_id" name="id" value="0">
                        <div class="mb-3">
                            <label for="year" class="form-label">Academic Year</label>
                            <input type="text" class="form-control" id="year" name="year" required pattern="[0-9]{4}-[0-9]{4}" title="Please use the format: YYYY-YYYY">
                            <div class="form-text">Format: YYYY-YYYY (e.g., 2023-2024)</div>
                        </div>
                        <div class="mb-3">
                            <label for="semester" class="form-label">Semester</label>
                            <select class="form-select" id="semester" name="semester" required>
                                <option value="">Select Semester</option>
                                <option value="First Semester">First Semester</option>
                                <option value="Second Semester">Second Semester</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Select Status</option>
                                <option value="Active">Active</option>
                                <option value="Completed">Completed</option>
                                <option value="Upcoming">Upcoming</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveAcademic">Save</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="confirmationMessage">
                    <!-- Message will be inserted here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmAction">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Variables for pagination and filtering
            const rowsPerPage = 3;
            let currentPage = 1;
            let filteredRows = [];
            let activeFilters = {
                status: '',
                year: '',
                semester: ''
            };
            
            // Initialize the table
            initTable();
            
            // Search functionality
            const searchInput = document.querySelector('.search-input');
            searchInput.addEventListener('keyup', function() {
                applyFilters();
            });
            
            // Filter toggle
            document.getElementById('filterToggle').addEventListener('click', function() {
                const filterPanel = document.getElementById('filterPanel');
                filterPanel.style.display = filterPanel.style.display === 'none' || filterPanel.style.display === '' ? 'block' : 'none';
            });
            
            // Status filter
            document.querySelector('.status-filter').addEventListener('change', function() {
                activeFilters.status = this.value;
                applyFilters();
            });
            
            // Year filter
            document.querySelector('.year-filter').addEventListener('change', function() {
                activeFilters.year = this.value;
                applyFilters();
            });
            
            // Semester filter
            document.querySelector('.semester-filter').addEventListener('change', function() {
                activeFilters.semester = this.value;
                applyFilters();
            });
            
            // Reset filters
            document.getElementById('resetFilters').addEventListener('click', function() {
                document.querySelector('.status-filter').value = '';
                document.querySelector('.year-filter').value = '';
                document.querySelector('.semester-filter').value = '';
                searchInput.value = '';
                activeFilters = { status: '', year: '', semester: '' };
                applyFilters();
            });
            
            // Add new academic year
            document.querySelector('.new_academic').addEventListener('click', function() {
                // Reset form
                document.getElementById('academicForm').reset();
                document.getElementById('academic_id').value = '0';
                document.getElementById('academicModalLabel').textContent = 'Add Academic Year';
            });
            
            // Edit academic year
            document.querySelectorAll('.edit_academic').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const row = document.querySelector(`.academic-row[data-id="${id}"]`);
                    
                    // Fill form with existing data
                    document.getElementById('academic_id').value = id;
                    document.getElementById('year').value = row.getAttribute('data-year');
                    document.getElementById('semester').value = row.getAttribute('data-semester');
                    document.getElementById('status').value = row.getAttribute('data-status');
                    document.getElementById('academicModalLabel').textContent = 'Edit Academic Year';
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('academicModal'));
                    modal.show();
                });
            });
            
            // Save academic year
            document.getElementById('saveAcademic').addEventListener('click', function() {
                const form = document.getElementById('academicForm');
                const formData = new FormData(form);
                formData.append('action', 'save');
                
                // Validate year format
                const yearInput = document.getElementById('year');
                const yearPattern = /^[0-9]{4}-[0-9]{4}$/;
                if (!yearPattern.test(yearInput.value)) {
                    showToast('Error', 'Please enter a valid academic year in the format YYYY-YYYY (e.g., 2023-2024)', 'danger');
                    return;
                }
                
                // In a real application, you would send this to the server via AJAX
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Success', data.message, 'success');
                        const modal = bootstrap.Modal.getInstance(document.getElementById('academicModal'));
                        modal.hide();
                        // In a real application, you would update the UI with the new data
                        setTimeout(() => {
                            // Simulate page reload to show changes
                            location.reload();
                        }, 1500);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Error', 'An error occurred while saving', 'danger');
                });
            });
            
            // Delete action
            document.querySelectorAll('.delete_academic').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const year = document.querySelector(`.academic-row[data-id="${id}"]`).getAttribute('data-year');
                    const semester = document.querySelector(`.academic-row[data-id="${id}"]`).getAttribute('data-semester');
                    
                    // Set confirmation message
                    document.getElementById('confirmationMessage').textContent = 
                        `Are you sure you want to delete the academic year ${year} - ${semester}? This action cannot be undone.`;
                    
                    // Show confirmation modal
                    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
                    modal.show();
                    
                    // Set up confirm button
                    document.getElementById('confirmAction').onclick = function() {
                        const formData = new FormData();
                        formData.append('action', 'delete');
                        formData.append('id', id);
                        
                        // In a real application, you would send this to the server via AJAX
                        fetch('', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showToast('Success', data.message, 'success');
                                modal.hide();
                                // In a real application, you would remove the row from the table
                                setTimeout(() => {
                                    // Simulate page reload to show changes
                                    location.reload();
                                }, 1500);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showToast('Error', 'An error occurred while deleting', 'danger');
                        });
                    };
                });
            });
            
            // Set as default action
            document.querySelectorAll('.make_default').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const year = document.querySelector(`.academic-row[data-id="${id}"]`).getAttribute('data-year');
                    const semester = document.querySelector(`.academic-row[data-id="${id}"]`).getAttribute('data-semester');
                    
                    // Set confirmation message
                    document.getElementById('confirmationMessage').textContent = 
                        `Are you sure you want to set ${year} - ${semester} as the default academic year?`;
                    
                    // Show confirmation modal
                    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
                    modal.show();
                    
                    // Set up confirm button
                    document.getElementById('confirmAction').onclick = function() {
                        const formData = new FormData();
                        formData.append('action', 'set_default');
                        formData.append('id', id);
                        
                        // In a real application, you would send this to the server via AJAX
                        fetch('', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showToast('Success', data.message, 'success');
                                modal.hide();
                                // Update the UI to reflect the new default
                                document.querySelectorAll('.default-badge').forEach(badge => {
                                    badge.remove();
                                });
                                
                                const defaultBadge = document.createElement('span');
                                defaultBadge.className = 'default-badge';
                                defaultBadge.textContent = 'Default';
                                
                                document.querySelector(`.academic-row[data-id="${id}"] .academic-year`).appendChild(defaultBadge);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showToast('Error', 'An error occurred while setting default', 'danger');
                        });
                    };
                });
            });
            
            // Initialize table with pagination and filtering
            function initTable() {
                const allRows = Array.from(document.querySelectorAll('.academic-row'));
                filteredRows = allRows;
                updatePagination();
            }
            
            // Apply all filters
            function applyFilters() {
                const searchText = searchInput.value.toLowerCase();
                const allRows = Array.from(document.querySelectorAll('.academic-row'));
                
                filteredRows = allRows.filter(row => {
                    const academicYear = row.querySelector('.academic-year').textContent.toLowerCase();
                    const semester = row.querySelector('.semester').textContent.toLowerCase();
                    const status = row.getAttribute('data-status');
                    const year = row.getAttribute('data-year');
                    const rowSemester = row.getAttribute('data-semester');
                    
                    // Apply text search
                    const textMatch = academicYear.includes(searchText) || semester.includes(searchText);
                    
                    // Apply status filter
                    const statusMatch = !activeFilters.status || status === activeFilters.status;
                    
                    // Apply year filter
                    const yearMatch = !activeFilters.year || year === activeFilters.year;
                    
                    // Apply semester filter
                    const semesterMatch = !activeFilters.semester || rowSemester === activeFilters.semester;
                    
                    return textMatch && statusMatch && yearMatch && semesterMatch;
                });
                
                currentPage = 1;
                updatePagination();
            }
            
            // Update pagination
            function updatePagination() {
                const totalPages = Math.ceil(filteredRows.length / rowsPerPage);
                const paginationElement = document.getElementById('pagination');
                
                // Clear existing pagination
                paginationElement.innerHTML = '';
                
                // Generate pagination buttons
                if (totalPages > 1) {
                    // Previous button
                    const prevLi = document.createElement('li');
                    prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
                    prevLi.innerHTML = `<a class="page-link" href="#">Previous</a>`;
                    prevLi.addEventListener('click', function(e) {
                        e.preventDefault();
                        if (currentPage > 1) {
                            currentPage--;
                            showCurrentPage();
                        }
                    });
                    paginationElement.appendChild(prevLi);
                    
                    // Page buttons
                    for (let i = 1; i <= totalPages; i++) {
                        const pageLi = document.createElement('li');
                        pageLi.className = `page-item ${currentPage === i ? 'active' : ''}`;
                        pageLi.innerHTML = `<a class="page-link" href="#">${i}</a>`;
                        pageLi.addEventListener('click', function(e) {
                            e.preventDefault();
                            currentPage = i;
                            showCurrentPage();
                        });
                        paginationElement.appendChild(pageLi);
                    }
                    
                    // Next button
                    const nextLi = document.createElement('li');
                    nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
                    nextLi.innerHTML = `<a class="page-link" href="#">Next</a>`;
                    nextLi.addEventListener('click', function(e) {
                        e.preventDefault();
                        if (currentPage < totalPages) {
                            currentPage++;
                            showCurrentPage();
                        }
                    });
                    paginationElement.appendChild(nextLi);
                }
                
                // Show current page
                showCurrentPage();
            }
            
            // Show the current page of results
            function showCurrentPage() {
                const allRows = document.querySelectorAll('.academic-row');
                
                // Hide all rows first
                allRows.forEach(row => {
                    row.style.display = 'none';
                });
                
                // Calculate start and end indices
                const startIndex = (currentPage - 1) * rowsPerPage;
                const endIndex = Math.min(startIndex + rowsPerPage, filteredRows.length);
                
                // Show rows for current page
                for (let i = startIndex; i < endIndex; i++) {
                    filteredRows[i].style.display = '';
                }
                
                // Update showing text
                document.getElementById('showing-text').textContent = 
                    `Showing ${startIndex + 1} to ${endIndex} of ${filteredRows.length} entries`;
                
                // Highlight search text
                highlightSearchText();
            }
            
            // Highlight search text in visible rows
            function highlightSearchText() {
                const searchText = searchInput.value.toLowerCase();
                
                if (!searchText) {
                    // Remove any existing highlights
                    document.querySelectorAll('.highlight').forEach(el => {
                        const parent = el.parentNode;
                        parent.replaceChild(document.createTextNode(el.textContent), el);
                        parent.normalize();
                    });
                    return;
                }
                
                filteredRows.forEach(row => {
                    if (row.style.display !== 'none') {
                        const academicYearElement = row.querySelector('.academic-year');
                        const semesterElement = row.querySelector('.semester');
                        
                        // Remove any existing highlights
                        academicYearElement.querySelectorAll('.highlight').forEach(el => {
                            const parent = el.parentNode;
                            parent.replaceChild(document.createTextNode(el.textContent), el);
                            parent.normalize();
                        });
                        
                        semesterElement.querySelectorAll('.highlight').forEach(el => {
                            const parent = el.parentNode;
                            parent.replaceChild(document.createTextNode(el.textContent), el);
                            parent.normalize();
                        });
                        
                        // Highlight matches
                        highlightText(academicYearElement, searchText);
                        highlightText(semesterElement, searchText);
                    }
                });
            }
            
            // Helper function to highlight text in an element
            function highlightText(element, searchText) {
                const text = element.textContent;
                const regex = new RegExp(`(${searchText})`, 'gi');
                const newText = text.replace(regex, '<span class="highlight">$1</span>');
                
                if (newText !== text) {
                    element.innerHTML = newText;
                }
            }
            
            // Show toast notification
            function showToast(title, message, type = 'info') {
                const toastContainer = document.querySelector('.toast-container');
                const toastId = 'toast-' + Date.now();
                
                const toastEl = document.createElement('div');
                toastEl.className = `toast align-items-center text-bg-${type} border-0`;
                toastEl.setAttribute('role', 'alert');
                toastEl.setAttribute('aria-live', 'assertive');
                toastEl.setAttribute('aria-atomic', 'true');
                toastEl.id = toastId;
                
                toastEl.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">
                            <strong>${title}</strong><br>${message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                `;
                
                toastContainer.appendChild(toastEl);
                
                const toast = new bootstrap.Toast(toastEl, {
                    autohide: true,
                    delay: 3000
                });
                
                toast.show();
                
                // Remove toast from DOM after it's hidden
                toastEl.addEventListener('hidden.bs.toast', function() {
                    toastEl.remove();
                });
            }
        });
    </script>
</body>
</html>