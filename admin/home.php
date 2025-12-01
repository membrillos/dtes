<?php include('db_connect.php'); ?>
<?php 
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
$astat = array("Not Yet Started","On-going","Closed");
 ?>
 
<style>
/* Modern Dashboard Styling */
.dashboard-welcome {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    border: none;
    margin-bottom: 30px;
}

.dashboard-welcome .card-body {
    padding: 2rem;
}

.welcome-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.welcome-subtitle {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 1.5rem;
}

.academic-info {
    background: rgba(255,255,255,0.15);
    border-radius: 10px;
    padding: 1.5rem;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
}

.academic-info h5 {
    color: #fff;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.academic-info h6 {
    color: rgba(255,255,255,0.9);
    font-weight: 500;
}

/* Stats Cards */
.stats-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    border: none;
    transition: all 0.3s ease;
    overflow: hidden;
    position: relative;
}

.stats-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.15);
}

.stats-card .inner {
    padding: 2rem;
    position: relative;
    z-index: 2;
}

.stats-card .icon {
    position: absolute;
    top: 1rem;
    right: 1rem;
    font-size: 3rem;
    opacity: 0.1;
    z-index: 1;
}

.stats-card h3 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: #2c3e50;
}

.stats-card p {
    font-size: 1.1rem;
    font-weight: 500;
    color: #7f8c8d;
    margin: 0;
}

/* Color variations for different stats */
.stats-faculty {
    border-left: 5px solid #3498db;
}

.stats-faculty .icon {
    color: #3498db;
}

.stats-students {
    border-left: 5px solid #e74c3c;
}

.stats-students .icon {
    color: #e74c3c;
}

.stats-users {
    border-left: 5px solid #f39c12;
}

.stats-users .icon {
    color: #f39c12;
}

.stats-classes {
    border-left: 5px solid #27ae60;
}

.stats-classes .icon {
    color: #27ae60;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .welcome-title {
        font-size: 2rem;
    }
    
    .stats-card .inner {
        padding: 1.5rem;
    }
    
    .stats-card h3 {
        font-size: 2rem;
    }
}

/* Animation for cards */
.stats-card {
    animation: fadeInUp 0.6s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Stagger animation for multiple cards */
.stats-card:nth-child(1) { animation-delay: 0.1s; }
.stats-card:nth-child(2) { animation-delay: 0.2s; }
.stats-card:nth-child(3) { animation-delay: 0.3s; }
.stats-card:nth-child(4) { animation-delay: 0.4s; }
</style>

<div class="col-12">
    <div class="card dashboard-welcome">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="welcome-title">Welcome <?php echo $_SESSION['login_name'] ?>!</h1>
                    <p class="welcome-subtitle">Manage your faculty evaluation system with ease</p>
                    
                    <div class="academic-info">
                        <h5><i class="fas fa-calendar-alt me-2"></i>Academic Year: <?php echo $_SESSION['academic']['year'].' '.(ordinal_suffix1($_SESSION['academic']['semester'])) ?> Semester</h5>
                        <h6><i class="fas fa-chart-line me-2"></i>Evaluation Status: <?php echo $astat[$_SESSION['academic']['status']] ?></h6>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <i class="fas fa-university" style="font-size: 5rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="small-box stats-card stats-faculty">
            <div class="inner">
                <h3><?php echo $conn->query("SELECT COUNT(*) FROM faculty_list")->fetch_row()[0]; ?></h3>
                <p>Total Faculties</p>
            </div>
            <div class="icon">
                <i class="fa fa-user-friends"></i>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-sm-6 col-md-3">
        <div class="small-box stats-card stats-students">
            <div class="inner">
                <h3><?php echo $conn->query("SELECT COUNT(*) FROM student_list")->fetch_row()[0]; ?></h3>
                <p>Total Students</p>
            </div>
            <div class="icon">
                <i class="fa ion-ios-people-outline"></i>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-sm-6 col-md-3">
        <div class="small-box stats-card stats-users">
            <div class="inner">
                <h3><?php echo $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0]; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="icon">
                <i class="fa fa-users"></i>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-sm-6 col-md-3">
        <div class="small-box stats-card stats-classes">
            <div class="inner">
                <h3><?php echo $conn->query("SELECT COUNT(*) FROM class_list")->fetch_row()[0]; ?></h3>
                <p>Total Classes</p>
            </div>
            <div class="icon">
                <i class="fa fa-list-alt"></i>
            </div>
        </div>
    </div>
</div>