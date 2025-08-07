<?php
/**
 * Printer Detail controller
 * 
 * This file displays detailed information about a specific printer.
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
$oidModel = new \Model\OID();
$statisticModel = new \Model\Statistic();

// Get printer details
$printer = $printerModel->getPrinterWithTemplate($printerId);

if (!$printer) {
    // Printer not found, redirect to printer list
    $_SESSION['flash_message'] = 'Printer not found.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: ' . getRelativeUrl('printers.php'));
    exit;
}

// Get OIDs for this printer
$oids = $oidModel->getForPrinter($printerId);

// Get statistics for this printer (limit to 50 most recent)
$statistics = $statisticModel->getForPrinter($printerId, 50);

// Get latest statistic
$latestStat = $statisticModel->getLatestForPrinter($printerId);

// Get pages printed today
$printerObj = new \Model\Printer();
$printerObj->fromArray($printer);
$pagesToday = $printerObj->getTodaysPrintedPages();

// Prepare data for pages printed chart (last 30 days)
$pagesPrintedChartLabels = [];
$pagesPrintedChartData = [];

// Get daily page counts for the last 30 days
$dailyPageCounts = $statisticModel->getDailyPageCountsForPrinter($printerId, 30);

// Create an array of the last 30 days
$today = new DateTime();
$dates = [];
for ($i = 29; $i >= 0; $i--) {
    $date = clone $today;
    $date->modify("-$i days");
    $dateStr = $date->format('Y-m-d');
    $dates[$dateStr] = 0;
    $pagesPrintedChartLabels[] = $date->format('M d');
}

// Fill in the data from the database
foreach ($dailyPageCounts as $count) {
    $dateStr = (new DateTime($count['date']))->format('Y-m-d');
    if (isset($dates[$dateStr])) {
        $dates[$dateStr] = (int)$count['pagesPrinted'];
    }
}

// Convert to chart data array
$pagesPrintedChartData = array_values($dates);

// Prepare data for toner level chart
$tonerLevelChartLabels = [];
$tonerLevelChartData = [];

// Get toner level history for the last 30 days
$tonerLevelHistory = $statisticModel->getTonerLevelHistoryForPrinter($printerId, 30);

// Create an array of the last 30 days
$today = new DateTime();
$dates = [];
for ($i = 29; $i >= 0; $i--) {
    $date = clone $today;
    $date->modify("-$i days");
    $dateStr = $date->format('Y-m-d');
    $dates[$dateStr] = null;
    $tonerLevelChartLabels[] = $date->format('M d');
}

// Fill in the data from the database
foreach ($tonerLevelHistory as $history) {
    $dateStr = (new DateTime($history['date']))->format('Y-m-d');
    if (isset($dates[$dateStr])) {
        $dates[$dateStr] = round((float)$history['averageTonerPercentage'], 1);
    }
}

// Convert to chart data array, handling null values
$tonerLevelChartData = [];
$lastValidValue = null;
foreach ($dates as $value) {
    if ($value !== null) {
        $lastValidValue = $value;
        $tonerLevelChartData[] = $value;
    } else {
        // Use the last valid value or null if no valid value yet
        $tonerLevelChartData[] = $lastValidValue;
    }
}

// Assign data to template
$s->assign('pageTitle', 'Printer Detail: ' . $printer['name']);
$s->assign('activePage', 'printers');
$s->assign('printer', $printer);
$s->assign('oids', $oids);
$s->assign('statistics', $statistics);
$s->assign('latestStat', $latestStat ? $latestStat->toArray() : null);
$s->assign('pagesToday', $pagesToday);

$s->assign('pagesPrintedChartLabels', $pagesPrintedChartLabels);
$s->assign('pagesPrintedChartData', $pagesPrintedChartData);
$s->assign('tonerLevelChartLabels', $tonerLevelChartLabels);
$s->assign('tonerLevelChartData', $tonerLevelChartData);

// Display printer detail
$s->display('printer_detail.tpl');