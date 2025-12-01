<?php
session_start();
ob_start();
date_default_timezone_set("Asia/Manila");

$action = $_GET['action'];
include 'admin_class.php';
$crud = new Action();
if($action == 'login') {
    $login = $crud->login();
    if($login)
        echo $login;
}
if($action == 'login2'){
    $login = $crud->login2();
    if($login)
        echo $login;
}
		
if($action == 'logout'){
	$logout = $crud->logout();
	if($logout)
		echo $logout;
}
if($action == 'logout2'){
	$logout = $crud->logout2();
	if($logout)
		echo $logout;
}

if($action == 'signup'){
	$save = $crud->signup();
	if($save)
		echo $save;
}
if($action == 'signup_student'){
    $save = $crud->signup_student();
    if($save)
        echo $save;
}
if($action == 'signup_faculty'){
    $save = $crud->signup_faculty();
    if($save)
        echo $save;
}
if($action == 'signup_admin'){
    $save = $crud->signup_admin();
    if($save)
        echo $save;
}
if($action == 'confirm_consultation'){
    $save = $crud->confirm_consultation();
    if($save)
        echo $save;
}
if($action == 'accept_consultation'){
    $save = $crud->accept_consultation();
    if($save)
        echo $save;
}
if($action == 'confirm_attendance'){
    $save = $crud->confirm_attendance();
    if($save)
        echo $save;
}
if($action == 'mark_attended'){
    $save = $crud->mark_attended();
    if($save)
        echo $save;
}
if($action == 'mark_completed'){
    $save = $crud->mark_completed();
    if($save)
        echo $save;
}
if($action == 'add_training'){
    $save = $crud->add_training();
    if($save)
        echo $save;
}
if($action == 'get_training'){
    $get = $crud->get_training();
    if($get)
        echo $get;
}
if($action == 'delete_training'){
    $delete = $crud->delete_training();
    if($delete)
        echo $delete;
}
if($action == 'update_training'){
    $save = $crud->update_training();
    if($save)
        echo $save;
}
if($action == 'add_development_plan'){
    $save = $crud->add_development_plan();
    if($save)
        echo $save;
}
if($action == 'get_development_plan'){
    $get = $crud->get_development_plan();
    if($get)
        echo $get;
}
if($action == 'update_development_plan'){
    $save = $crud->update_development_plan();
    if($save)
        echo $save;
}
if($action == 'update_plan_progress'){
    $save = $crud->update_plan_progress();
    if($save)
        echo $save;
}
if($action == 'delete_development_plan'){
    $delete = $crud->delete_development_plan();
    if($delete)
        echo $delete;
}
if($action == 'create_development_plan'){
    $save = $crud->create_development_plan_from_consultation();
    if($save)
        echo $save;
}
if($action == 'save_user'){
	$save = $crud->save_user();
	if($save)
		echo $save;
}
if($action == 'update_user'){
	$save = $crud->update_user();
	if($save)
		echo $save;
}
if($action == 'delete_user'){
	$save = $crud->delete_user();
	if($save)
		echo $save;
}
if($action == 'save_subject'){
	$save = $crud->save_subject();
	if($save)
		echo $save;
}
if($action == 'delete_subject'){
	$save = $crud->delete_subject();
	if($save)
		echo $save;
}
if($action == 'save_class'){
	$save = $crud->save_class();
	if($save)
		echo $save;
}
if($action == 'delete_class'){
	$save = $crud->delete_class();
	if($save)
		echo $save;
}
if($action == 'save_academic'){
	$save = $crud->save_academic();
	if($save)
		echo $save;
}
if($action == 'delete_academic'){
	$save = $crud->delete_academic();
	if($save)
		echo $save;
}
if($action == 'make_default'){
	$save = $crud->make_default();
	if($save)
		echo $save;
}
if($action == 'save_question'){
	$save = $crud->save_question();
	if($save)
		echo $save;
}
if($action == 'delete_question'){
	$save = $crud->delete_question();
	if($save)
		echo $save;
}

if($action == 'save_criteria_question'){
	$save = $crud->save_criteria_question();
	if($save)
		echo $save;
}

if($action == 'save_question_order'){
	$save = $crud->save_question_order();
	if($save)
		echo $save;
}
if($action == 'save_faculty'){
	$save = $crud->save_faculty();
	if($save)
		echo $save;
}
if($action == 'delete_faculty'){
	$save = $crud->delete_faculty();
	if($save)
		echo $save;
}
if($action == 'save_student'){
	$save = $crud->save_student();
	if($save)
		echo $save;
}
if($action == 'delete_student'){
	$save = $crud->delete_student();
	if($save)
		echo $save;
}
if($action == 'save_restriction'){
	$save = $crud->save_restriction();
	if($save)
		echo $save;
}
if($action == 'save_evaluation'){
	$save = $crud->save_evaluation();
	if($save)
		echo $save;
}
if($action == 'get_existing_evaluation'){
	$get = $crud->get_existing_evaluation();
	if($get)
		echo $get;
}

if($action == 'get_class'){
	$get = $crud->get_faculty_classes();
	if($get)
		echo $get;
}
if($action == 'get_report'){
	$save = $crud->get_report();
	if($save)
		echo $save;
}
if($action == 'get_feedback_data'){
	$save = $crud->get_feedback_data();
	if($save)
		echo $save;
}
if(isset($_GET['action']) && $_GET['action'] == 'delete_student_evaluation'){
    include 'db_connect.php';
    if(isset($_POST['id'])){
        $id = intval($_POST['id']);
        $delete = $conn->query("DELETE FROM evaluation_list WHERE evaluation_id = $id");
        if($delete) echo 1;
        else echo $conn->error;
    } else {
        echo "No ID provided";
    }
    exit;
}


if($action == 'save_criteria'){
    $save = $crud->save_criteria();
    if($save)
        echo $save;
}
if($action == 'delete_criteria'){
    $save = $crud->delete_criteria();
    if($save)
        echo $save;
}
if($action == 'save_criteria_order'){
    $save = $crud->save_criteria_order();
    if($save)
        echo $save;
}

ob_end_flush();
?>                              