<?php
/**
 * Test script for the printer monitoring system
 * 
 * This script tests the functionality of the printer monitoring system.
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
require_once __DIR__ . '/src/Model/User.php';

// Function to run tests
function runTests(): void
{
    echo "Starting tests...\n";
    
    // Test database connection
    testDatabaseConnection();
    
    // Test printer CRUD operations
    testPrinterCRUD();
    
    // Test OID template CRUD operations
    testOIDTemplateCRUD();
    
    // Test statistics
    testStatistics();
    
    // Test API endpoints
    testAPIEndpoints();
    
    echo "All tests completed.\n";
}

// Test database connection
function testDatabaseConnection(): void
{
    global $d;
    
    echo "Testing database connection... ";
    
    try {
        $result = $d->queryPDO("SELECT 1");
        echo "OK\n";
    } catch (\Database\DatabaseQueryException $e) {
        echo "FAILED: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// Test printer CRUD operations
function testPrinterCRUD(): void
{
    echo "Testing printer CRUD operations...\n";
    
    // Create a printer
    echo "  Creating printer... ";
    $printer = new \Model\Printer();
    $printer->name = "Test Printer";
    $printer->hostname = "test-printer.example.com";
    $printer->isActive = true;
    
    if ($printer->save()) {
        echo "OK (ID: " . $printer->printerId . ")\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    $printerId = $printer->printerId;
    
    // Read the printer
    echo "  Reading printer... ";
    $printer = new \Model\Printer();
    if ($printer->find($printerId)) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Update the printer
    echo "  Updating printer... ";
    $printer->name = "Updated Test Printer";
    if ($printer->save()) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Delete the printer
    echo "  Deleting printer... ";
    if ($printer->delete()) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    echo "Printer CRUD operations test completed.\n";
}

// Test OID template CRUD operations
function testOIDTemplateCRUD(): void
{
    echo "Testing OID template CRUD operations...\n";
    
    // Create an OID template
    echo "  Creating OID template... ";
    $template = new \Model\OIDTemplate();
    $template->name = "Test Template";
    $template->description = "Test template description";
    $template->isDefault = false;
    
    if ($template->save()) {
        echo "OK (ID: " . $template->oidTemplateId . ")\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    $templateId = $template->oidTemplateId;
    
    // Create OIDs for the template
    echo "  Creating OIDs for template... ";
    $oids = [
        [
            'name' => 'Test Page Count',
            'oidString' => '.1.3.6.1.4.1.1347.42.2.5.1.1.3.1',
            'type' => \Model\OID::TYPE_PAGE_COUNT
        ],
        [
            'name' => 'Test Toner Max',
            'oidString' => '.1.3.6.1.2.1.43.11.1.1.8.1.1',
            'type' => \Model\OID::TYPE_TONER_MAX
        ],
        [
            'name' => 'Test Toner Current',
            'oidString' => '.1.3.6.1.2.1.43.11.1.1.9.1.1',
            'type' => \Model\OID::TYPE_TONER_CURRENT
        ]
    ];
    
    $success = true;
    foreach ($oids as $oidData) {
        $oid = new \Model\OID();
        $oid->oidTemplateId = $templateId;
        $oid->name = $oidData['name'];
        $oid->oidString = $oidData['oidString'];
        $oid->type = $oidData['type'];
        
        if (!$oid->save()) {
            $success = false;
            break;
        }
    }
    
    if ($success) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Read the template with OIDs
    echo "  Reading template with OIDs... ";
    $template = new \Model\OIDTemplate();
    $templateWithOIDs = $template->getTemplateWithOIDs($templateId);
    
    if ($templateWithOIDs && count($templateWithOIDs['oids']) === 3) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Delete the template and its OIDs
    echo "  Deleting template and OIDs... ";
    $template = new \Model\OIDTemplate();
    if ($template->find($templateId) && $template->deleteWithOIDs()) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    echo "OID template CRUD operations test completed.\n";
}

// Test statistics
function testStatistics(): void
{
    echo "Testing statistics...\n";
    
    // Create a printer for testing
    echo "  Creating test printer... ";
    $printer = new \Model\Printer();
    $printer->name = "Statistics Test Printer";
    $printer->hostname = "stats-test-printer.example.com";
    $printer->isActive = true;
    
    if ($printer->save()) {
        echo "OK (ID: " . $printer->printerId . ")\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    $printerId = $printer->printerId;
    
    // Create statistics for the printer
    echo "  Creating statistics for printer... ";
    $statistic = new \Model\Statistic();
    
    // Create statistics for the last 7 days
    $success = true;
    $today = new DateTime();
    
    for ($i = 6; $i >= 0; $i--) {
        $date = clone $today;
        $date->modify("-$i days");
        
        // Morning statistic
        $morningDate = clone $date;
        $morningDate->setTime(8, 0, 0);
        
        $pageCount = 1000 + ($i * 100);
        $tonerMax = 3000;
        $tonerCurrent = 3000 - ($i * 200);
        
        $statistic = new \Model\Statistic();
        $statistic->printerId = $printerId;
        $statistic->timestamp = $morningDate->format('Y-m-d H:i:s');
        $statistic->pageCount = $pageCount;
        $statistic->tonerMax = $tonerMax;
        $statistic->tonerCurrent = $tonerCurrent;
        $statistic->tonerPercentage = ($tonerCurrent * 100) / $tonerMax;
        
        if (!$statistic->save()) {
            $success = false;
            break;
        }
        
        // Evening statistic
        $eveningDate = clone $date;
        $eveningDate->setTime(17, 0, 0);
        
        $pageCount += 50;
        
        $statistic = new \Model\Statistic();
        $statistic->printerId = $printerId;
        $statistic->timestamp = $eveningDate->format('Y-m-d H:i:s');
        $statistic->pageCount = $pageCount;
        $statistic->tonerMax = $tonerMax;
        $statistic->tonerCurrent = $tonerCurrent;
        $statistic->tonerPercentage = ($tonerCurrent * 100) / $tonerMax;
        
        if (!$statistic->save()) {
            $success = false;
            break;
        }
    }
    
    if ($success) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Test getting statistics
    echo "  Getting statistics for printer... ";
    $statistics = $statistic->getForPrinter($printerId);
    
    if (count($statistics) === 14) {
        echo "OK\n";
    } else {
        echo "FAILED (got " . count($statistics) . " statistics, expected 14)\n";
        return;
    }
    
    // Test getting daily page counts
    echo "  Getting daily page counts... ";
    $dailyPageCounts = $statistic->getDailyPageCountsForPrinter($printerId);
    
    if (count($dailyPageCounts) > 0) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Test getting toner level history
    echo "  Getting toner level history... ";
    $tonerLevelHistory = $statistic->getTonerLevelHistoryForPrinter($printerId);
    
    if (count($tonerLevelHistory) > 0) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Test getting pages printed today
    echo "  Getting pages printed today... ";
    $pagesToday = $printer->getTodaysPrintedPages();
    
    echo "OK (Pages today: $pagesToday)\n";
    
    // Clean up
    echo "  Cleaning up test data... ";
    
    // Delete statistics
    $success = true;
    foreach ($statistics as $stat) {
        $statObj = new \Model\Statistic();
        if ($statObj->find($stat['statisticId']) && !$statObj->delete()) {
            $success = false;
            break;
        }
    }
    
    // Delete printer
    if ($success && $printer->delete()) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    echo "Statistics test completed.\n";
}

// Test API endpoints
function testAPIEndpoints(): void
{
    echo "Testing API endpoints...\n";
    
    // Create a test printer
    echo "  Creating test printer... ";
    $printer = new \Model\Printer();
    $printer->name = "API Test Printer";
    $printer->hostname = "api-test-printer.example.com";
    $printer->isActive = true;
    
    if ($printer->save()) {
        echo "OK (ID: " . $printer->printerId . ")\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    $printerId = $printer->printerId;
    
    // Create a test OID template
    echo "  Creating test OID template... ";
    $template = new \Model\OIDTemplate();
    $template->name = "API Test Template";
    $template->description = "API test template description";
    $template->isDefault = false;
    
    if ($template->save()) {
        echo "OK (ID: " . $template->oidTemplateId . ")\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    $templateId = $template->oidTemplateId;
    
    // Create OIDs for the template
    echo "  Creating OIDs for template... ";
    $oids = [
        [
            'name' => 'API Test Page Count',
            'oidString' => '.1.3.6.1.4.1.1347.42.2.5.1.1.3.1',
            'type' => \Model\OID::TYPE_PAGE_COUNT
        ],
        [
            'name' => 'API Test Toner Max',
            'oidString' => '.1.3.6.1.2.1.43.11.1.1.8.1.1',
            'type' => \Model\OID::TYPE_TONER_MAX
        ],
        [
            'name' => 'API Test Toner Current',
            'oidString' => '.1.3.6.1.2.1.43.11.1.1.9.1.1',
            'type' => \Model\OID::TYPE_TONER_CURRENT
        ]
    ];
    
    $success = true;
    foreach ($oids as $oidData) {
        $oid = new \Model\OID();
        $oid->oidTemplateId = $templateId;
        $oid->name = $oidData['name'];
        $oid->oidString = $oidData['oidString'];
        $oid->type = $oidData['type'];
        
        if (!$oid->save()) {
            $success = false;
            break;
        }
    }
    
    if ($success) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Assign template to printer
    echo "  Assigning template to printer... ";
    if ($printer->assignTemplate($templateId)) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Test API endpoint for getting printers
    echo "  Testing API endpoint for getting printers... ";
    
    // Simulate API request
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['PATH_INFO'] = '/printers/active';
    $_SERVER['HTTP_X_API_KEY'] = 'default_api_key';
    
    // Capture output
    ob_start();
    include __DIR__ . '/api/index.php';
    $output = ob_get_clean();
    
    // Check if output is valid JSON
    $data = json_decode($output, true);
    
    if ($data && isset($data['printers']) && is_array($data['printers'])) {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Test API endpoint for submitting statistics
    echo "  Testing API endpoint for submitting statistics... ";
    
    // Simulate API request
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['PATH_INFO'] = '/statistics';
    $_SERVER['HTTP_X_API_KEY'] = 'default_api_key';
    
    // Create test data
    $testData = [
        'printerId' => $printerId,
        'values' => [
            [
                'oid' => '.1.3.6.1.4.1.1347.42.2.5.1.1.3.1',
                'value' => 2000
            ],
            [
                'oid' => '.1.3.6.1.2.1.43.11.1.1.8.1.1',
                'value' => 3000
            ],
            [
                'oid' => '.1.3.6.1.2.1.43.11.1.1.9.1.1',
                'value' => 2400
            ]
        ]
    ];
    
    // Set input data
    $GLOBALS['HTTP_RAW_POST_DATA'] = json_encode($testData);
    
    // Capture output
    ob_start();
    include __DIR__ . '/api/index.php';
    $output = ob_get_clean();
    
    // Check if output is valid JSON
    $data = json_decode($output, true);
    
    if ($data && isset($data['status']) && $data['status'] === 'success') {
        echo "OK\n";
    } else {
        echo "FAILED\n";
        return;
    }
    
    // Clean up
    echo "  Cleaning up test data... ";
    
    // Get statistics for the printer
    $statistic = new \Model\Statistic();
    $statistics = $statistic->getForPrinter($printerId);
    
    // Delete statistics
    $success = true;
    foreach ($statistics as $stat) {
        $statObj = new \Model\Statistic();
        if ($statObj->find($stat['statisticId']) && !$statObj->delete()) {
            $success = false;
            break;
        }
    }
    
    // Delete OIDs
    $oidModel = new \Model\OID();
    $oids = $oidModel->getByTemplateId($templateId);
    
    foreach ($oids as $oid) {
        $oidObj = new \Model\OID();
        if ($oidObj->find($oid['oidId']) && !$oidObj->delete()) {
            $success = false;
            break;
        }
    }
    
    // Delete template
    if ($success && $template->delete()) {
        // Delete printer
        if ($printer->delete()) {
            echo "OK\n";
        } else {
            echo "FAILED\n";
            return;
        }
    } else {
        echo "FAILED\n";
        return;
    }
    
    echo "API endpoints test completed.\n";
}

// Run tests
runTests();