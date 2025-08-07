<?php
/**
 * Dashboard controller
 * 
 * This file displays the main dashboard of the application.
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
$statisticModel = new \Model\Statistic();

// Get summary data
$totalPrinters = $printerModel->count();
$activePrinters = $printerModel->count('isActive = ?', [true]);

// Get pages printed today
$pagesPrintedToday = $statisticModel->getTotalPagesPrintedToday();

// Get printers with low toner (less than 30%)
$printersWithLowToner = [];
$lowTonerCount = 0;

$allPrinters = $printerModel->getActive();
foreach ($allPrinters as $printer) {
    $printerObj = new \Model\Printer();
    $printerObj->fromArray($printer);
    $tonerPercentage = $printerObj->getLatestTonerPercentage();
    
    if ($tonerPercentage !== null && $tonerPercentage < 30) {
        $printer['tonerPercentage'] = round($tonerPercentage, 1);
        $printersWithLowToner[] = $printer;
        $lowTonerCount++;
    }
}

// Sort printers with low toner by toner percentage (ascending)
usort($printersWithLowToner, function($a, $b) {
    return $a['tonerPercentage'] <=> $b['tonerPercentage'];
});

// Limit to 5 printers with lowest toner
$printersWithLowToner = array_slice($printersWithLowToner, 0, 5);

// Get recent activity (last updated printers)
$recentActivity = $printerModel->findAll(null, [], 'lastUpdated DESC', 5);

// Prepare data for pages printed chart (last 7 days)
$pagesPrintedChartLabels = [];
$pagesPrintedChartData = [];

$today = new DateTime();
for ($i = 6; $i >= 0; $i--) {
    $date = clone $today;
    $date->modify("-$i days");
    
    $pagesPrintedChartLabels[] = $date->format('M d');
    
    // Get total pages printed for this day
    $dayStart = clone $date;
    $dayStart->setTime(0, 0, 0);
    
    $dayEnd = clone $date;
    $dayEnd->setTime(23, 59, 59);
    
    $totalPages = 0;
    
    foreach ($allPrinters as $printer) {
        $printerId = $printer['printerId'];
        
        $earliestStat = $statisticModel->getEarliestForPrinterOnDate($printerId, $dayStart);
        $latestStat = $statisticModel->getLatestForPrinterOnDate($printerId, $dayStart);
        
        if ($earliestStat && $latestStat) {
            $earliestPageCount = $earliestStat->pageCount;
            $latestPageCount = $latestStat->pageCount;
            
            if ($earliestPageCount !== null && $latestPageCount !== null) {
                $totalPages += max(0, $latestPageCount - $earliestPageCount);
            }
        }
    }
    
    $pagesPrintedChartData[] = $totalPages;
}

// Prepare data for toner levels chart
$tonerLevelsChartLabels = ['90-100%', '70-89%', '30-69%', '10-29%', '0-9%'];
$tonerLevelsChartData = [0, 0, 0, 0, 0];

foreach ($allPrinters as $printer) {
    $printerObj = new \Model\Printer();
    $printerObj->fromArray($printer);
    $tonerPercentage = $printerObj->getLatestTonerPercentage();
    
    if ($tonerPercentage !== null) {
        if ($tonerPercentage >= 90) {
            $tonerLevelsChartData[0]++;
        } elseif ($tonerPercentage >= 70) {
            $tonerLevelsChartData[1]++;
        } elseif ($tonerPercentage >= 30) {
            $tonerLevelsChartData[2]++;
        } elseif ($tonerPercentage >= 10) {
            $tonerLevelsChartData[3]++;
        } else {
            $tonerLevelsChartData[4]++;
        }
    }
}

// Assign data to template
$s->assign('pageTitle', 'Dashboard');
$s->assign('activePage', 'dashboard');

$s->assign('totalPrinters', $totalPrinters);
$s->assign('activePrinters', $activePrinters);
$s->assign('pagesPrintedToday', $pagesPrintedToday);
$s->assign('lowTonerPrinters', $lowTonerCount);

$s->assign('printersWithLowToner', $printersWithLowToner);
$s->assign('recentActivity', $recentActivity);

$s->assign('pagesPrintedChartLabels', $pagesPrintedChartLabels);
$s->assign('pagesPrintedChartData', $pagesPrintedChartData);

$s->assign('tonerLevelsChartLabels', $tonerLevelsChartLabels);
$s->assign('tonerLevelsChartData', $tonerLevelsChartData);

// Display dashboard
$s->display('dashboard.tpl');