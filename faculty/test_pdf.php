<?php
// test_pdf.php
require_once '../vendor/autoload.php';

// CLEAR ALL OUTPUT BUFFERS
while (ob_get_level()) {
    ob_end_clean();
}

try {
    echo "Testing TCPDF...<br>";
    
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Test System');
    $pdf->SetAuthor('Test Author');
    $pdf->SetTitle('Test PDF');
    
    // Remove header and footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', '', 16);
    $pdf->Cell(0, 10, 'TEST PDF - TCPDF IS WORKING!', 0, 1, 'C');
    
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(0, 10, 'Date: ' . date('Y-m-d H:i:s'), 0, 1);
    $pdf->Cell(0, 10, 'If you can see this, TCPDF is installed correctly.', 0, 1);
    
    // Output PDF
    $pdf->Output('test_output.pdf', 'I');
    
} catch (Exception $e) {
    echo '<h3>TCPDF Error:</h3>';
    echo '<pre>' . $e->getMessage() . '</pre>';
    
    echo '<h3>Checking TCPDF installation:</h3>';
    $tcpdf_path = '../vendor/tecnickcom/tcpdf';
    if (is_dir($tcpdf_path)) {
        echo '✓ TCPDF directory exists<br>';
    } else {
        echo '✗ TCPDF directory not found at: ' . $tcpdf_path . '<br>';
    }
}
?>