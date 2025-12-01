<?php
include '../db_connect.php';
require_once '../vendor/autoload.php'; // TCPDF
session_start();

// Check if faculty_id is provided via POST
if (!isset($_POST['faculty_id']) || empty($_POST['faculty_id'])) {
    die('Invalid request');
}

$faculty_id = intval($_POST['faculty_id']);

// Ensure the faculty can only download their own report
if (!isset($_SESSION['login_id']) || $_SESSION['login_id'] != $faculty_id) {
    die('Unauthorized access');
}

// Get faculty info
$faculty_query = $conn->query("SELECT * FROM faculty_list WHERE id = $faculty_id");
if ($faculty_query->num_rows == 0) {
    die('Faculty not found');
}
$faculty = $faculty_query->fetch_assoc();

// Create new PDF
$pdf = new TCPDF();
$pdf->SetCreator('Evaluation System');
$pdf->SetAuthor($faculty['firstname'] . ' ' . $faculty['lastname']);
$pdf->SetTitle('Faculty Evaluation Report');
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 10);

// Header
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'Faculty Evaluation Report', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Generated on: ' . date('Y-m-d H:i:s'), 0, 1, 'C');
$pdf->Cell(0, 6, 'Faculty: ' . $faculty['firstname'] . ' ' . $faculty['lastname'], 0, 1, 'C');
$pdf->Ln(5);

// SUMMARY STATISTICS
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 6, 'SUMMARY STATISTICS', 0, 1);
$pdf->SetFont('helvetica', '', 10);

// Total students evaluated
$total_students_query = $conn->query("SELECT COUNT(DISTINCT student_id) as total FROM evaluation_list WHERE faculty_id = $faculty_id");
$total_students = $total_students_query->fetch_assoc()['total'] ?? 0;

// Average overall rating
$avg_rating_query = $conn->query("SELECT AVG((q1+q2+q3+q4)/4) as avg_rating FROM evaluation_list WHERE faculty_id = $faculty_id");
$avg_rating = $avg_rating_query->fetch_assoc()['avg_rating'] ?? 0;

// High ratings (>=4.0)
$high_ratings_query = $conn->query("SELECT COUNT(*) as total FROM evaluation_list WHERE faculty_id = $faculty_id AND ((q1+q2+q3+q4)/4) >= 4.0");
$high_ratings = $high_ratings_query->fetch_assoc()['total'] ?? 0;

// Low ratings (<3.0)
$low_ratings_query = $conn->query("SELECT COUNT(*) as total FROM evaluation_list WHERE faculty_id = $faculty_id AND ((q1+q2+q3+q4)/4) < 3.0");
$low_ratings = $low_ratings_query->fetch_assoc()['total'] ?? 0;

// Output summary table
$html = '<table border="1" cellpadding="4">
<tr><th>Metric</th><th>Value</th></tr>
<tr><td>Total Students Evaluated</td><td>' . $total_students . '</td></tr>
<tr><td>Average Overall Rating</td><td>' . number_format($avg_rating, 2) . '</td></tr>
<tr><td>High Ratings (≥4.0)</td><td>' . $high_ratings . '</td></tr>
<tr><td>Low Ratings (<3.0)</td><td>' . $low_ratings . '</td></tr>
</table>';
$pdf->writeHTML($html, true, false, false, false, '');
$pdf->Ln(5);

// PERFORMANCE BREAKDOWN
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 6, 'PERFORMANCE BREAKDOWN', 0, 1);
$pdf->SetFont('helvetica', '', 10);

// Average per category
$perf_query = $conn->query("SELECT AVG(q1) as teaching_effectiveness, AVG(q2) as communication, AVG(q3) as organization, AVG(q4) as knowledge FROM evaluation_list WHERE faculty_id = $faculty_id");
$perf = $perf_query->fetch_assoc() ?? [];

$html = '<table border="1" cellpadding="4">
<tr><th>Category</th><th>Average Rating</th></tr>
<tr><td>Teaching Effectiveness</td><td>' . number_format($perf['teaching_effectiveness'] ?? 0, 2) . '</td></tr>
<tr><td>Communication</td><td>' . number_format($perf['communication'] ?? 0, 2) . '</td></tr>
<tr><td>Organization</td><td>' . number_format($perf['organization'] ?? 0, 2) . '</td></tr>
<tr><td>Subject Knowledge</td><td>' . number_format($perf['knowledge'] ?? 0, 2) . '</td></tr>
</table>';
$pdf->writeHTML($html, true, false, false, false, '');
$pdf->Ln(5);

// DETAILED EVALUATIONS
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 6, 'DETAILED EVALUATIONS', 0, 1);
$pdf->SetFont('helvetica', '', 10);

$eval_query = $conn->query("SELECT el.*, sub.subject,
    ((el.q1 + el.q2 + el.q3 + el.q4) / 4) as overall_rating
FROM evaluation_list el
LEFT JOIN subject_list sub ON el.subject_id = sub.id
WHERE el.faculty_id = $faculty_id
ORDER BY el.date_taken DESC");

$html = '<table border="1" cellpadding="4">
<tr>
<th>Student</th><th>Subject</th><th>Overall</th><th>Teaching</th><th>Communication</th><th>Organization</th><th>Knowledge</th><th>Date</th>
</tr>';

while ($row = $eval_query->fetch_assoc()) {
    $date_taken = isset($row['date_created']) ? date('M d, Y', strtotime($row['date_created'])) : 'N/A';
    $html .= '<tr>
    <td>Anonymous</td>
    <td>' . $row['subject'] . '</td>
    <td>' . number_format($row['overall_rating'], 2) . '</td>
    <td>' . number_format($row['q1'], 2) . '</td>
    <td>' . number_format($row['q2'], 2) . '</td>
    <td>' . number_format($row['q3'], 2) . '</td>
    <td>' . number_format($row['q4'], 2) . '</td>
    <td>' . $date_taken . '</td>
    </tr>';
}
$html .= '</table>';
$pdf->writeHTML($html, true, false, false, false, '');
$pdf->Ln(5);

// FEEDBACK RECEIVED
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 6, 'FEEDBACK RECEIVED', 0, 1);
$pdf->SetFont('helvetica', '', 10);

$feedback_query = $conn->query("SELECT el.*, sub.subject,
    ((el.q1 + el.q2 + el.q3 + el.q4) / 4) as overall_rating
FROM evaluation_list el
LEFT JOIN subject_list sub ON el.subject_id = sub.id
WHERE el.faculty_id = $faculty_id
AND (el.comments IS NOT NULL OR el.strengths IS NOT NULL OR el.improvements IS NOT NULL)
ORDER BY el.date_taken DESC");

$html = '<table border="1" cellpadding="4">
<tr><th>Subject</th><th>Overall</th><th>Strengths</th><th>Improvements</th><th>Comments</th></tr>';

while ($row = $feedback_query->fetch_assoc()) {
    $html .= '<tr>
    <td>' . $row['subject'] . '</td>
    <td>' . number_format($row['overall_rating'], 2) . '</td>
    <td>' . ($row['strengths'] ?: '') . '</td>
    <td>' . ($row['improvements'] ?: '') . '</td>
    <td>' . ($row['comments'] ?: '') . '</td>
    </tr>';
}
$html .= '</table>';
$pdf->writeHTML($html, true, false, false, false, '');

// Output PDF
$pdf->Output('faculty_evaluation_report_' . $faculty_id . '_' . date('Y-m-d') . '.pdf', 'D');
exit();
?> 