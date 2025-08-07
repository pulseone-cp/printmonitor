<?php
/**
 * Printers controller
 * 
 * This file displays the list of printers and OID templates.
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
require_once __DIR__ . '/src/Model/OID.php';
require_once __DIR__ . '/src/Model/Statistic.php';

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
$statisticModel = new \Model\Statistic();

// Get all printers
$printers = $printerModel->findAll(null, [], 'name ASC');

// Enhance printer data with toner percentage and pages printed today
foreach ($printers as &$printer) {
    $printerObj = new \Model\Printer();
    $printerObj->fromArray($printer);
    
    // Get toner percentage
    $tonerPercentage = $printerObj->getLatestTonerPercentage();
    $printer['tonerPercentage'] = $tonerPercentage !== null ? round($tonerPercentage, 1) : null;
    
    // Get pages printed today
    $pagesToday = $printerObj->getTodaysPrintedPages();
    $printer['pagesToday'] = $pagesToday;
}
unset($printer); // Break the reference

// Get all OID templates with printer counts
$templates = $templateModel->getTemplatesUsedByPrinters();

// Assign data to template
$s->assign('pageTitle', 'Printers & Templates');
$s->assign('activePage', 'printers');
$s->assign('printers', $printers);
$s->assign('templates', $templates);

// Display printer list
$s->display('printers.tpl');