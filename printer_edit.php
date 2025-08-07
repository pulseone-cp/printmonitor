<?php
/**
 * Printer Edit controller
 * 
 * This file handles editing an existing printer.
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

// Get printer ID from URL parameter
$printerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($printerId <= 0) {
    // Invalid printer ID, redirect to printer list
    $_SESSION['flash_message'] = 'Invalid printer ID.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . getRelativeUrl('printers.php'));
    exit;
}

// Initialize models
$printerModel = new \Model\Printer();
$templateModel = new \Model\OIDTemplate();

// Get printer details
$printer = $printerModel->getPrinterWithTemplate($printerId);

if (!$printer) {
    // Printer not found, redirect to printer list
    $_SESSION['flash_message'] = 'Printer not found.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . getRelativeUrl('printers.php'));
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $hostname = trim($_POST['hostname'] ?? '');
    $isActive = isset($_POST['isActive']) ? (bool)$_POST['isActive'] : false;
    $oidTemplateId = !empty($_POST['oidTemplateId']) ? (int)$_POST['oidTemplateId'] : null;
    
    // Validate input
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Name is required.';
    }
    
    if (empty($hostname)) {
        $errors[] = 'Hostname/IP is required.';
    }
    
    if (!empty($oidTemplateId)) {
        // Verify template exists
        $template = $templateModel->find($oidTemplateId);
        if (!$template) {
            $errors[] = 'Selected OID template does not exist.';
        }
    }
    
    if (empty($errors)) {
        // Update printer
        $printerObj = new \Model\Printer();
        $printerObj->find($printerId);
        
        if ($printerObj) {
            $printerObj->name = $name;
            $printerObj->hostname = $hostname;
            $printerObj->isActive = $isActive;
            
            if ($printerObj->save()) {
                // Assign template if selected
                if (!empty($oidTemplateId)) {
                    $printerObj->assignTemplate($oidTemplateId);
                }
                
                // Set success message
                $_SESSION['flash_message'] = 'Printer updated successfully.';
                $_SESSION['flash_type'] = 'success';
                
                // Redirect to printer list
                header('Location: ' . getRelativeUrl('printers.php'));
                exit;
            } else {
                $errors[] = 'Failed to update printer.';
            }
        } else {
            $errors[] = 'Printer not found.';
        }
    }
    
    // If we get here, there were errors
    if (!empty($errors)) {
        $errorMessage = implode(' ', $errors);
        $_SESSION['flash_message'] = $errorMessage;
        $_SESSION['flash_type'] = 'danger';
    }
}

// Get all templates
$templates = $templateModel->findAll();

// Prepare template descriptions for JavaScript
$templateDescriptions = [];
foreach ($templates as $template) {
    $templateDescriptions[$template['oidTemplateId']] = $template['description'];
}

// Get selected template
$selectedTemplate = null;
if (!empty($printer['oidTemplateId'])) {
    foreach ($templates as $template) {
        if ($template['oidTemplateId'] == $printer['oidTemplateId']) {
            $selectedTemplate = $template;
            break;
        }
    }
}

// Assign data to template
$s->assign('pageTitle', 'Edit Printer: ' . $printer['name']);
$s->assign('activePage', 'printers');
$s->assign('isEdit', true);
$s->assign('printer', $printer);
$s->assign('templates', $templates);
$s->assign('templateDescriptions', $templateDescriptions);
$s->assign('selectedTemplate', $selectedTemplate);

// Display printer form
$s->display('printer_form.tpl');