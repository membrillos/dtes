<?php
session_start();
include __DIR__ . '/../../db_connect.php';

// Set JSON header
header('Content-Type: application/json');

// Enable all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['login_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'msg' => 'Please login first.']);
    exit;
}

// Check if ID is provided
if (!isset($_POST['id']) || empty($_POST['id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Invalid evaluation ID.']);
    exit;
}

$evaluation_id = intval($_POST['id']);
$user_id = $_SESSION['login_id'];

// Log the deletion attempt
error_log("DELETE REQUEST - User: $user_id, Eval ID: $evaluation_id");

try {
    // Verify the evaluation exists
    $check_sql = "SELECT evaluation_id, student_id, faculty_id FROM evaluation_list WHERE evaluation_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    
    if (!$check_stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $check_stmt->bind_param("i", $evaluation_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'msg' => 'Evaluation not found.']);
        exit;
    }
    
    $evaluation = $result->fetch_assoc();
    error_log("Evaluation found - Student: " . $evaluation['student_id'] . ", Faculty: " . $evaluation['faculty_id']);
    
    // Start transaction
    $conn->begin_transaction();
    
    // Delete evaluation answers
    $delete_answers_sql = "DELETE FROM evaluation_answers WHERE evaluation_id = ?";
    $delete_answers_stmt = $conn->prepare($delete_answers_sql);
    
    if (!$delete_answers_stmt) {
        throw new Exception("Prepare answers delete failed: " . $conn->error);
    }
    
    $delete_answers_stmt->bind_param("i", $evaluation_id);
    $answers_deleted = $delete_answers_stmt->execute();
    
    if (!$answers_deleted) {
        throw new Exception("Execute answers delete failed: " . $delete_answers_stmt->error);
    }
    
    $answers_count = $delete_answers_stmt->affected_rows;
    error_log("Deleted $answers_count answer records");
    
    // Delete evaluation record
    $delete_eval_sql = "DELETE FROM evaluation_list WHERE evaluation_id = ?";
    $delete_eval_stmt = $conn->prepare($delete_eval_sql);
    
    if (!$delete_eval_stmt) {
        throw new Exception("Prepare eval delete failed: " . $conn->error);
    }
    
    $delete_eval_stmt->bind_param("i", $evaluation_id);
    $eval_deleted = $delete_eval_stmt->execute();
    
    if (!$eval_deleted) {
        throw new Exception("Execute eval delete failed: " . $delete_eval_stmt->error);
    }
    
    $eval_count = $delete_eval_stmt->affected_rows;
    error_log("Deleted $eval_count evaluation record");
    
    // Commit transaction
    $conn->commit();
    
    error_log("SUCCESS: Evaluation $evaluation_id completely deleted");
    
    // Return success response
    echo json_encode([
        'status' => 'success', 
        'msg' => 'Evaluation deleted successfully.',
        'deleted_id' => $evaluation_id
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    if (isset($conn) && $conn) {
        $conn->rollback();
    }
    
    error_log("DELETE ERROR: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'msg' => 'Database error: ' . $e->getMessage()
    ]);
} finally {
    // Close statements if they exist
    if (isset($check_stmt)) $check_stmt->close();
    if (isset($delete_answers_stmt)) $delete_answers_stmt->close();
    if (isset($delete_eval_stmt)) $delete_eval_stmt->close();
    
    // Don't close connection - let PHP handle it
}
?>