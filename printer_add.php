<?php
/**
 * Printer Add controller
 * 
 * This file handles adding a new printer.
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

// Initialize models
$printerModel = new \Model\Printer();
$templateModel = new \Model\OIDTemplate();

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
        // Create new printer
        $printer = new \Model\Printer();
        $printer->name = $name;
        $printer->hostname = $hostname;
        $printer->isActive = $isActive;
        
        if ($printer->save()) {
            // Assign template if selected
            if (!empty($oidTemplateId)) {
                $printer->assignTemplate($oidTemplateId);
            }
            
            // Set success message
            $_SESSION['flash_message'] = 'Printer added successfully.';
            $_SESSION['flash_type'] = 'success';
            
            // Redirect to printer list
            header('Location: ' . getRelativeUrl('printers.php'));
            exit;
        } else {
            $errors[] = 'Failed to add printer.';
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

// Get default template
$defaultTemplate = $templateModel->getDefaultTemplate();

// Assign data to template
$s->assign('pageTitle', 'Add Printer');
$s->assign('activePage', 'printers');
$s->assign('isEdit', false);
$s->assign('printer', []);
$s->assign('templates', $templates);
$s->assign('templateDescriptions', $templateDescriptions);
$s->assign('selectedTemplate', null);

// Display printer form
$s->display('printer_form.tpl');