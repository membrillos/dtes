<?php
session_start();
include('./db_connect.php');
ob_start();
// Load system settings
$system = $conn->query("SELECT * FROM system_settings")->fetch_array();
foreach($system as $k => $v){
  $_SESSION['system'][$k] = $v;
}
ob_end_flush();
?>
<?php include 'header.php' ?>
<body class="hold-transition login-page">
  <div class="background-overlay"></div>
  <div class="login-container">
    <h2 class="text-center text-white mb-4"><b><?php echo $_SESSION['system']['name'] ?> - Sign Up</b></h2>
    <div class="login-box">
      <div class="card transparent-card">
        <div class="card-body login-card-body">
          <form id="signup-form">
            <div class="form-group">
              <label class="text-white">I am a</label>
              <select name="role" id="role" class="custom-select custom-select-sm transparent-input" required>
                <option value="student">Student</option>
                <option value="faculty">Faculty</option>
                <option value="admin">Admin</option>
              </select>
            </div>

            <div class="form-row">
              <div class="form-group col-md-6">
                <input type="text" class="form-control transparent-input" name="firstname" placeholder="First name" required>
              </div>
              <div class="form-group col-md-6">
                <input type="text" class="form-control transparent-input" name="lastname" placeholder="Last name" required>
              </div>
            </div>

            <div class="form-group">
              <input type="email" class="form-control transparent-input" name="email" placeholder="Email" required>
            </div>

            <div class="form-group">
              <input type="password" class="form-control transparent-input" name="password" placeholder="Password" required>
            </div>

            <div class="form-group">
              <input type="text" class="form-control transparent-input" name="school_id" id="school_id_field" placeholder="School/Student/Employee ID" required>
            </div>


           <style>
  #class-wrapper label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #f8f9fa; /* keep white label */
  }

  #class-wrapper select {
    width: 100%;
    padding: 5px 10px;
    font-size: 16px;
    border-radius: 5px;
    border: 1px solid #ccc;
    background-color: #808080; /* solid gray background */
    color: #fff;
    outline: none;
    transition: 0.3s ease;
    height: 38px;         /* same height as text inputs */
    line-height: 1.5;
    box-sizing: border-box;
  }

  #class-wrapper select:focus {
    border-color: #007bff;
    box-shadow: 0 0 4px #007bff;
  }

  #class-wrapper option {
    background-color: #808080; /* dropdown list background in gray */
    color: #fff;              /* text color white */
  }

  /* Fix for "I am a" dropdown options only */
#role option {
  background-color: #fff !important;
  color: #333 !important;
}
  
</style>

<div class="form-group" id="class-wrapper">
  <label class="text-white">Class (for Students)</label>
  <select name="class_id" class="custom-select custom-select-sm transparent-input" required>
    <option value="">Select class</option>
    <?php
      $classes = $conn->query("SELECT id, CONCAT(curriculum,' ',level,' - ',section) as name FROM class_list");
      while($row = $classes->fetch_assoc()):
    ?>
      <option value="<?php echo $row['id'] ?>"><?php echo htmlspecialchars($row['name']) ?></option>
    <?php endwhile; ?>
  </select>
</div>


            <div class="d-flex justify-content-between">
              <a href="login.php" class="btn btn-secondary">Back to Login</a>
              <button type="submit" class="btn btn-primary">Create Account</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
  $(function(){
    function toggleClassField(){
      const role = $('#role').val();
      const isStudent = role === 'student';
      const isAdmin = role === 'admin';
      
      // Toggle class field for students only
      $('#class-wrapper').toggle(isStudent);
      $('#class-wrapper select').prop('required', isStudent);
      
      // Update school ID field placeholder and label based on role
      const schoolIdField = $('#school_id_field');
      if(isStudent) {
        schoolIdField.attr('placeholder', 'Student ID');
      } else if(isAdmin) {
        schoolIdField.attr('placeholder', 'Admin ID');
      } else {
        schoolIdField.attr('placeholder', 'Employee ID');
      }
    }
    toggleClassField();
    $('#role').on('change', toggleClassField);

    $('#signup-form').on('submit', function(e){
      e.preventDefault();
      start_load();
      $(this).find('.alert').remove();
      const role = $('#role').val();
      let action;
      if(role === 'student') {
        action = 'signup_student';
      } else if(role === 'faculty') {
        action = 'signup_faculty';
      } else if(role === 'admin') {
        action = 'signup_admin';
      }
      
      // Get form data and add role
      const formData = $(this).serialize();
      const dataWithRole = formData + '&role=' + role;
      
      $.ajax({
        url: 'ajax.php?action='+action,
        method: 'POST',
        data: dataWithRole,
        error: err => {
          console.log(err);
          end_load();
          $('#signup-form').prepend('<div class="alert alert-danger">Something went wrong. Please try again.</div>');
        },
        success: function(resp){
          console.log('Response:', resp);
          if(resp == 1){
            // Redirect to login page after successful signup
            location.href = 'login.php?msg=Account created successfully! Please login.';
          } else if(resp == 2){
            $('#signup-form').prepend('<div class="alert alert-danger">Email already exists.</div>');
            end_load();
          } else if(resp == 3){
            $('#signup-form').prepend('<div class="alert alert-danger">School ID already exists.</div>');
            end_load();
          } else if(resp == 4){
            $('#signup-form').prepend('<div class="alert alert-danger">Missing required fields. Please fill all fields.</div>');
            end_load();
          } else if(resp == 5){
            $('#signup-form').prepend('<div class="alert alert-danger">Database error. Please try again.</div>');
            end_load();
          } else {
            $('#signup-form').prepend('<div class="alert alert-danger">Unable to create account. Response: ' + resp + '</div>');
            end_load();
          }
        }
      })
    })
  })
  </script>

  <style>
  body { background-image: url('./assets/uploads/dtcbuilding.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed; min-height: 100vh; position: relative; }
  .background-overlay { position: fixed; top:0; left:0; width:100%; height:100%; background: linear-gradient(135deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 100%); z-index:1; }
  .login-container { position: relative; z-index: 2; min-height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 20px; }
  .transparent-card { background: rgba(255,255,255,0.1)!important; backdrop-filter: blur(10px); border:1px solid rgba(255,255,255,0.2); box-shadow: 0 8px 32px rgba(0,0,0,0.3); border-radius:15px; }
  .transparent-input { background: rgba(255,255,255,0.1)!important; border: 1px solid rgba(255,255,255,0.3)!important; color: white!important; backdrop-filter: blur(5px); }
  .transparent-input::placeholder { color: rgba(255, 255, 255, 0.7)!important; }
  .transparent-input:focus { background: rgba(220, 228, 221, 0.2)!important; border-color: rgba(255,255,255,0.5)!important; box-shadow: 0 0 0 0.2rem rgba(215, 218, 216, 0.25)!important; }
  .login-card-body { background: transparent!important; color:white; }
  .btn-primary { background: linear-gradient(45deg, #007bff, #0056b3)!important; border:none!important; box-shadow: 0 4px 15px rgba(0,123,255,0.3)!important; }
  .btn-primary:hover { transform: translateY(-2px)!important; box-shadow: 0 6px 20px rgba(0,123,255,0.4)!important; }
  .login-box { width:100%; max-width: 480px; margin: 0 auto; }
  label { color:white!important; font-weight: 500; }
  </style>
<?php include 'footer.php' ?>
</body>
</html>

