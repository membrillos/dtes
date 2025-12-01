<?php
// department_handler.php - SEPARATE FILE FOR DEPARTMENT FUNCTIONS
include 'db_connect.php';

// Load subjects by department
if(isset($_POST['action']) && $_POST['action'] == 'load_subjects') {
    $department = strtoupper($conn->real_escape_string($_POST['department']));
    
    $qry = $conn->query("SELECT * FROM subject_list WHERE department = '$department' ORDER BY subject ASC");
    
    if($qry->num_rows > 0) {
        $i = 1;
        echo '<div class="table-responsive">';
        echo '<table class="table table-hover table-bordered table-sm">
                <thead>
                    <tr>
                        <th class="text-center" width="10%">#</th>
                        <th width="25%">Code</th>
                        <th width="45%">Subject</th>
                        <th class="text-center" width="20%">Action</th>
                    </tr>
                </thead>
                <tbody>';
        
        while($row = $qry->fetch_assoc()) {
            echo '<tr>
                    <th class="text-center">'.$i++.'</th>
                    <td><b>'.$row['code'].'</b></td>
                    <td><small>'.$row['subject'].'</small></td>
                    <td class="text-center">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-primary edit_subject" data-id="'.$row['id'].'" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-danger delete_subject" data-id="'.$row['id'].'" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>';
        }
        
        echo '</tbody></table></div>';
    } else {
        echo '<div class="text-center text-muted py-4">
                <i class="fas fa-book-open fa-2x mb-3 d-block"></i>
                <h6 class="mb-2">No subjects found for '.$department.'</h6>
                <p class="mb-3">Click the button below to add the first subject</p>
                <button class="btn btn-sm btn-primary new_subject" data-department="'.$department.'">
                    <i class="fa fa-plus"></i> Add New Subject for '.$department.'
                </button>
              </div>';
    }
}

// Handle subject deletion
if(isset($_POST['action']) && $_POST['action'] == 'delete_subject') {
    $id = $conn->real_escape_string($_POST['id']);
    $delete = $conn->query("DELETE FROM subject_list WHERE id = '$id'");
    
    if($delete) {
        echo 1; // Success
    } else {
        echo 0; // Failed
    }
    exit();
}
?>