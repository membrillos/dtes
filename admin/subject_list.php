<?php include 'db_connect.php' ?>
<div class="col-lg-12">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <div class="card-tools">
                <a class="btn btn-block btn-sm btn-default btn-flat border-primary new_subject" href="javascript:void(0)">
                    <i class="fa fa-plus"></i> Add New
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover table-bordered" id="list">
                <colgroup>
                    <col width="5%">
                    <col width="20%">
                    <col width="55%">
                    <col width="20%">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Code</th>
                        <th>Subject</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    // Query to get subjects without teacher information
                    $qry = $conn->query("
                        SELECT s.*
                        FROM subject_list s
                        ORDER BY s.subject ASC
                    ");
                    
                    while($row = $qry->fetch_assoc()):
                    ?>
                    <tr>
                        <th class="text-center"><?php echo $i++ ?></th>
                        <td><b><?php echo $row['code'] ?></b></td>
                        <td><b><?php echo $row['subject'] ?></b></td>
                        <td class="text-center">
                            <div class="btn-group">
                                <a href="javascript:void(0)" data-id='<?php echo $row['id'] ?>' class="btn btn-primary btn-flat manage_subject" title="Edit Subject">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-danger btn-flat delete_subject" data-id="<?php echo $row['id'] ?>" title="Delete Subject">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>	
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    $(document).ready(function(){
        $('.new_subject').click(function(){
            uni_modal("New Subject", "<?php echo $_SESSION['login_view_folder'] ?>manage_subject.php")
        });
        
        $('.manage_subject').click(function(){
            uni_modal("Manage Subject", "<?php echo $_SESSION['login_view_folder'] ?>manage_subject.php?id=" + $(this).attr('data-id'))
        });
        
        $('.delete_subject').click(function(){
            _conf("Are you sure you want to delete this subject?", "delete_subject", [$(this).attr('data-id')]);
        });
        
        $('#list').dataTable({
            columnDefs: [
                { orderable: false, targets: [3] }
            ],
            order: [[0, 'asc']]
        });
    });
    
    function delete_subject($id){
        start_load();
        $.ajax({
            url: 'ajax.php?action=delete_subject',
            method: 'POST',
            data: {id: $id},
            success: function(resp){
                if(resp == 1){
                    alert_toast("Data successfully deleted", 'success');
                    setTimeout(function(){
                        location.reload();
                    }, 1500);
                } else {
                    alert_toast("Error: Data could not be deleted.", 'error');
                    end_load();
                }
            },
            error: function() {
                alert_toast("An error occurred while processing your request.", 'error');
                end_load();
            }
        });
    }
</script>