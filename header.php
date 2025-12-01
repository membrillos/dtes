<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php 
  date_default_timezone_set("Asia/Manila");
  
  ob_start();
  $title = isset($_GET['page']) ? ucwords(str_replace("_", ' ', $_GET['page'])) : "Home";
  ?>
  <title><?php echo $title ?> | <?php echo $_SESSION['system']['name'] ?></title>
  <?php ob_end_flush() ?>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="assets/plugins/fontawesome-free/css/all.min.css">
  <!-- Ionicons -->
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <!-- overlayScrollbars -->
  <link rel="stylesheet" href="assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
    <!-- DataTables -->
  <link rel="stylesheet" href="assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
   <!-- Select2 -->
  <link rel="stylesheet" href="assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
   <!-- SweetAlert2 -->
  <link rel="stylesheet" href="assets/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
   <!-- Jquery-UI -->
  <link rel="stylesheet" href="assets/plugins/jquery-ui/jquery-ui.min.css">
  <!-- Toastr -->
  <link rel="stylesheet" href="assets/plugins/toastr/toastr.min.css">
  <!-- dropzonejs -->
  <link rel="stylesheet" href="assets/plugins/dropzone/min/dropzone.min.css">
  <!-- DateTimePicker -->
  <link rel="stylesheet" href="assets/dist/css/jquery.datetimepicker.min.css">
  <!-- iCheck for checkboxes and radio inputs -->
  <link rel="stylesheet" href="assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- Switch Toggle -->
  <link rel="stylesheet" href="assets/plugins/bootstrap4-toggle/css/bootstrap4-toggle.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="assets/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="assets/dist/css/styles.css">
  
  <!-- Custom Dashboard Styling -->
  <style>
  /* Enhanced Dashboard Colors and Styling */
  :root {
    --primary-color: #667eea;
    --secondary-color: #764ba2;
    --success-color: #27ae60;
    --info-color: #3498db;
    --warning-color: #f39c12;
    --danger-color: #e74c3c;
    --dark-color: #2c3e50;
    --light-color: #ecf0f1;
  }
  
  /* Sidebar Enhancements */
  .main-sidebar {
    background: #2c3e50 !important;
  }
  
  .brand-link {
    background: #2c3e50 !important;
    color: white !important;
    border-bottom: 1px solid #34495e !important;
  }
  
  .brand-link h3 {
    color: white !important;
    font-weight: 700;
  }
  
  .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
    background-color: var(--primary-color) !important;
    color: white !important;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
  }
  
  .sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link:hover {
    background-color: rgba(102, 126, 234, 0.1) !important;
    color: var(--primary-color) !important;
  }
  
  /* Navbar Enhancements */
  .main-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
  }
  
  .navbar-nav .nav-link {
    color: rgba(255,255,255,0.9) !important;
  }
  
  .navbar-nav .nav-link:hover {
    color: white !important;
  }
  
  /* Content Area */
  .content-wrapper {
    background: #f8f9fa;
  }
  
  .content-header {
    background: white;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 20px;
    padding: 1rem 0;
  }
  
  .content-header h1 {
    color: #2c3e50;
    font-weight: 600;
    font-size: 1.5rem;
  }
  
  /* Card Enhancements */
  .card {
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border: none;
  }
  
  .card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    border-radius: 10px 10px 0 0 !important;
  }
  
  /* Button Enhancements */
  .btn-primary {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    transition: all 0.3s ease;
  }
  
  .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
  }
  
  .btn-success {
    background: linear-gradient(135deg, var(--success-color) 0%, #2ecc71 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
  }
  
  .btn-info {
    background: linear-gradient(135deg, var(--info-color) 0%, #5dade2 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
  }
  
  .btn-warning {
    background: linear-gradient(135deg, var(--warning-color) 0%, #f7dc6f 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(243, 156, 18, 0.3);
  }
  
  .btn-danger {
    background: linear-gradient(135deg, var(--danger-color) 0%, #e74c3c 100%);
    border: none;
    box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
  }
  
  /* Table Enhancements */
  .table {
    border-radius: 8px;
    overflow: hidden;
  }
  
  .table thead th {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    border: none;
    font-weight: 600;
  }
  
  /* Modal Enhancements */
  .modal-content {
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
  }
  
  .modal-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    border-radius: 15px 15px 0 0;
  }
  
  /* Form Enhancements */
  .form-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
  }
  
  /* Alert Enhancements */
  .alert-primary {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    border: none;
    color: white;
  }
  
  .alert-success {
    background: linear-gradient(135deg, var(--success-color) 0%, #2ecc71 100%);
    border: none;
    color: white;
  }
  
  .alert-info {
    background: linear-gradient(135deg, var(--info-color) 0%, #5dade2 100%);
    border: none;
    color: white;
  }
  
  .alert-warning {
    background: linear-gradient(135deg, var(--warning-color) 0%, #f7dc6f 100%);
    border: none;
    color: white;
  }
  
  .alert-danger {
    background: linear-gradient(135deg, var(--danger-color) 0%, #e74c3c 100%);
    border: none;
    color: white;
  }
  
  /* Footer Enhancements */
  .main-footer {
    background: #f8f9fa;
    border-top: 1px solid #dee2e6;
    color: #6c757d;
    font-size: 0.875rem;
    padding: 1rem 0;
  }
  
  .main-footer .float-right {
    color: #667eea;
    font-weight: 600;
  }
  
  /* Responsive Design */
  @media (max-width: 768px) {
    .main-sidebar {
      transform: translateX(-100%);
    }
    
    .sidebar-open .main-sidebar {
      transform: translateX(0);
    }
  }
  </style>
  
	<script src="assets/plugins/jquery/jquery.min.js"></script>
  <!-- jQuery UI 1.11.4 -->
  <script src="assets/plugins/jquery-ui/jquery-ui.min.js"></script>
 <!-- summernote -->
  <link rel="stylesheet" href="assets/plugins/summernote/summernote-bs4.min.css">
   <!-- Jquery-UI -->
  
</head>