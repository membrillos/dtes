<!DOCTYPE html>
<html lang="en">
<?php 
session_start();
include('./db_connect.php');
  ob_start();
  // if(!isset($_SESSION['system'])){

    $system = $conn->query("SELECT * FROM system_settings")->fetch_array();
    foreach($system as $k => $v){
      $_SESSION['system'][$k] = $v;
    }
  // }
  ob_end_flush();
?>
<?php 
if(isset($_SESSION['login_id']))
header("location:index.php?page=home");

?>
<?php include 'header.php' ?>
<body class="hold-transition login-page">
  <div class="background-overlay"></div>
  <div class="login-container">
    <h2 class="text-center text-white mb-4"><b><?php echo $_SESSION['system']['name'] ?> - Login</b></h2>
    <div class="login-box">
      <div class="login-logo">
        <a href="#" class="text-white"></a>
      </div>
      <!-- /.login-logo -->
      <div class="card transparent-card">
        <div class="card-body login-card-body">
          <form action="" id="login-form">
            <!-- Success/Error Messages Area -->
            <div id="message-area"></div>
            
            <div class="input-group mb-3">
              <input type="email" class="form-control transparent-input" name="email" required placeholder="Email">
              <div class="input-group-append">
                <div class="input-group-text transparent-input-group">
                  <span class="fas fa-envelope"></span>
                </div>
              </div>
            </div>
            <div class="input-group mb-3">
              <input type="password" class="form-control transparent-input" name="password" required placeholder="Password">
              <div class="input-group-append">
                <div class="input-group-text transparent-input-group">
                  <span class="fas fa-lock"></span>
                </div>
              </div>
            </div>
            <div class="form-group mb-3">
              <label for="" class="text-white">Login As</label>
              <select name="login" id="" class="custom-select custom-select-sm transparent-input">
                <option value="1">Admin</option>
                <option value="2" selected>Faculty</option>
                <option value="3">Student</option>
              </select>
            </div>
            <div class="row">
              <div class="col-8">
                <div class="icheck-primary">
                  <input type="checkbox" id="remember">
                  <label for="remember" class="text-white">
                    Remember Me
                  </label>
                </div>
              </div>
              <!-- /.col -->
              <div class="col-4">
                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
              </div>
              <!-- /.col -->
            </div>
          </form>
          <div class="mt-3 d-flex justify-content-between">
            <a href="signup.php" class="text-white">Create an account</a>
            <span></span>
          </div>
        </div>
        <!-- /.login-card-body -->
      </div>
    </div>
  </div>
<!-- /.login-box -->
<script>
  $(document).ready(function(){
    // Check for success message from URL parameter
    const urlParams = new URLSearchParams(window.location.search);
    const msg = urlParams.get('msg');
    if(msg) {
      $('#message-area').html('<div class="alert alert-success">' + msg + '</div>');
    }
    
    $('#login-form').submit(function(e){
    e.preventDefault()
    start_load()
    // Clear any existing messages
    $('#message-area').empty();
    if($(this).find('.alert-danger').length > 0 )
      $(this).find('.alert-danger').remove();
    $.ajax({
      url:'ajax.php?action=login',
      method:'POST',
      data:$(this).serialize(),
      error:err=>{
        console.log(err)
        end_load();

      },
      success:function(resp){
        if(resp == 1){
          location.href ='index.php?page=home';
        }else{
          $('#login-form').prepend('<div class="alert alert-danger">Username or password is incorrect.</div>')
          end_load();
        }
      }
    })
  })
  })
</script>
<?php include 'footer.php' ?>

<style>
/* Background Image and Overlay */
body {
    background-image: url('./assets/uploads/dtcbuilding.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    min-height: 100vh;
    position: relative;
}

/* Background Overlay */
.background-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 100%);
    z-index: 1;
}

/* Login Container */
.login-container {
    position: relative;
    z-index: 2;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

/* Transparent Card */
.transparent-card {
    background: rgba(253, 250, 250, 0.1) !important;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    border-radius: 15px;
}

/* Transparent Inputs */
.transparent-input {
    background: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    color: white !important;
    backdrop-filter: blur(5px);
}

.transparent-input::placeholder {
    color: rgba(255, 255, 255, 0.7) !important;
}

.transparent-input:focus {
    background: rgba(255, 255, 255, 0.2) !important;
    border-color: rgba(255, 255, 255, 0.5) !important;
    box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.25) !important;
}

/* Transparent Input Groups */
.transparent-input-group {
    background: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
    color: white !important;
    backdrop-filter: blur(5px);
}

/* Card Body */
.login-card-body {
    background: transparent !important;
    color: white;
}

/* Form Labels */
.form-group label {
    color: white !important;
    font-weight: 500;
}

/* Checkbox Styling */
.icheck-primary input[type="checkbox"] + label::before {
    background: rgba(255, 255, 255, 0.1) !important;
    border: 1px solid rgba(255, 255, 255, 0.3) !important;
}

.icheck-primary input[type="checkbox"]:checked + label::before {
    background: #007bff !important;
    border-color: #007bff !important;
}

/* Button Styling */
.btn-primary {
    background: linear-gradient(45deg, #007bff, #0056b3) !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3) !important;
    transition: all 0.3s ease !important;
}

.btn-primary:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4) !important;
}

/* Login Box Positioning */
.login-box {
    width: 100%;
    max-width: 400px;
    margin: 0 auto;
}

/* Responsive Design */
@media (max-width: 768px) {
    .login-container {
        padding: 10px;
    }
    
    .transparent-card {
        margin: 10px;
    }
}

/* Animation for form elements */
.transparent-input,
.transparent-input-group,
.transparent-card {
    transition: all 0.3s ease;
}

/* Hover effects */
.transparent-input:hover {
    background: rgba(255, 255, 255, 0.15) !important;
}

.transparent-input-group:hover {
    background: rgba(255, 255, 255, 0.15) !important;
}

/* Dropdown Options Styling Only */
.transparent-input option {
    background: rgba(0, 0, 0, 0.9) !important;
    color: white !important;
    padding: 10px;
}

select.transparent-input option:checked,
select.transparent-input option:hover {
    background: rgba(0, 0, 0, 0.9) !important;
    color: white !important;
}
</style>

</body>
</html>
