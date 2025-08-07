<?php
/**
 * API Controller for the printer monitoring system
 * 
 * This file handles API requests from the crawler application.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection and models
require_once __DIR__ . '/../src/bootstrap.php';

// Include model classes
require_once __DIR__ . '/../src/Model/Model.php';
require_once __DIR__ . '/../src/Model/Printer.php';
require_once __DIR__ . '/../src/Model/OIDTemplate.php';
require_once __DIR__ . '/../src/Model/OID.php';
require_once __DIR__ . '/../src/Model/Statistic.php';

// Set content type to JSON
header('Content-Type: application/json');

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '/';

// Simple API key authentication
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$validApiKey = getenv('API_KEY') ?: 'default_api_key'; // Use environment variable or default

if ($apiKey !== $validApiKey) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Route the request
try {
    switch ($method) {
        case 'GET':
            handleGetRequest($path);
            break;
        case 'POST':
            handlePostRequest($path);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Handle GET requests
 * 
 * @param string $path The request path
 */
function handleGetRequest(string $path): void
{
    switch ($path) {
        case '/printers':
            getPrinters();
            break;
        case '/printers/active':
            getActivePrinters();
            break;
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
            break;
    }
}

/**
 * Handle POST requests
 * 
 * @param string $path The request path
 */
function handlePostRequest(string $path): void
{
    switch ($path) {
        case '/statistics':
            addStatistics();
            break;
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Endpoint not found']);
            break;
    }
}

/**
 * Get all printers with their OIDs
 */
function getPrinters(): void
{
    $printerModel = new \Model\Printer();
    $oidModel = new \Model\OID();
    
    $printers = $printerModel->findAll();
    $result = [];
    
    foreach ($printers as $printer) {
        $oids = $oidModel->getForPrinter($printer['printerId']);
        
        $result[] = [
            'id' => $printer['printerId'],
            'name' => $printer['name'],
            'hostname' => $printer['hostname'],
            'isActive' => (bool)$printer['isActive'],
            'lastUpdated' => $printer['lastUpdated'],
            'oids' => $oids
        ];
    }
    
    echo json_encode([
        'printers' => $result,
        'callback' => [
            'url' => getCallbackUrl(),
            'method' => 'POST'
        ]
    ]);
}

/**
 * Get active printers with their OIDs
 */
function getActivePrinters(): void
{
    $printerModel = new \Model\Printer();
    $oidModel = new \Model\OID();
    
    $printers = $printerModel->getActive();
    $result = [];
    
    foreach ($printers as $printer) {
        $oids = $oidModel->getForPrinter($printer['printerId']);
        
        $result[] = [
            'id' => $printer['printerId'],
            'name' => $printer['name'],
            'hostname' => $printer['hostname'],
            'isActive' => (bool)$printer['isActive'],
            'lastUpdated' => $printer['lastUpdated'],
            'oids' => $oids
        ];
    }
    
    echo json_encode([
        'printers' => $result,
        'callback' => [
            'url' => getCallbackUrl(),
            'method' => 'POST'
        ]
    ]);
}

/**
 * Add statistics from the crawler
 */
function addStatistics(): void
{
    // Get JSON data from request body
    $jsonData = file_get_contents('php://input');
    $data = json_decode($jsonData, true);
    
    if (!$data || !isset($data['printerId']) || !isset($data['values'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid data format']);
        return;
    }
    
    $printerId = (int)$data['printerId'];
    $values = $data['values'];
    
    // Validate printer ID
    $printerModel = new \Model\Printer();
    if (!$printerModel->find($printerId)) {
        http_response_code(404);
        echo json_encode(['error' => 'Printer not found']);
        return;
    }
    
    // Extract values
    $pageCount = null;
    $tonerMax = null;
    $tonerCurrent = null;
    
    foreach ($values as $value) {
        if (!isset($value['oid']) || !isset($value['value'])) {
            continue;
        }
        
        $oid = $value['oid'];
        $oidValue = (int)$value['value'];
        
        // Determine value type based on OID
        $oidModel = new \Model\OID();
        $oids = $oidModel->findAll('oidString = ?', [$oid]);
        
        if (empty($oids)) {
            continue;
        }
        
        $oidType = $oids[0]['type'];
        
        switch ($oidType) {
            case \Model\OID::TYPE_PAGE_COUNT:
                $pageCount = $oidValue;
                break;
            case \Model\OID::TYPE_TONER_MAX:
                $tonerMax = $oidValue;
                break;
            case \Model\OID::TYPE_TONER_CURRENT:
                $tonerCurrent = $oidValue;
                break;
        }
    }
    
    // Create statistic
    $statisticModel = new \Model\Statistic();
    $success = $statisticModel->createFromSNMPData($printerId, $pageCount, $tonerMax, $tonerCurrent);
    
    if ($success) {
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create statistic']);
    }
}

/**
 * Get the callback URL for the crawler
 * 
 * @return string The callback URL
 */
function getCallbackUrl(): string
{
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $baseUrl = $protocol . '://' . $host;
    
    return $baseUrl . '/api/statistics';
}