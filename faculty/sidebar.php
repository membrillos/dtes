<?php
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="dropdown">
        <a href="./" class="brand-link">
            <h3 class="text-center p-0 m-0"><b>Faculty Panel</b></h3>
        </a>
    </div>
    <div class="sidebar">
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column nav-flat" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item dropdown">
                    <a href="./index.php?page=home" class="nav-link <?php echo $page == 'home' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a href="./index.php?page=evaluations" class="nav-link <?php echo $page == 'evaluations' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-clipboard-list"></i>
                        <p>Evaluations Result</p>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a href="./index.php?page=consultations" class="nav-link <?php echo $page == 'consultations' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-chalkboard-teacher"></i>
                        <p>Consultations Requests</p>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a href="./index.php?page=development_plans" class="nav-link <?php echo $page == 'development_plans' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-chart-bar"></i>
                        <p>Development Plans</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>