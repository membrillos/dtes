<?php
// This is a fallback simple report generator for evaluation report without TCPDF

function generateSimpleReport($evaluation_id, $conn) {
    $qry = $conn->query("SELECT el.*, 
        CONCAT(f.firstname, ' ', f.lastname) as faculty_name,
        subj.subject as subject_name,
        CONCAT(c.curriculum, ' ', c.level, ' - ', c.section) as class_name
        FROM evaluation_list el 
        INNER JOIN faculty_list f ON f.id = el.faculty_id 
        INNER JOIN subject_list subj ON subj.id = el.subject_id 
        INNER JOIN class_list c ON c.id = el.class_id 
        WHERE el.evaluation_id = $evaluation_id");
    
    if(!$qry || $qry->num_rows === 0){
        die('Evaluation not found');
    }
    
    $evaluation = $qry->fetch_assoc();
    
    // Get evaluation answers
    $answers = $conn->query("SELECT ea.*, ql.question 
        FROM evaluation_answers ea 
        INNER JOIN question_list ql ON ql.id = ea.question_id 
        WHERE ea.evaluation_id = $evaluation_id 
        ORDER BY ql.order_by ASC");
    
    // Output simple HTML report
    echo "<h1>Student Evaluation Report</h1>";
    echo "<h2>Evaluation ID: $evaluation_id</h2>";
    echo "<h3>Evaluation Information</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Value</th></tr>";
    echo "<tr><td>Student</td><td>Anonymous</td></tr>";
    echo "<tr><td>Faculty Member</td><td>" . htmlspecialchars($evaluation['faculty_name']) . "</td></tr>";
    echo "<tr><td>Subject</td><td>" . htmlspecialchars($evaluation['subject_name']) . "</td></tr>";
    echo "<tr><td>Class</td><td>" . htmlspecialchars($evaluation['class_name']) . "</td></tr>";
    echo "<tr><td>Date Evaluated</td><td>" . date("F d, Y", strtotime($evaluation['date_taken'])) . "</td></tr>";
    echo "</table><br>";
    
    echo "<h3>Rating Scale</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Rating</th><th>Description</th></tr>";
    echo "<tr><td>1</td><td>Strongly Disagree</td></tr>";
    echo "<tr><td>2</td><td>Disagree</td></tr>";
    echo "<tr><td>3</td><td>Uncertain</td></tr>";
    echo "<tr><td>4</td><td>Agree</td></tr>";
    echo "<tr><td>5</td><td>Strongly Agree</td></tr>";
    echo "</table><br>";
    
    echo "<h3>Detailed Ratings</h3>";
    if ($answers->num_rows > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Question</th><th>Rating</th><th>Score</th></tr>";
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
            echo "<tr>";
            echo "<td>" . htmlspecialchars($answer['question']) . "</td>";
            echo "<td>$rating_text</td>";
            echo "<td>" . $answer['rate'] . "/5</td>";
            echo "</tr>";
        }
        $average_rating = $total_questions > 0 ? number_format($total_rating / $total_questions, 2) : '0.00';
        echo "<tr style='background-color:#e6fffa;'>";
        echo "<td colspan='2' style='text-align: right; font-weight: bold;'>Overall Average:</td>";
        echo "<td style='font-weight: bold;'>$average_rating/5</td>";
        echo "</tr>";
        echo "</table><br>";
    } else {
        echo "<p>No evaluation answers found.</p>";
    }
    
    echo "<h3>Overall Feedback</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Feedback Type</th><th>Content</th></tr>";
    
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
    echo "<tr><td>Overall Satisfaction</td><td>" . htmlspecialchars($satisfaction_text) . "</td></tr>";
    
    $recommend_text = !empty($evaluation['recommend']) ? ucfirst($evaluation['recommend']) : 'Not provided';
    echo "<tr><td>Would Recommend</td><td>" . htmlspecialchars($recommend_text) . "</td></tr>";
    echo "</table><br>";
    
    echo "<h3>Qualitative Feedback</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Feedback Type</th><th>Content</th></tr>";
    echo "<tr><td>Strengths</td><td>" . (!empty($evaluation['strengths']) ? nl2br(htmlspecialchars($evaluation['strengths'])) : 'No strengths mentioned') . "</td></tr>";
    echo "<tr><td>Areas for Improvement</td><td>" . (!empty($evaluation['improvements']) ? nl2br(htmlspecialchars($evaluation['improvements'])) : 'No improvements suggested') . "</td></tr>";
    echo "<tr><td>Additional Comments</td><td>" . (!empty($evaluation['comments']) ? nl2br(htmlspecialchars($evaluation['comments'])) : 'No additional comments provided') . "</td></tr>";
    echo "</table>";
}
?>
