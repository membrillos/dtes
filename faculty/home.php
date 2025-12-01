<?php include('db_connect.php');
function ordinal_suffix1($num){
    $num = $num % 100; // protect against large numbers
    if($num < 11 || $num > 13){
         switch($num % 10){
            case 1: return $num.'st';
            case 2: return $num.'nd';
            case 3: return $num.'rd';
        }
    }
    return $num.'th';
}
$astat = array("Not Yet Started","Started","Closed");
 ?>

<style>
/* DTC Building Inspired Student Dashboard */
.student-dashboard-bg {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: 
        linear-gradient(135deg, rgba(90, 110, 234, 0.8) 0%, rgba(118, 75, 162, 0.8) 100%),
        url('../assets/uploads/dtcbuilding.jpg') center center/cover no-repeat;
    z-index: -1;
    filter: brightness(0.7) contrast(1.1);
}

.student-dashboard-content {
    position: relative;
    z-index: 1;
    min-height: 100vh;
    padding: 2rem 0;
}

.welcome-section {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    padding: 2.5rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.welcome-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, #5a6eea 0%, #764ba2 50%, #5a6eea 100%);
}

.welcome-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 1rem;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.welcome-subtitle {
    font-size: 1.1rem;
    color: #6c757d;
    margin-bottom: 2rem;
}

.academic-info-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 15px;
    padding: 2rem;
    color: white;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    position: relative;
    overflow: hidden;
}

.academic-info-card::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-20px) rotate(180deg); }
}

.academic-info-title {
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    position: relative;
    z-index: 2;
}

.academic-info-subtitle {
    font-size: 1rem;
    opacity: 0.9;
    position: relative;
    z-index: 2;
}

.status-badge {
    display: inline-block;
    padding: 0.5rem 1rem;
    border-radius: 25px;
    font-weight: 600;
    font-size: 0.9rem;
    margin-top: 1rem;
    position: relative;
    z-index: 2;
}

.status-started {
    background: linear-gradient(45deg, #28a745, #20c997);
    color: white;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
}

.status-not-started {
    background: linear-gradient(45deg, #ffc107, #fd7e14);
    color: white;
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
}

.status-closed {
    background: linear-gradient(45deg, #dc3545, #e83e8c);
    color: white;
    box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
}

.feature-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.feature-card {
    background: rgba(255, 255, 255, 0.9);
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
}

.feature-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, #5a6eea, #764ba2);
}

.feature-icon {
    font-size: 2.5rem;
    color: #5a6eea;
    margin-bottom: 1rem;
}

.feature-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.feature-description {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.5;
}

/* Responsive Design */
@media (max-width: 768px) {
    .welcome-title {
        font-size: 2rem;
    }
    
    .academic-info-card {
        padding: 1.5rem;
    }
    
    .feature-cards {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="student-dashboard-bg"></div>
<div class="student-dashboard-content">
    <div class="container">
        <div class="welcome-section">
            <div class="welcome-title">
                Welcome, <?php echo $_SESSION['login_name'] ?>! 👋
            </div>
            <div class="welcome-subtitle">
                Ready to know the evaluation result
            </div>
            
            <div class="academic-info-card">
                <div class="academic-info-title">
                    📚 Academic Year: <?php echo $_SESSION['academic']['year'].' '.(ordinal_suffix1($_SESSION['academic']['semester'])) ?> Semester
                </div>
                <div class="academic-info-subtitle">
                    Current Evaluation Period
                </div>
                <div class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $astat[$_SESSION['academic']['status']])) ?>">
                    🎯 Status: <?php echo $astat[$_SESSION['academic']['status']] ?>
                </div>
            </div>
        </div>
        
        <div class="feature-cards">
    <!-- Evaluation Results Card -->
    <div class="feature-card" onclick="window.location.href='index.php?page=evaluations'">
        <div class="feature-icon">📊</div>
        <div class="feature-title">Evaluation Results</div>
        <div class="feature-description">
            View detailed student evaluation results, performance breakdown by category, and individual feedback comments.
        </div>
       
    </div>
    
    <!-- Consultation Meetings Card -->
    <div class="feature-card" onclick="window.location.href='index.php?page=consultations'">
        <div class="feature-icon">🤝</div>
        <div class="feature-title">Consultation Meetings</div>
        <div class="feature-description">
            Manage your consultation schedule, view meeting details, and prepare development plans based on feedback.
        </div>
       
    </div>
    
    <!-- Development Plans Card -->
    <div class="feature-card" onclick="window.location.href='index.php?page=development_plans'">
        <div class="feature-icon">📈</div>
        <div class="feature-title">Development Plans</div>
        <div class="feature-description">
            Create and track professional development goals based on your evaluation results and consultation feedback.
        </div>
        
    </div>
</div>