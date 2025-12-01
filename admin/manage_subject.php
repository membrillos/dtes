<?php
include '../db_connect.php';

if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * FROM subject_list where id={$_GET['id']}")->fetch_array();
    foreach($qry as $k => $v){
        $$k = $v;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container-fluid {
            padding: 20px;
        }
        .required {
            color: #dc3545;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <form action="" id="manage-subject">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div id="msg" class="form-group"></div>
        <div class="form-group">
            <label for="subject" class="control-label">Subject Code</label>
            <input type="text" class="form-control form-control-sm" name="code" id="code" value="<?php echo isset($code) ? $code : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="subject" class="control-label">Subject</label>
            <input type="text" class="form-control form-control-sm" name="subject" id="subject" value="<?php echo isset($subject) ? $subject : '' ?>" required>
        </div>
    </form>
</div>

<script>
    $(document).ready(function(){
        // Form submission
        $('#manage-subject').submit(function(e){
            e.preventDefault();
            start_load()
            $('#msg').html('')
            $.ajax({
                url:'ajax.php?action=save_subject',
                method:'POST',
                data:$(this).serialize(),
                success:function(resp){
                    if(resp == 1){
                        alert_toast("Data successfully saved.","success");
                        setTimeout(function(){
                            window.location.href = 'index.php?page=subject_list';
                        },1750)
                    }else if(resp == 2){
                        $('#msg').html('<div class="alert alert-danger"><i class="fa fa-exclamation-triangle"></i> Subject Code already exist.</div>')
                        end_load()
                    }
                }
            })
        })
    });
</script>
</body>
</html>