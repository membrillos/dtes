<?php 
include '../db_connect.php';
require_once '../vendor/autoload.php';
session_start();

// CLEAR ANY EXISTING OUTPUT BUFFERS
while (ob_get_level()) {
    ob_end_clean();
}

if(!isset($_SESSION['login_id'])){
    echo "<script>alert('Session expired. Please login again.'); window.location.href='../login.php';</script>";
    exit;
}

// Handle PDF generation FIRST - before any HTML output
if(isset($_POST['generate_report']) && isset($_POST['evaluation_id'])) {
    $evaluation_id = intval($_POST['evaluation_id']);
    generateEvaluationReport($evaluation_id, $conn);
    exit;
}

if(isset($_GET['id'])){
    $evaluation_id = $_GET['id'];
    
    // FIXED QUERY: Use teachers table instead of faculty_list
    $qry = $conn->query("SELECT el.*, 
        CONCAT(t.first_name, ' ', t.last_name) as faculty_name,
        subj.subject as subject_name,
        CONCAT(c.curriculum, ' ', c.level, ' - ', c.section) as class_name
        FROM evaluation_list el 
        INNER JOIN teachers t ON t.id = el.faculty_id 
        INNER JOIN subject_list subj ON subj.id = el.subject_id 
        INNER JOIN class_list c ON c.id = el.class_id 
        WHERE el.evaluation_id = $evaluation_id");
    
    if(!$qry){
        echo "<div class='alert alert-danger'>Database error: " . $conn->error . "</div>";
        exit;
    }
    
    $qry = $qry->fetch_assoc();
    
    if(!$qry){
        echo "<div class='alert alert-warning'>No evaluation data found for ID: $evaluation_id</div>";
        exit;
    }
    
    foreach($qry as $k => $v){
        $$k = $v;
    }
    
    // Hide student identity for faculty view
    $student_name = 'Anonymous';
    
    // FIXED: Try different possible column names for question ID
$answers = null;
$possible_joins = [
    // ✅ ADD THESE JOIN QUERIES:
    "INNER JOIN question_list ql ON ql.id = ea.question_id",
    "INNER JOIN question_list ql ON ql.id = ea.question_id", 
    "INNER JOIN questions ql ON ql.id = ea.question_id",
    "INNER JOIN questions ql ON ql.id = ea.question_id"
];


}
        
    foreach($possible_joins as $join) {
        $sql = "SELECT ea.*, ql.question
                FROM evaluation_answers ea 
                $join
                WHERE ea.evaluation_id = $evaluation_id 
                ORDER BY ql.order_by ASC";
        
        $result = $conn->query($sql);
        if($result && $result->num_rows > 0) {
            $answers = $result;
            break;
        }
    }
    
    // If no answers found with JOIN, try without JOIN
    if(!$answers || $answers->num_rows == 0) {
        $answers = $conn->query("SELECT * FROM evaluation_answers WHERE evaluation_id = $evaluation_id");
    }
    
    if(!$answers){
        echo "<div class='alert alert-danger'>Error loading evaluation answers: " . $conn->error . "</div>";
        exit;
    }


// Function to generate evaluation report - FIXED VERSION
function generateEvaluationReport($evaluation_id, $conn) {
    // CLEAR ALL OUTPUT BUFFERS BEFORE GENERATING PDF
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Add proper headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="Evaluation_Report_' . $evaluation_id . '_' . date('Y-m-d') . '.pdf"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // FIXED QUERY: Use teachers table
    $qry = $conn->query("SELECT el.*,
        'Anonymous' as student_name,
        CONCAT(t.first_name, ' ', t.last_name) as faculty_name,
        subj.subject as subject_name,
        CONCAT(c.curriculum, ' ', c.level, ' - ', c.section) as class_name
        FROM evaluation_list el
        INNER JOIN teachers t ON t.id = el.faculty_id
        INNER JOIN subject_list subj ON subj.id = el.subject_id
        INNER JOIN class_list c ON c.id = el.class_id
        WHERE el.evaluation_id = $evaluation_id");
    
    if(!$qry || $qry->num_rows === 0){
        // Send proper error response for AJAX
        if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            http_response_code(404);
            echo "Evaluation not found";
        } else {
            die('Evaluation not found');
        }
        exit;
    }
    
    $evaluation = $qry->fetch_assoc();

    $answers = $conn->query("
    SELECT c.criteria, q.question, ea.rate
    FROM evaluation_answers ea
    INNER JOIN question_list q ON q.id = ea.question_id  # ✅ INNER JOIN
    INNER JOIN criteria_list c ON c.id = q.criteria_id   # ✅ INNER JOIN
    WHERE ea.evaluation_id = $evaluation_id
    ORDER BY c.order_by, q.order_by
");


if(!$answers){
    echo "<div class='alert alert-danger'>Error loading evaluation answers: " . $conn->error . "</div>";
    exit;
}

    
    try {
        // Create new PDF document
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('Faculty Evaluation System');
        $pdf->SetAuthor('Faculty Evaluation System');
        $pdf->SetTitle('Evaluation Report - ' . $evaluation['subject_name']);
        $pdf->SetSubject('Student Evaluation Report');
        
        // Remove header and footer for cleaner print
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        
        // Set margins
        $pdf->SetMargins(15, 15, 15);
        
        // Set auto page breaks
        $pdf->SetAutoPageBreak(TRUE, 15);
        
        // Set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        
        // Add a page
        $pdf->AddPage();
        
        // Set font
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'STUDENT EVALUATION REPORT', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, 'Evaluation ID: ' . $evaluation_id, 0, 1, 'C');
        $pdf->Ln(10);
        
        // Evaluation Information
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Evaluation Information', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        
        $info_html = '
        <table border="1" cellpadding="5" style="border-collapse: collapse;">
            <tr style="background-color:#f2f2f2;">
                <th width="30%" style="border: 1px solid #ddd; padding: 8px;">Field</th>
                <th width="70%" style="border: 1px solid #ddd; padding: 8px;">Value</th>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Student</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . $evaluation['student_name'] . '</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Faculty Member</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . $evaluation['faculty_name'] . '</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Subject</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . $evaluation['subject_name'] . '</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Class</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . $evaluation['class_name'] . '</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Date Evaluated</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . date("F d, Y", strtotime($evaluation['date_taken'])) . '</td>
            </tr>
        </table>';
        
        $pdf->writeHTML($info_html, true, false, true, false, '');
        $pdf->Ln(10);
        
        // Rating Scale
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Rating Scale', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        
        $scale_html = '
        <table border="1" cellpadding="5" style="border-collapse: collapse;">
            <tr style="background-color:#f2f2f2;">
                <th width="20%" style="border: 1px solid #ddd; padding: 8px;">Rating</th>
                <th width="80%" style="border: 1px solid #ddd; padding: 8px;">Description</th>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">1</td>
                <td style="border: 1px solid #ddd; padding: 8px;">Strongly Disagree</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">2</td>
                <td style="border: 1px solid #ddd; padding: 8px;">Disagree</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">3</td>
                <td style="border: 1px solid #ddd; padding: 8px;">Uncertain</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">4</td>
                <td style="border: 1px solid #ddd; padding: 8px;">Agree</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">5</td>
                <td style="border: 1px solid #ddd; padding: 8px;">Strongly Agree</td>
            </tr>
        </table>';
        
        $pdf->writeHTML($scale_html, true, false, true, false, '');
        $pdf->Ln(10);
        
        // Detailed Ratings
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Detailed Ratings', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        
        if ($answers && $answers->num_rows > 0) {
            $ratings_html = '
            <table border="1" cellpadding="5" style="border-collapse: collapse;">
                <tr style="background-color:#f2f2f2;">
                    <th width="60%" style="border: 1px solid #ddd; padding: 8px;">Question</th>
                    <th width="20%" style="border: 1px solid #ddd; padding: 8px;">Rating</th>
                    <th width="20%" style="border: 1px solid #ddd; padding: 8px;">Score</th>
                </tr>';
            
            $total_rating = 0;
            $total_questions = 0;
            
            while ($answer = $answers->fetch_assoc()) {
                $total_rating += $answer['rate'];
                $total_questions++;
                
                $rating_text = '';
                switch($answer['rate']){
                    case 1: $rating_text = 'Strongly Disagree'; break;
                    case 2: $rating_text = 'Disagree'; break;
                    case 3: $rating_text = 'Uncertain'; break;
                    case 4: $rating_text = 'Agree'; break;
                    case 5: $rating_text = 'Strongly Agree'; break;
                }
                
                // Get question text if available, otherwise use a generic label
                $question_text = isset($answer['question']) ? $answer['question'] : "Question #$total_questions";
                
                $ratings_html .= '
                <tr>
                    <td style="border: 1px solid #ddd; padding: 8px;">' . $question_text . '</td>
                    <td style="border: 1px solid #ddd; padding: 8px;">' . $rating_text . '</td>
                    <td style="border: 1px solid #ddd; padding: 8px;">' . $answer['rate'] . '/5</td>
                </tr>';
            }
            
            $average_rating = $total_questions > 0 ? number_format($total_rating / $total_questions, 2) : '0.00';
            
            $ratings_html .= '
                <tr style="background-color:#e6fffa;">
                    <td colspan="2" style="text-align: right; font-weight: bold; border: 1px solid #ddd; padding: 8px;">Overall Average:</td>
                    <td style="font-weight: bold; border: 1px solid #ddd; padding: 8px;">' . $average_rating . '/5</td>
                </tr>
            </table>';
            
            $pdf->writeHTML($ratings_html, true, false, true, false, '');
        } else {
            $pdf->Cell(0, 10, 'No evaluation answers found.', 0, 1);
        }
        $pdf->Ln(10);
        
        // Overall Feedback
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Overall Feedback', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        
        $feedback_html = '
        <table border="1" cellpadding="5" style="border-collapse: collapse;">
            <tr style="background-color:#f2f2f2;">
                <th width="30%" style="border: 1px solid #ddd; padding: 8px;">Feedback Type</th>
                <th width="70%" style="border: 1px solid #ddd; padding: 8px;">Content</th>
            </tr>';
        
        // Overall Satisfaction
        $satisfaction_text = '';
        if(!empty($evaluation['overall_satisfaction'])){
            switch($evaluation['overall_satisfaction']){
                case 1: $satisfaction_text = 'Very Dissatisfied'; break;
                case 2: $satisfaction_text = 'Dissatisfied'; break;
                case 3: $satisfaction_text = 'Neutral'; break;
                case 4: $satisfaction_text = 'Satisfied'; break;
                case 5: $satisfaction_text = 'Very Satisfied'; break;
            }
            $satisfaction_text .= ' (' . $evaluation['overall_satisfaction'] . '/5)';
        } else {
            $satisfaction_text = 'Not provided';
        }
        
        $feedback_html .= '
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Overall Satisfaction</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . $satisfaction_text . '</td>
            </tr>';
        
        // Would Recommend
        $recommend_text = !empty($evaluation['recommend']) ? ucfirst($evaluation['recommend']) : 'Not provided';
        $feedback_html .= '
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Would Recommend</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . $recommend_text . '</td>
            </tr>
        </table>';
        
        $pdf->writeHTML($feedback_html, true, false, true, false, '');
        $pdf->Ln(10);
        
        // Qualitative Feedback
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'Qualitative Feedback', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        
        $qualitative_html = '
        <table border="1" cellpadding="5" style="border-collapse: collapse;">
            <tr style="background-color:#f2f2f2;">
                <th width="30%" style="border: 1px solid #ddd; padding: 8px;">Feedback Type</th>
                <th width="70%" style="border: 1px solid #ddd; padding: 8px;">Content</th>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Strengths</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . (!empty($evaluation['strengths']) ? nl2br(htmlspecialchars($evaluation['strengths'])) : 'No strengths mentioned') . '</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Areas for Improvement</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . (!empty($evaluation['improvements']) ? nl2br(htmlspecialchars($evaluation['improvements'])) : 'No improvements suggested') . '</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;">Additional Comments</td>
                <td style="border: 1px solid #ddd; padding: 8px;">' . (!empty($evaluation['comments']) ? nl2br(htmlspecialchars($evaluation['comments'])) : 'No additional comments provided') . '</td>
            </tr>
        </table>';
        
        $pdf->writeHTML($qualitative_html, true, false, true, false, '');
        
        // Add print instructions
        $pdf->Ln(10);
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->Cell(0, 10, 'Note: This document can be printed using your browser\'s print function (Ctrl+P).', 0, 1);
        
        // Close and output PDF document
        $filename = 'Evaluation_Report_' . $evaluation_id . '_' . date('Y-m-d') . '.pdf';
        
        // Output to browser for display and printing
        $pdf->Output($filename, 'I');
        
    } catch (Exception $e) {
        // Handle PDF generation errors
        die('PDF generation error: ' . $e->getMessage());
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Evaluation Details</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/fontawesome.min.css">
    <style>
        /* Your existing CSS styles remain exactly the same */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: #2d3748;
            line-height: 1.6;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 25px;
        }
        
        .page-header {
            padding: 15px 0;
            margin-bottom: 25px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .page-title {
            font-size: 28px;
            color: #4a5568;
            margin: 0;
            font-weight: 700;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .card {
            margin-bottom: 25px;
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            padding: 15px 20px;
            color: white;
            font-weight: 600;
            font-size: 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 20px;
            background-color: #fff;
        }
        
        .evaluation-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 20px 0;
            font-size: 14px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .evaluation-table th {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            text-align: left;
            padding: 12px 15px;
            color: white;
            font-weight: 600;
            border: none;
        }
        
        .evaluation-table td {
            padding: 12px 15px;
            border: none;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        
        .evaluation-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        
        .evaluation-table tr:hover {
            background-color: #f1f5f9;
        }
        
        .evaluation-table tr:last-child td {
            border-bottom: none;
            background-color: #e6fffa;
            font-weight: 600;
            color: #234e52;
        }
        
        .rating-scale {
            display: flex;
            justify-content: space-between;
            margin: 25px 0;
            padding: 20px;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .scale-item {
            text-align: center;
            flex: 1;
            padding: 10px;
            transition: transform 0.2s;
        }
        
        .scale-item:hover {
            transform: translateY(-3px);
        }
        
        .scale-value {
            display: inline-block;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            border-radius: 50%;
            font-weight: bold;
            margin-bottom: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .scale-1 { background-color: #ff6b6b; color: white; }
        .scale-2 { background-color: #ff9e6b; color: white; }
        .scale-3 { background-color: #ffce6b; color: #2d3748; }
        .scale-4 { background-color: #a0d468; color: white; }
        .scale-5 { background-color: #4cd964; color: white; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .info-item {
            padding: 15px;
            border-radius: 8px;
            background: linear-gradient(135deg, #f8fafc 0%, #edf2f7 100%);
            border-left: 4px solid #4f46e5;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
        }
        
        .info-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .info-label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .info-value {
            color: #2d3748;
            font-size: 16px;
        }
        
        .feedback-section {
            margin: 25px 0;
        }
        
        .feedback-box {
            padding: 20px;
            border-radius: 8px;
            background: linear-gradient(135deg, #f8fafc 0%, #edf2f7 100%);
            margin-bottom: 20px;
            border-left: 4px solid #4f46e5;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .feedback-title {
            font-weight: 600;
            margin-bottom: 12px;
            color: #4a5568;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            background: linear-gradient(135deg, #4338ca 0%, #6d28d9 100%);
        }
        
        .btn-download {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .btn-download:hover {
            background: linear-gradient(135deg, #0d966c 0%, #047857 100%);
        }
        
        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 3px rgba(0, 0, 0, 0.1);
        }
        
        .badge-success {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
        }
        
        .badge-warning {
            background: linear-gradient(135deg, #ecc94b 0%, #d69e2e 100%);
            color: #2d3748;
        }
        
        .badge-danger {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid;
        }
        
        .alert-warning {
            background-color: #fffaf0;
            border-color: #ed8936;
            color: #c05621;
        }
        
        .alert-danger {
            background-color: #fff5f5;
            border-color: #fc8181;
            color: #c53030;
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .rating-scale {
                flex-direction: column;
                gap: 15px;
            }
            
            .evaluation-table {
                font-size: 12px;
            }
            
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Student Evaluation Details</h1>
            <div>
                <button onclick="location.href='index.php?page=evaluations'" class="btn">Back to Previous Page</button>
                <?php if(isset($evaluation_id)): ?>
                <button onclick="generateReport()" class="btn btn-download">
                    <i class="fas fa-download"></i> Download PDF Report
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if(isset($evaluation_id)): ?>
        <!-- Evaluation Information -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-info-circle"></i> Evaluation Information
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Student Name</div>
                        <div class="info-value"><?php echo $student_name ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Faculty Member</div>
                        <div class="info-value"><?php echo ucwords($faculty_name) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Subject</div>
                        <div class="info-value"><?php echo ucwords($subject_name) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Class</div>
                        <div class="info-value"><?php echo ucwords($class_name) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date Evaluated</div>
                        <div class="info-value"><?php echo date("F d, Y", strtotime($date_taken)) ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Rating Scale -->
        <div class="rating-scale">
            <div class="scale-item">
                <div class="scale-value scale-1">1</div>
                <div>Strongly Disagree</div>
            </div>
            <div class="scale-item">
                <div class="scale-value scale-2">2</div>
                <div>Disagree</div>
            </div>
            <div class="scale-item">
                <div class="scale-value scale-3">3</div>
                <div>Uncertain</div>
            </div>
            <div class="scale-item">
                <div class="scale-value scale-4">4</div>
                <div>Agree</div>
            </div>
            <div class="scale-item">
                <div class="scale-value scale-5">5</div>
                <div>Strongly Agree</div>
            </div>
        </div>
        
        <!-- Detailed Ratings -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-star"></i> Detailed Ratings
            </div>
            <div class="card-body">
                <table class="evaluation-table">
                    <thead>
                        <tr>
                            <th width="60%">Question</th>
                            <th width="20%">Rating</th>
                            <th width="20%">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                       <?php 
$total_rating = 0;
$total_questions = 0;
if($answers && $answers->num_rows > 0):
    while($answer = $answers->fetch_assoc()):
        $total_rating += $answer['rate'];
        $total_questions++;

        $badge_class = '';
        if ($answer['rate'] >= 4) $badge_class = 'badge-success';
        elseif ($answer['rate'] >= 3) $badge_class = 'badge-warning';
        else $badge_class = 'badge-danger';

        $question_text = !empty($answer['criteria']) ? '['.$answer['criteria'].'] ' : '';
        $question_text .= !empty($answer['question']) ? $answer['question'] : "Question #$total_questions";
?>
<tr>
    <td><?= $question_text ?></td>
    <td>
        <?php 
        $rating_text = ['1'=>'Strongly Disagree','2'=>'Disagree','3'=>'Uncertain','4'=>'Agree','5'=>'Strongly Agree'];
        echo $rating_text[$answer['rate']];
        ?>
    </td>
    <td><span class="badge <?= $badge_class ?>"><?= $answer['rate'] ?>/5</span></td>
</tr>
<?php endwhile; ?>
<tr>
    <td colspan="2" style="text-align: right; font-weight: bold;">Overall Average:</td>
    <td style="font-weight: bold;"><?= $total_questions > 0 ? number_format($total_rating/$total_questions,2) : '0.00' ?>/5</td>
</tr>
<?php else: ?>
<tr>
    <td colspan="3" class="text-center text-muted">No evaluation answers found.</td>
</tr>
<?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Overall Feedback -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-bar"></i> Overall Feedback
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Overall Satisfaction</div>
                        <div class="info-value">
                            <?php 
                            if(!empty($overall_satisfaction)){
                                $satisfaction_text = '';
                                switch($overall_satisfaction){
                                    case 1: $satisfaction_text = 'Very Dissatisfied'; break;
                                    case 2: $satisfaction_text = 'Dissatisfied'; break;
                                    case 3: $satisfaction_text = 'Neutral'; break;
                                    case 4: $satisfaction_text = 'Satisfied'; break;
                                    case 5: $satisfaction_text = 'Very Satisfied'; break;
                                }
                                echo $satisfaction_text . ' (' . $overall_satisfaction . '/5)';
                            } else {
                                echo '<span style="color: #a0aec0;">Not provided</span>';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Would Recommend</div>
                        <div class="info-value">
                            <?php 
                            if(!empty($recommend)){
                                echo ucfirst($recommend);
                            } else {
                                echo '<span style="color: #a0aec0;">Not provided</span>';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Qualitative Feedback -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-comments"></i> Qualitative Feedback
            </div>
            <div class="card-body">
                <div class="feedback-section">
                    <div class="feedback-box">
                        <div class="feedback-title">
                            <i class="fas fa-thumbs-up"></i> Strengths
                        </div>
                        <div><?php if(!empty($strengths)) echo nl2br(htmlspecialchars($strengths)); else echo 'No strengths mentioned'; ?></div>
                    </div>
                    
                    <div class="feedback-box">
                        <div class="feedback-title">
                            <i class="fas fa-tools"></i> Areas for Improvement
                        </div>
                        <div><?php if(!empty($improvements)) echo nl2br(htmlspecialchars($improvements)); else echo 'No improvements suggested'; ?></div>
                    </div>
                    
                    <div class="feedback-box">
                        <div class="feedback-title">
                            <i class="fas fa-comment"></i> Additional Comments
                        </div>
                        <div><?php if(!empty($comments)) echo nl2br(htmlspecialchars($comments)); else echo 'No additional comments provided'; ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> No evaluation data found.
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Add subtle animations to elements when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 + (index * 100));
            });
        });

        // Function to generate PDF report - FIXED VERSION
        function generateReport() {
            // Show loading indicator
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
            button.disabled = true;
            
            // Use AJAX instead of form submission to avoid page refresh
            const formData = new FormData();
            formData.append('evaluation_id', '<?php echo $evaluation_id; ?>');
            formData.append('generate_report', '1');
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    return response.blob();
                }
                throw new Error('Network response was not ok.');
            })
            .then(blob => {
                // Create download link for the PDF
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.style.display = 'none';
                a.href = url;
                a.download = 'Evaluation_Report_<?php echo $evaluation_id; ?>_<?php echo date("Y-m-d"); ?>.pdf';
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                
                // Restore button
                button.innerHTML = originalText;
                button.disabled = false;
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error generating PDF report. Please try again.');
                
                // Restore button even on error
                button.innerHTML = originalText;
                button.disabled = false;
            });
        }
    </script>
    <style>
        /* Hide modal footer (Save/Cancel buttons) for view-only evaluation page */
        #uni_modal .modal-footer {
            display: none !important;
        }
    </style>
</body>
</html>