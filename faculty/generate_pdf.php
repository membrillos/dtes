<?php
// generate_pdf.php
include '../db_connect.php';
require_once '../vendor/autoload.php';
session_start();

if(!isset($_SESSION['login_id'])){
    die('Session expired. Please login again.');
}

if(isset($_GET['evaluation_id'])) {
    $evaluation_id = intval($_GET['evaluation_id']);
    generateEvaluationReport($evaluation_id, $conn);
} else {
    die('No evaluation ID provided.');
}

function generateEvaluationReport($evaluation_id, $conn) {
    // Clear all output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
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
        die('Evaluation not found');
    }
    
    $evaluation = $qry->fetch_assoc();

    // Get evaluation answers
    $answers = null;
    $possible_joins = [
        "INNER JOIN question_list ql ON ql.id = ea.question_id",
        "INNER JOIN question_list ql ON ql.id = ea.qid",
        "INNER JOIN question_list ql ON ql.id = ea.q_id", 
        "INNER JOIN question_list ql ON ql.id = ea.qid_id"
    ];
    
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
    
    if(!$answers || $answers->num_rows == 0) {
        $answers = $conn->query("SELECT * FROM evaluation_answers WHERE evaluation_id = $evaluation_id");
    }
    
    try {
        // Create new PDF document
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('Faculty Evaluation System');
        $pdf->SetAuthor('Faculty Evaluation System');
        $pdf->SetTitle('Evaluation Report - ' . $evaluation['subject_name']);
        $pdf->SetSubject('Student Evaluation Report');
        
        // Remove header and footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);
        
        // Add a page
        $pdf->AddPage();
        
        // Title
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'STUDENT EVALUATION REPORT', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, 'Evaluation ID: ' . $evaluation_id, 0, 1, 'C');
        $pdf->Ln(5);
        
        // Evaluation Information
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Evaluation Information', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        $info_data = array(
            'Student' => $evaluation['student_name'],
            'Faculty Member' => $evaluation['faculty_name'],
            'Subject' => $evaluation['subject_name'],
            'Class' => $evaluation['class_name'],
            'Date Evaluated' => date("F d, Y", strtotime($evaluation['date_taken']))
        );
        
        foreach($info_data as $label => $value) {
            $pdf->Cell(40, 6, $label . ':', 0, 0);
            $pdf->Cell(0, 6, $value, 0, 1);
        }
        $pdf->Ln(5);
        
        // Rating Scale
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Rating Scale', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        $scale_data = array(
            '1' => 'Strongly Disagree',
            '2' => 'Disagree', 
            '3' => 'Uncertain',
            '4' => 'Agree',
            '5' => 'Strongly Agree'
        );
        
        foreach($scale_data as $rating => $description) {
            $pdf->Cell(10, 6, $rating . '.', 0, 0);
            $pdf->Cell(0, 6, $description, 0, 1);
        }
        $pdf->Ln(5);
        
        // Detailed Ratings
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Detailed Ratings', 0, 1);
        
        if ($answers && $answers->num_rows > 0) {
            $pdf->SetFont('helvetica', '', 10);
            
            $total_rating = 0;
            $total_questions = 0;
            $question_number = 1;
            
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
                
                $question_text = isset($answer['question']) ? $answer['question'] : "Question #$question_number";
                
                // Wrap long questions
                $pdf->MultiCell(120, 6, $question_number . '. ' . $question_text, 0, 'L');
                $pdf->Cell(120, 6, ''); // spacer
                $pdf->Cell(30, 6, $rating_text, 0, 0);
                $pdf->Cell(0, 6, $answer['rate'] . '/5', 0, 1);
                $pdf->Ln(2);
                
                $question_number++;
            }
            
            $average_rating = $total_questions > 0 ? number_format($total_rating / $total_questions, 2) : '0.00';
            
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->Cell(120, 8, ''); // spacer
            $pdf->Cell(30, 8, 'Overall Average:', 0, 0, 'R');
            $pdf->Cell(0, 8, $average_rating . '/5', 0, 1);
        } else {
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 10, 'No evaluation answers found.', 0, 1);
        }
        $pdf->Ln(5);
        
        // Overall Feedback
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Overall Feedback', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        // Overall Satisfaction
        $satisfaction_text = 'Not provided';
        if(!empty($evaluation['overall_satisfaction'])){
            switch($evaluation['overall_satisfaction']){
                case 1: $satisfaction_text = 'Very Dissatisfied'; break;
                case 2: $satisfaction_text = 'Dissatisfied'; break;
                case 3: $satisfaction_text = 'Neutral'; break;
                case 4: $satisfaction_text = 'Satisfied'; break;
                case 5: $satisfaction_text = 'Very Satisfied'; break;
            }
            $satisfaction_text .= ' (' . $evaluation['overall_satisfaction'] . '/5)';
        }
        
        $pdf->Cell(50, 6, 'Overall Satisfaction:', 0, 0);
        $pdf->Cell(0, 6, $satisfaction_text, 0, 1);
        
        // Would Recommend
        $recommend_text = !empty($evaluation['recommend']) ? ucfirst($evaluation['recommend']) : 'Not provided';
        $pdf->Cell(50, 6, 'Would Recommend:', 0, 0);
        $pdf->Cell(0, 6, $recommend_text, 0, 1);
        $pdf->Ln(3);
        
        // Qualitative Feedback
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'Qualitative Feedback', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        // Strengths
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'Strengths:', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $strengths = !empty($evaluation['strengths']) ? $evaluation['strengths'] : 'No strengths mentioned';
        $pdf->MultiCell(0, 6, $strengths, 0, 'L');
        $pdf->Ln(3);
        
        // Areas for Improvement
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'Areas for Improvement:', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $improvements = !empty($evaluation['improvements']) ? $evaluation['improvements'] : 'No improvements suggested';
        $pdf->MultiCell(0, 6, $improvements, 0, 'L');
        $pdf->Ln(3);
        
        // Additional Comments
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'Additional Comments:', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $comments = !empty($evaluation['comments']) ? $evaluation['comments'] : 'No additional comments provided';
        $pdf->MultiCell(0, 6, $comments, 0, 'L');
        
        // Output PDF
        $filename = 'Evaluation_Report_' . $evaluation_id . '.pdf';
        $pdf->Output($filename, 'I');
        
    } catch (Exception $e) {
        die('PDF generation error: ' . $e->getMessage());
    }
}
?>