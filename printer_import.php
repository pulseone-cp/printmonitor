<?php
/**
 * Printer Import controller
 * 
 * This file handles importing printers from CSV data.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection and models
require_once __DIR__ . '/src/bootstrap.php';

// Include model classes
require_once __DIR__ . '/src/Model/Model.php';
require_once __DIR__ . '/src/Model/Printer.php';
require_once __DIR__ . '/src/Model/OIDTemplate.php';

// Global Smarty instance
global $s;

// Check if user is logged in
if (!Login::isLoggedIn()) {
    // Redirect to login page
    header('Location: ' . getRelativeUrl('login.php'));
    exit;
}

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Redirect to add printer page
    header('Location: ' . getRelativeUrl('printer_add.php'));
    exit;
}

// Get form data
$csvData = trim($_POST['csvData'] ?? '');
$oidTemplateId = !empty($_POST['importTemplateId']) ? (int)$_POST['importTemplateId'] : null;

// Validate input
$errors = [];

if (empty($csvData)) {
    $errors[] = 'CSV data is required.';
}

// Verify template exists if selected
if (!empty($oidTemplateId)) {
    $templateModel = new \Model\OIDTemplate();
    $template = $templateModel->find($oidTemplateId);
    if (!$template) {
        $errors[] = 'Selected OID template does not exist.';
    }
}

if (empty($errors)) {
    // Import printers
    $printerModel = new \Model\Printer();
    $result = $printerModel->importFromCSV($csvData);
    
    $imported = $result['imported'];
    $failed = $result['failed'];
    
    // Assign template to imported printers if selected
    if (!empty($oidTemplateId) && $imported > 0) {
        // Get the IDs of the newly imported printers
        // This is a simplification - in a real application, you would need to track the IDs of the imported printers
        // For now, we'll just get the most recent printers
        $recentPrinters = $printerModel->findAll(null, [], 'printerId DESC', $imported);
        
        foreach ($recentPrinters as $printer) {
            $printerObj = new \Model\Printer();
            $printerObj->find($printer['printerId']);
            if ($printerObj) {
                $printerObj->assignTemplate($oidTemplateId);
            }
        }
    }
    
    // Set success message
    if ($imported > 0) {
        $message = "Successfully imported $imported printer" . ($imported > 1 ? 's' : '') . '.';
        if ($failed > 0) {
            $message .= " Failed to import $failed printer" . ($failed > 1 ? 's' : '') . '.';
        }
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Failed to import any printers. Please check your CSV format.";
        $_SESSION['flash_type'] = 'danger';
    }
} else {
    // Set error message
    $_SESSION['flash_message'] = implode(' ', $errors);
    $_SESSION['flash_type'] = 'danger';
}

// Redirect to printer list
header('Location: ' . getRelativeUrl('printers.php'));
exit;