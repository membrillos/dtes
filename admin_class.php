<?php
if (!isset($_SESSION)) {
    session_start();
}
ini_set('display_errors', 1);
class Action {
	private $db;

	public function __construct() {
		ob_start();
   	include 'db_connect.php';

    $this->db = $conn;
	}
	function __destruct() {
	    $this->db->close();
	    ob_end_flush();
	}

	function login(){
    extract($_POST);
    $type = array("id","users","faculty_list","student_list");
    $type2 = array("id","admin","faculty","student");
    error_log("Login type received: " . (isset($login) ? $login : 'not set'));
    if(!isset($login) || !isset($type[$login])){
        error_log("Invalid login type: " . (isset($login) ? $login : 'not set'));
        return 0;
    }
    $table = $type[$login];
    error_log("Using table: " . $table);
    $query = "SELECT *,concat(firstname,' ',lastname) as name FROM {$table} where email = '".$email."' and password = '".md5($password)."'";
    error_log("Login query: " . $query);
    $qry = $this->db->query($query);
    error_log("Number of rows found: " . $qry->num_rows);
    if($qry->num_rows > 0){
        foreach ($qry->fetch_array() as $key => $value) {
            if($key != 'password' && !is_numeric($key))
                $_SESSION['login_'.$key] = $value;
        }
        $_SESSION['login_type'] = $login;
        $_SESSION['login_view_folder'] = $type2[$login].'/';
        $academic = $this->db->query("SELECT * FROM academic_list where is_default = 1 ");
        if($academic->num_rows > 0){
            foreach($academic->fetch_array() as $k => $v){
                if(!is_numeric($k))
                    $_SESSION['academic'][$k] = $v;
            }
        }
        return 1; // ADD THIS LINE - SUCCESS
    }
    return 0; // ADD THIS LINE - FAILURE
}
	function logout(){
		session_destroy();
		foreach ($_SESSION as $key => $value) {
			unset($_SESSION[$key]);
		}
		header("location:login.php");
	}
	function login2(){
		extract($_POST);
			$qry = $this->db->query("SELECT *,concat(lastname,', ',firstname,' ',middlename) as name FROM students where student_code = '".$student_code."' ");
		if($qry->num_rows > 0){
			foreach ($qry->fetch_array() as $key => $value) {
				if($key != 'password' && !is_numeric($key))
					$_SESSION['rs_'.$key] = $value;
			}
				return 1;
		}else{
			return 3;
		}
	}
	function save_user(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass','password')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if(!empty($password)){
					$data .= ", password=md5('$password') ";

		}
		$check = $this->db->query("SELECT * FROM users where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO users set $data");
		}else{
			$save = $this->db->query("UPDATE users set $data where id = $id");
		}

		if($save){
			return 1;
		}
	}
	function signup(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass')) && !is_numeric($k)){
				if($k =='password'){
					if(empty($v))
						continue;
					$v = md5($v);

				}
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}

		$check = $this->db->query("SELECT * FROM users where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO users set $data");

		}else{
			$save = $this->db->query("UPDATE users set $data where id = $id");
		}

		if($save){
			if(empty($id))
				$id = $this->db->insert_id;
			foreach ($_POST as $key => $value) {
				if(!in_array($key, array('id','cpass','password')) && !is_numeric($key))
					$_SESSION['login_'.$key] = $value;
			}
					$_SESSION['login_id'] = $id;
				if(isset($_FILES['img']) && !empty($_FILES['img']['tmp_name']))
					$_SESSION['login_avatar'] = $fname;
			return 1;
		}
	}

	// Self-service signup for Students
	function signup_student(){
		extract($_POST);
		// Debug: Log the received data
		error_log("Signup Student - POST data: " . print_r($_POST, true));
		
		// Basic required fields: firstname, lastname, email, password, school_id, class_id
		// Check duplicate email
		$checkEmail = $this->db->query("SELECT id FROM student_list where email ='$email'")->num_rows;
		if($checkEmail > 0){
			return 2; // email exists
		}
		// Check duplicate school_id
		$checkSid = $this->db->query("SELECT id FROM student_list where school_id ='$school_id'")->num_rows;
		if($checkSid > 0){
			return 3; // school id exists
		}
		// Build insert
		$data = " firstname='$firstname' ";
		$data .= ", lastname='$lastname' ";
		$data .= ", email='$email' ";
		$data .= ", school_id='$school_id' ";
		$data .= ", class_id='$class_id' ";
		$data .= ", password=md5('$password') ";
		$save = $this->db->query("INSERT INTO student_list set $data");
		if($save){
			$id = $this->db->insert_id;
			error_log("Student signup successful - ID: $id");
		} else {
			error_log("Student signup failed - DB error: " . $this->db->error);
			return 5; // database error
		}
		return 1;
	}

	// Self-service signup for Faculty
	function signup_faculty(){
		extract($_POST);
		// Required: firstname, lastname, email, password, school_id
		$checkEmail = $this->db->query("SELECT id FROM faculty_list where email ='$email'")->num_rows;
		if($checkEmail > 0){
			return 2; // email exists
		}
		$checkSid = $this->db->query("SELECT id FROM faculty_list where school_id ='$school_id'")->num_rows;
		if($checkSid > 0){
			return 3; // school id exists
		}
		$data = " firstname='$firstname' ";
		$data .= ", lastname='$lastname' ";
		$data .= ", email='$email' ";
		$data .= ", school_id='$school_id' ";
		$data .= ", password=md5('$password') ";
		$save = $this->db->query("INSERT INTO faculty_list set $data");
		if($save){
			$id = $this->db->insert_id;
			return 1;
		}
	}

	// Self-service signup for Admin
	function signup_admin(){
		extract($_POST);
		// Required: firstname, lastname, email, password, school_id
		$checkEmail = $this->db->query("SELECT id FROM users where email ='$email'")->num_rows;
		if($checkEmail > 0){
			return 2; // email exists
		}
		$checkSid = $this->db->query("SELECT id FROM users where school_id ='$school_id'")->num_rows;
		if($checkSid > 0){
			return 3; // school id exists
		}
		$data = " firstname='$firstname' ";
		$data .= ", lastname='$lastname' ";
		$data .= ", email='$email' ";
		$data .= ", school_id='$school_id' ";
		$data .= ", password=md5('$password') ";
		$save = $this->db->query("INSERT INTO users set $data");
		if($save){
			$id = $this->db->insert_id;
			return 1;
		}
	}

	// Faculty consultation management
	function confirm_consultation(){
		if(!isset($_SESSION['login_id'])) return 0;
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];

		$status = '';
		switch($action) {
			case 'confirm':
				$status = 'confirmed';
				break;
			case 'cancel':
				$status = 'cancelled';
				break;
			case 'complete':
				$status = 'completed';
				break;
			default:
				return 0;
		}

		$update = $this->db->query("UPDATE consultation SET status = '$status' WHERE id = $consultation_id AND faculty_id = $faculty_id");
		if($update){
			return 1;
		}
		return 0;
	}

	// Accept consultation request
	function accept_consultation(){
		if(!isset($_SESSION['login_id'])) return 0;
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];

		$update = $this->db->query("UPDATE consultation SET status = 'accepted' WHERE id = $consultation_id AND faculty_id = $faculty_id AND status = 'scheduled'");
		if($update){
			return 1;
		}
		return 0;
	}

	// Confirm attendance
	function confirm_attendance(){
		if(!isset($_SESSION['login_id'])) return 0;
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];

		$update = $this->db->query("UPDATE consultation SET status = 'confirmed' WHERE id = $consultation_id AND faculty_id = $faculty_id AND status = 'accepted'");
		if($update){
			return 1;
		}
		return 0;
	}

	// Mark as attended
	function mark_attended(){
		if(!isset($_SESSION['login_id'])) return 0;
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];

		$update = $this->db->query("UPDATE consultation SET status = 'attended' WHERE id = $consultation_id AND faculty_id = $faculty_id AND status = 'confirmed'");
		if($update){
			return 1;
		}
		return 0;
	}

	// Mark as completed
	function mark_completed(){
		if(!isset($_SESSION['login_id'])) return 0;
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];

		$update = $this->db->query("UPDATE consultation SET status = 'completed' WHERE id = $consultation_id AND faculty_id = $faculty_id AND status = 'attended'");
		if($update){
			return 1;
		}
		return 0;
	}

	// Professional development tracking
	function add_training(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$certificate_file = '';
		if(isset($_FILES['certificate_file']) && $_FILES['certificate_file']['error'] == 0){
			$allowed = array('pdf', 'jpg', 'jpeg', 'png');
			$filename = $_FILES['certificate_file']['name'];
			$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
			
			if(in_array($ext, $allowed)){
				$new_filename = time() . '_' . $filename;
				$upload_path = 'uploads/certificates/';
				
				// Create directory if it doesn't exist
				if(!is_dir($upload_path)){
					mkdir($upload_path, 0777, true);
				}
				
				if(move_uploaded_file($_FILES['certificate_file']['tmp_name'], $upload_path . $new_filename)){
					$certificate_file = $new_filename;
				}
			}
		}
		
		$data = " faculty_id = $faculty_id ";
		$data .= ", training_title = '$training_title' ";
		$data .= ", training_date = '$training_date' ";
		$data .= ", duration_hours = $duration_hours ";
		$data .= ", training_type = '$training_type' ";
		$data .= ", status = '$status' ";
		$data .= ", description = '$description' ";
		if($certificate_file != ''){
			$data .= ", certificate_file = '$certificate_file' ";
		}
		
		$save = $this->db->query("INSERT INTO professional_development SET $data");
		if($save){
			return 1;
		}
		return 0;
	}

	function get_training(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$get = $this->db->query("SELECT * FROM professional_development WHERE id = $training_id AND faculty_id = $faculty_id");
		if($get->num_rows > 0){
			$data = $get->fetch_assoc();
			return json_encode($data);
		}
		return false;
	}

	function delete_training(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		// Get current certificate file to delete
		$get = $this->db->query("SELECT certificate_file FROM professional_development WHERE id = $training_id AND faculty_id = $faculty_id");
		if($get->num_rows > 0){
			$data = $get->fetch_assoc();
			if($data['certificate_file'] && file_exists('uploads/certificates/' . $data['certificate_file'])){
				unlink('uploads/certificates/' . $data['certificate_file']);
			}
		}
		
		$delete = $this->db->query("DELETE FROM professional_development WHERE id = $training_id AND faculty_id = $faculty_id");
		if($delete) {
			return 1;
		}
		return 0;
	}

	function update_training(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$certificate_file = '';
		if(isset($_FILES['certificate_file']) && $_FILES['certificate_file']['error'] == 0){
			$allowed = array('pdf', 'jpg', 'jpeg', 'png');
			$filename = $_FILES['certificate_file']['name'];
			$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
			
			if(in_array($ext, $allowed)){
				$new_filename = time() . '_' . $filename;
				$upload_path = 'uploads/certificates/';
				
				// Create directory if it doesn't exist
				if(!is_dir($upload_path)){
					mkdir($upload_path, 0777, true);
				}
				
				// Delete old certificate file if exists
				$get = $this->db->query("SELECT certificate_file FROM professional_development WHERE id = $id AND faculty_id = $faculty_id");
				if($get->num_rows > 0){
					$data = $get->fetch_assoc();
					if($data['certificate_file'] && file_exists('uploads/certificates/' . $data['certificate_file'])){
						unlink('uploads/certificates/' . $data['certificate_file']);
					}
				}
				
				if(move_uploaded_file($_FILES['certificate_file']['tmp_name'], $upload_path . $new_filename)){
					$certificate_file = $new_filename;
				}
			}
		}
		
		$data = " training_title = '$training_title' ";
		$data .= ", training_date = '$training_date' ";
		$data .= ", duration_hours = $duration_hours ";
		$data .= ", training_type = '$training_type' ";
		$data .= ", status = '$status' ";
		$data .= ", description = '$description' ";
		if($certificate_file != ''){
			$data .= ", certificate_file = '$certificate_file' ";
		}
		
		$update = $this->db->query("UPDATE professional_development SET $data WHERE id = $id AND faculty_id = $faculty_id");
		if($update){
			return 1;
		}
		return 0;
	}

	function update_user(){
		extract($_POST);
		$data = "";
		$type = array("","users","faculty_list","student_list");
	foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass','table','password')) && !is_numeric($k)){
				
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		$check = $this->db->query("SELECT * FROM {$type[$_SESSION['login_type']]} where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		if(!empty($password))
			$data .= " ,password=md5('$password') ";
		if(empty($id)){
			$save = $this->db->query("INSERT INTO {$type[$_SESSION['login_type']]} set $data");
		}else{
			echo "UPDATE {$type[$_SESSION['login_type']]} set $data where id = $id";
			$save = $this->db->query("UPDATE {$type[$_SESSION['login_type']]} set $data where id = $id");
		}

		if($save){
			foreach ($_POST as $key => $value) {
				if($key != 'password' && !is_numeric($key))
					$_SESSION['login_'.$key] = $value;
			}
			if(isset($_FILES['img']) && !empty($_FILES['img']['tmp_name']))
					$_SESSION['login_avatar'] = $fname;
			return 1;
		}
	}
	function delete_user(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM users where id = ".$id);
		if($delete)
			return 1;
	}
	function save_system_settings(){
		extract($_POST);
		$data = '';
		foreach($_POST as $k => $v){
			if(!is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if($_FILES['cover']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['cover']['name'];
			$move = move_uploaded_file($_FILES['cover']['tmp_name'],'../assets/uploads/'. $fname);
			$data .= ", cover_img = '$fname' ";

		}
		$chk = $this->db->query("SELECT * FROM system_settings");
		if($chk->num_rows > 0){
			$save = $this->db->query("UPDATE system_settings set $data where id =".$chk->fetch_array()['id']);
		}else{
			$save = $this->db->query("INSERT INTO system_settings set $data");
		}
		if($save){
			foreach($_POST as $k => $v){
				if(!is_numeric($k)){
					$_SESSION['system'][$k] = $v;
				}
			}
			if($_FILES['cover']['tmp_name'] != ''){
				$_SESSION['system']['cover_img'] = $fname;
			}
			return 1;
		}
	}
	function save_image(){
		extract($_FILES['file']);
		if(!empty($tmp_name)){
			$fname = strtotime(date("Y-m-d H:i"))."_".(str_replace(" ","-",$name));
			$move = move_uploaded_file($tmp_name,'assets/uploads/'. $fname);
			$protocol = strtolower(substr($_SERVER["SERVER_PROTOCOL"],0,5))=='https'?'https':'http';
			$hostName = $_SERVER['HTTP_HOST'];
			$path =explode('/',$_SERVER['PHP_SELF']);
			$currentPath = '/'.$path[1]; 
			if($move){
				return $protocol.'://'.$hostName.$currentPath.'/assets/uploads/'.$fname;
			}
		}
	}
	function save_subject(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','user_ids','teachers')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		$chk = $this->db->query("SELECT * FROM subject_list where code = '$code' and id != '{$id}' ")->num_rows;
		if($chk > 0){
			return 2;
		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO subject_list set $data");
			if($save){
				$id = $this->db->insert_id;
			}
		}else{
			$save = $this->db->query("UPDATE subject_list set $data where id = $id");
		}
		if($save){
			// Save teachers assignments
			if(isset($teachers)){
				// Clear existing assignments
				$this->db->query("DELETE FROM subject_teachers WHERE subject_id = $id");
				// Parse teachers string (comma separated teacher IDs or names)
				$teacher_list = explode(',', $teachers);
				foreach($teacher_list as $teacher){
					$teacher = trim($teacher);
					if(empty($teacher)) continue;
					// Find teacher id by name or id
					$teacher_id = 0;
					if(is_numeric($teacher)){
						$teacher_id = intval($teacher);
					} else {
						// Try to find teacher by name (firstname lastname)
						$name_parts = explode(' ', $teacher);
						if(count($name_parts) >= 2){
							$firstname = $this->db->real_escape_string($name_parts[0]);
							$lastname = $this->db->real_escape_string($name_parts[1]);
							$res = $this->db->query("SELECT id FROM faculty_list WHERE firstname = '$firstname' AND lastname = '$lastname' LIMIT 1");
							if($res && $res->num_rows > 0){
								$teacher_id = $res->fetch_assoc()['id'];
							}
						}
					}
					if($teacher_id > 0){
						$this->db->query("INSERT INTO subject_teachers (subject_id, teacher_id) VALUES ($id, $teacher_id)");
					}
				}
			}
			return 1;
		}
	}
	function delete_subject(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM subject_list where id = $id");
		if($delete){
			return 1;
		}
	}
	function save_class(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','user_ids')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		$chk = $this->db->query("SELECT * FROM class_list where (".str_replace(",",'and',$data).") and id != '{$id}' ")->num_rows;
		if($chk > 0){
			return 2;
		}
		if(isset($user_ids)){
			$data .= ", user_ids='".implode(',',$user_ids)."' ";
		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO class_list set $data");
		}else{
			$save = $this->db->query("UPDATE class_list set $data where id = $id");
		}
		if($save){
			return 1;
		}
	}
	function delete_class(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM class_list where id = $id");
		if($delete){
			return 1;
		}
	}
	function save_academic(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','user_ids')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		$chk = $this->db->query("SELECT * FROM academic_list where (".str_replace(",",'and',$data).") and id != '{$id}' ")->num_rows;
		if($chk > 0){
			return 2;
		}
		$hasDefault = $this->db->query("SELECT * FROM academic_list where is_default = 1")->num_rows;
		if($hasDefault == 0){
			$data .= " , is_default = 1 ";
		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO academic_list set $data");
		}else{
			$save = $this->db->query("UPDATE academic_list set $data where id = $id");
		}
		if($save){
			return 1;
		}
	}
	function delete_academic(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM academic_list where id = $id");
		if($delete){
			return 1;
		}
	}
	function make_default(){
		extract($_POST);
		$update= $this->db->query("UPDATE academic_list set is_default = 0");
		$update1= $this->db->query("UPDATE academic_list set is_default = 1 where id = $id");
		$qry = $this->db->query("SELECT * FROM academic_list where id = $id")->fetch_array();
		if($update && $update1){
			foreach($qry as $k =>$v){
				if(!is_numeric($k))
					$_SESSION['academic'][$k] = $v;
			}

			return 1;
		}
	}


	function save_question(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','user_ids')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		
		if(empty($id)){
			$lastOrder= $this->db->query("SELECT * FROM question_list where academic_id = $academic_id order by abs(order_by) desc limit 1");
			$lastOrder = $lastOrder->num_rows > 0 ? $lastOrder->fetch_array()['order_by'] + 1 : 0;
			$data .= ", order_by='$lastOrder' ";
			$save = $this->db->query("INSERT INTO question_list set $data");
		}else{
			$save = $this->db->query("UPDATE question_list set $data where id = $id");
		}
		if($save){
			return 1;
		}
	}
	function delete_question(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM question_list where id = $id");
		if($delete){
			return 1;
		}
	}
	function save_question_order(){
		extract($_POST);
		$data = "";
		foreach($qid as $k => $v){
			$update[] = $this->db->query("UPDATE question_list set order_by = $k where id = $v");
		}
		if(isset($update) && count($update)){
			return 1;
		}
	}
	function save_faculty(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass','password')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if(!empty($password)){
					$data .= ", password=md5('$password') ";

		}
		$check = $this->db->query("SELECT * FROM faculty_list where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		$check = $this->db->query("SELECT * FROM faculty_list where school_id ='$school_id' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 3;
			exit;
		}
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO faculty_list set $data");
		}else{
			$save = $this->db->query("UPDATE faculty_list set $data where id = $id");
		}

		if($save){
			return 1;
		}
	}
	function delete_faculty(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM faculty_list where id = ".$id);
		if($delete)
			return 1;
	}
	function save_student(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass','password')) && !is_numeric($k)){
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if(!empty($password)){
					$data .= ", password=md5('$password') ";

		}
		$check = $this->db->query("SELECT * FROM student_list where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = strtotime(date('y-m-d H:i')).'_'.$_FILES['img']['name'];
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO student_list set $data");
		}else{
			$save = $this->db->query("UPDATE student_list set $data where id = $id");
		}

		if($save){
			return 1;
		}
	}
	function delete_student(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM student_list where id = ".$id);
		if($delete)
			return 1;
	}
	function save_task(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id')) && !is_numeric($k)){
				if($k == 'description')
					$v = htmlentities(str_replace("'","&#x2019;",$v));
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO task_list set $data");
		}else{
			$save = $this->db->query("UPDATE task_list set $data where id = $id");
		}
		if($save){
			return 1;
		}
	}
	function delete_task(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM task_list where id = $id");
		if($delete){
			return 1;
		}
	}
	function save_progress(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id')) && !is_numeric($k)){
				if($k == 'progress')
					$v = htmlentities(str_replace("'","&#x2019;",$v));
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if(!isset($is_complete))
			$data .= ", is_complete=0 ";
		if(empty($id)){
			$save = $this->db->query("INSERT INTO task_progress set $data");
		}else{
			$save = $this->db->query("UPDATE task_progress set $data where id = $id");
		}
		if($save){
		if(!isset($is_complete))
			$this->db->query("UPDATE task_list set status = 1 where id = $task_id ");
		else
			$this->db->query("UPDATE task_list set status = 2 where id = $task_id ");
			return 1;
		}
	}
	function delete_progress(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM task_progress where id = $id");
		if($delete){
			return 1;
		}
	}
	function save_restriction(){
		extract($_POST);
		$filtered = implode(",",array_filter($rid));
		if(!empty($filtered))
			$this->db->query("DELETE FROM restriction_list where id not in ($filtered) and academic_id = $academic_id");
		else
			$this->db->query("DELETE FROM restriction_list where  academic_id = $academic_id");
		foreach($rid as $k => $v){
			$data = " academic_id = $academic_id ";
			$data .= ", faculty_id = {$faculty_id[$k]} ";
			$data .= ", class_id = {$class_id[$k]} ";
			$data .= ", subject_id = {$subject_id[$k]} ";
			if(empty($v)){
				$save[] = $this->db->query("INSERT INTO restriction_list set $data ");
			}else{
				$save[] = $this->db->query("UPDATE restriction_list set $data where id = $v ");
			}
		}
			return 1;
	}public function save_evaluation(){
    extract($_POST);
    
    // Check if all required fields are present
    if(!isset($faculty_id) || !isset($subject_id) || !isset($class_id) || !isset($academic_id)){
        error_log("Missing required fields: faculty_id=$faculty_id, subject_id=$subject_id, class_id=$class_id, academic_id=$academic_id");
        return "Missing required fields";
    }

    $student_id = $_SESSION['login_id'];
    
    // Debug logging
    error_log("Saving evaluation - Student: $student_id, Faculty: $faculty_id, Subject: $subject_id, Class: $class_id");
    
    // Check if evaluation already exists for this student, faculty, subject, and academic year
    $check = $this->db->query("SELECT * FROM evaluation_list WHERE student_id = '$student_id' AND faculty_id = '$faculty_id' AND subject_id = '$subject_id' AND academic_id = '$academic_id'");
    
    if($check->num_rows > 0){
        // Update existing evaluation
        $eval = $check->fetch_assoc();
        $evaluation_id = $eval['evaluation_id'];
        
        // Update evaluation details - FIXED: removed restriction_id since it's not in student form
        $update_eval = $this->db->query("UPDATE evaluation_list SET 
            strengths = '".$this->db->real_escape_string($strengths ?? '')."',
            improvements = '".$this->db->real_escape_string($improvements ?? '')."',
            comments = '".$this->db->real_escape_string($comments ?? '')."',
            overall_satisfaction = '".($overall_satisfaction ?? 0)."',
            recommend = '".($recommend ?? '')."',
            date_taken = NOW() 
            WHERE evaluation_id = '$evaluation_id'");
        
        if($update_eval){
            // Delete existing answers
            $this->db->query("DELETE FROM evaluation_answers WHERE evaluation_id = '$evaluation_id'");
            
            // Save new answers
            if(isset($qid) && isset($rate)){
                foreach($qid as $k => $question_id){
                    if(isset($rate[$question_id])){
                        $rating = $rate[$question_id];
                        $this->db->query("INSERT INTO evaluation_answers (evaluation_id, question_id, rate) VALUES ('$evaluation_id', '$question_id', '$rating')");
                    }
                }
            }
            error_log("Evaluation UPDATED successfully: ID $evaluation_id");
            return 1;
        } else {
            $error = "Error updating evaluation: ".$this->db->error;
            error_log($error);
            return $error;
        }
    } else {
        // Insert new evaluation - FIXED: removed restriction_id from INSERT
        $insert_eval = $this->db->query("INSERT INTO evaluation_list (student_id, faculty_id, subject_id, class_id, academic_id, strengths, improvements, comments, overall_satisfaction, recommend, date_taken) VALUES (
            '$student_id',
            '$faculty_id',
            '$subject_id',
            '$class_id',
            '$academic_id',
            '".$this->db->real_escape_string($strengths ?? '')."',
            '".$this->db->real_escape_string($improvements ?? '')."',
            '".$this->db->real_escape_string($comments ?? '')."',
            '".($overall_satisfaction ?? 0)."',
            '".($recommend ?? '')."',
            NOW()
        )");
        
        if($insert_eval){
            $evaluation_id = $this->db->insert_id;
            
            // Save answers
            if(isset($qid) && isset($rate)){
                foreach($qid as $k => $question_id){
                    if(isset($rate[$question_id])){
                        $rating = $rate[$question_id];
                        $this->db->query("INSERT INTO evaluation_answers (evaluation_id, question_id, rate) VALUES ('$evaluation_id', '$question_id', '$rating')");
                    }
                }
            }
            error_log("Evaluation INSERTED successfully: ID $evaluation_id");
            return 1;
        } else {
            $error = "Error inserting evaluation: ".$this->db->error;
            error_log($error);
            return $error;
        }
    }
}
	function get_faculty_classes(){
		extract($_POST);
		$data = array();
		$get = $this->db->query("SELECT c.id,concat(c.curriculum,' ',c.level,' - ',c.section) as class,s.id as sid,concat(s.code,' - ',s.subject) as subj FROM restriction_list r inner join class_list c on c.id = r.class_id inner join subject_list s on s.id = r.subject_id where r.faculty_id = {$fid} and academic_id = {$_SESSION['academic']['id']} ");
		while($row= $get->fetch_assoc()){
			$data[]=$row;
		}
		return json_encode($data);

	}
	function get_report(){
		extract($_POST);
		$data = array();
		$get = $this->db->query("SELECT * FROM evaluation_answers where evaluation_id in (SELECT evaluation_id FROM evaluation_list where academic_id = {$_SESSION['academic']['id']} and faculty_id = $faculty_id and subject_id = $subject_id and class_id = $class_id ) ");
		$answered = $this->db->query("SELECT * FROM evaluation_list where academic_id = {$_SESSION['academic']['id']} and faculty_id = $faculty_id and subject_id = $subject_id and class_id = $class_id");
			$rate = array();
		while($row = $get->fetch_assoc()){
			if(!isset($rate[$row['question_id']][$row['rate']]))
			$rate[$row['question_id']][$row['rate']] = 0;
			$rate[$row['question_id']][$row['rate']] += 1;

		}
		// $data[]= $row;
		$ta = $answered->num_rows;
		$r = array();
		foreach($rate as $qk => $qv){
			foreach($qv as $rk => $rv){
			$r[$qk][$rk] =($rate[$qk][$rk] / $ta) *100;
		}
		}
	$data['tse'] = $ta;
	$data['data'] = $r;
		
		return json_encode($data);

	}
	
	// Development Plans Management
	function add_development_plan(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$data = " faculty_id = $faculty_id ";
		$data .= ", plan_title = '".$this->db->real_escape_string($plan_title)."' ";
		$data .= ", category = '$category' ";
		$data .= ", priority = '$priority' ";
		$data .= ", target_date = '$target_date' ";
		$data .= ", description = '".$this->db->real_escape_string($description)."' ";
		$data .= ", action_steps = '".$this->db->real_escape_string($action_steps)."' ";
		$data .= ", success_criteria = '".$this->db->real_escape_string($success_criteria)."' ";
		$data .= ", evaluation_related = $evaluation_related ";
		$data .= ", consultation_related = $consultation_related ";
		
		$save = $this->db->query("INSERT INTO development_plans SET $data");
		if($save){
			return 1;
		}
		return 0;
	}

	function get_development_plan(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$get = $this->db->query("SELECT * FROM development_plans WHERE id = $plan_id AND faculty_id = $faculty_id");
		if($get->num_rows > 0){
			$data = $get->fetch_assoc();
			return json_encode($data);
		}
		return false;
	}

	function update_development_plan(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$data = " plan_title = '".$this->db->real_escape_string($plan_title)."' ";
		$data .= ", category = '$category' ";
		$data .= ", priority = '$priority' ";
		$data .= ", target_date = '$target_date' ";
		$data .= ", description = '".$this->db->real_escape_string($description)."' ";
		$data .= ", action_steps = '".$this->db->real_escape_string($action_steps)."' ";
		$data .= ", success_criteria = '".$this->db->real_escape_string($success_criteria)."' ";
		$data .= ", status = '$status' ";
		$data .= ", progress = $progress ";
		
		$update = $this->db->query("UPDATE development_plans SET $data WHERE id = $id AND faculty_id = $faculty_id");
		if($update){
			return 1;
		}
		return 0;
	}

	function update_plan_progress(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$data = " progress = $progress ";
		$data .= ", status = '$status' ";
		if(isset($progress_notes) && !empty($progress_notes)){
			$data .= ", progress_notes = '".$this->db->real_escape_string($progress_notes)."' ";
		}
		
		$update = $this->db->query("UPDATE development_plans SET $data WHERE id = $id AND faculty_id = $faculty_id");
		if($update){
			return 1;
		}
		return 0;
	}

	function delete_development_plan(){
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		$delete = $this->db->query("DELETE FROM development_plans WHERE id = $plan_id AND faculty_id = $faculty_id");
		if($delete) {
			return 1;
		}
		return 0;
	}

	function create_development_plan_from_consultation(){
		if(!isset($_SESSION['login_id'])) return 0;
		extract($_POST);
		$faculty_id = $_SESSION['login_id'];
		
		// Get consultation details
		$get_consultation = $this->db->query("SELECT * FROM consultation WHERE id = $consultation_id AND faculty_id = $faculty_id");
		if($get_consultation->num_rows > 0){
			$consultation = $get_consultation->fetch_assoc();
			
			// Determine category based on meeting type
			$category = 'professional_development';
			switch($consultation['meeting_type']) {
				case 'performance_review':
					$category = 'teaching_methods';
					break;
				case 'improvement_planning':
					$category = 'student_engagement';
					break;
				case 'general_consultation':
					$category = 'communication_skills';
					break;
			}
			
			// Create development plan
			$data = " faculty_id = $faculty_id ";
			$data .= ", plan_title = 'Development Plan from Consultation #".$consultation_id."' ";
			$data .= ", category = '$category' ";
			$data .= ", priority = 'high' ";
			$data .= ", target_date = '".date('Y-m-d', strtotime('+3 months'))."' ";
			$data .= ", description = 'Development plan created based on consultation feedback: ".$this->db->real_escape_string($consultation['reason'])."' ";
			$data .= ", consultation_related = 1 ";
			$data .= ", evaluation_related = 0 ";
			
			$save = $this->db->query("INSERT INTO development_plans SET $data");
			if($save){
				return 1;
			}
		}
		return 0;
	}

	// NEW CRITERIA MANAGEMENT METHODS - KEPT (FINAL VERSION)
	public function save_criteria(){
		extract($_POST);
		
		// Validate input
		if(empty($criteria) || empty($questions)) {
			return 0;
		}
		
		$data = " criteria = '$criteria' ";
		
		if(empty($id)){
			// Check for duplicate criteria name
			$check = $this->db->query("SELECT * FROM criteria_list WHERE criteria = '$criteria'")->num_rows;
			if($check > 0){
				return 2; // Duplicate criteria name
			}
			
			// Get max order_by
			$max_order = $this->db->query("SELECT COALESCE(MAX(order_by), 0) as max_order FROM criteria_list")->fetch_array()['max_order'];
			$new_order = $max_order + 1;
			
			$save = $this->db->query("INSERT INTO criteria_list SET $data, order_by = '$new_order'");
			if($save){
				$criteria_id = $this->db->insert_id;
				
				// Save questions
				$question_list = explode('|', $questions);
				foreach($question_list as $question){
					$clean_question = trim($question);
					if(!empty($clean_question)){
						$this->db->query("INSERT INTO question_list (criteria_id, question) VALUES ('$criteria_id', '$clean_question')");
					}
				}
				return 1;
			}
		}else{
			// Check for duplicate criteria name (excluding current id)
			$check = $this->db->query("SELECT * FROM criteria_list WHERE criteria = '$criteria' AND id != '$id'")->num_rows;
			if($check > 0){
				return 2; // Duplicate criteria name
			}
			
			$save = $this->db->query("UPDATE criteria_list SET $data WHERE id = $id");
			if($save){
				// Delete existing questions
				$this->db->query("DELETE FROM question_list WHERE criteria_id = '$id'");
				
				// Save updated questions
				$question_list = explode('|', $questions);
				foreach($question_list as $question){
					$clean_question = trim($question);
					if(!empty($clean_question)){
						$this->db->query("INSERT INTO question_list (criteria_id, question) VALUES ('$id', '$clean_question')");
					}
				}
				return 1;
			}
		}
		
		return 0;
	}

	public function delete_criteria(){
		extract($_POST);
		
		if(empty($id)){
			return 0;
		}
		
		// Start transaction
		$this->db->query("START TRANSACTION");
		
		try {
			// Delete questions first
			$delete_questions = $this->db->query("DELETE FROM question_list WHERE criteria_id = '$id'");
			
			// Delete criteria
			$delete_criteria = $this->db->query("DELETE FROM criteria_list WHERE id = '$id'");
			
			if($delete_questions && $delete_criteria){
				$this->db->query("COMMIT");
				return 1;
			}else{
				$this->db->query("ROLLBACK");
				return 0;
			}
		} catch (Exception $e) {
			$this->db->query("ROLLBACK");
			return 0;
		}
	}

	public function save_criteria_order(){
		extract($_POST);
		
		if(isset($criteria_id) && is_array($criteria_id)){
			$order = 1;
			foreach($criteria_id as $id){
				$update = $this->db->query("UPDATE criteria_list SET order_by = '$order' WHERE id = '$id'");
				$order++;
			}
			return 1;
		}
		
		return 0;
	}
}                              