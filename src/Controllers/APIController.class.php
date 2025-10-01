<?php

namespace Controllers;

use Models\Printer;
use Models\OID;
use Models\OIDTemplate;

/**
 * API controller
 */
class APIController extends Controller
{
    /**
     * Handle API request
     *
     * @return void
     */
    public function handle(): void
    {
        // Get endpoint
        $endpoint = $this->get('endpoint', '');
        
        // Handle endpoint
        switch ($endpoint) {
            case 'printers':
                $this->getPrinters();
                break;
            case 'submit':
                $this->submitData();
                break;
            case 'export':
                $this->exportData();
                break;
            case 'toner_level':
                $this->getTonerLevelByHostname();
                break;
            case 'documentation':
                $this->showDocumentation();
                break;
            default:
                $this->jsonError('Invalid endpoint', null, 404);
                break;
        }
    }
    
    /**
     * Get printers and OIDs to monitor
     *
     * @return void
     */
    private function getPrinters(): void
    {
        // Get callback URL
        $callbackUrl = $this->get('callback');
        
        if (empty($callbackUrl)) {
            $this->jsonError('Callback URL is required');
            return;
        }
        
        // Get all active printers
        $printers = Printer::getAll();
        
        $result = [];
        
        // For each printer, get OIDs to monitor
        foreach ($printers as $printer) {
            $printerId = $printer->getPrinterId();
            $template = OIDTemplate::getByPrinter($printerId);
            
            if (!$template) {
                // Skip printers without a template
                continue;
            }
            
            $oids = $template->getOIDs();
            
            $printerData = [
                'id' => $printerId,
                'name' => $printer->getName(),
                'hostname' => $printer->getHostname(),
                'oids' => []
            ];
            
            foreach ($oids as $oid) {
                $printerData['oids'][] = [
                    'id' => $oid->getOidId(),
                    'string' => $oid->getOidString(),
                    'type' => $oid->getType()
                ];
            }
            
            $result[] = $printerData;
        }
        
        // Return printer data
        $this->jsonSuccess('', [
            'printers' => $result,
            'callback' => $callbackUrl
        ]);
    }
    
    /**
     * Submit monitoring data
     *
     * @return void
     */
    private function submitData(): void
    {
        // Check if request is POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', null, 405);
            return;
        }
        
        // Get JSON data
        $jsonData = file_get_contents('php://input');
        $data = json_decode($jsonData, true);
        
        if (!$data) {
            $this->jsonError('Invalid JSON data');
            return;
        }
        
        // Validate data
        if (!isset($data['printer_id']) || !isset($data['values'])) {
            $this->jsonError('Missing required fields');
            return;
        }
        
        $printerId = (int)$data['printer_id'];
        $values = $data['values'];
        
        // Check if printer exists
        $printer = Printer::getById($printerId);
        if (!$printer) {
            $this->jsonError('Printer not found', null, 404);
            return;
        }
        
        // Update printer last updated timestamp
        $printer->updateLastUpdated();
        
        // Process values
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $success = 0;
        $failed = 0;
        
        foreach ($values as $value) {
            if (!isset($value['oid_id']) || !isset($value['value'])) {
                $failed++;
                continue;
            }
            
            $oidId = (int)$value['oid_id'];
            $rawValue = (int)$value['value'];
            
            // Get OID
            $oid = OID::getById($oidId);
            if (!$oid) {
                $failed++;
                continue;
            }
            
            // Calculate value based on OID type
            $calculatedValue = $rawValue;
            
            if ($oid->getType() === OID::TYPE_TONER_CURRENT) {
                $pct = $printer->calculateTonerPercentageFromRaw($rawValue);
                $calculatedValue = $pct !== null ? $pct : null;
            }
            
            // Insert into database
            try {
                global $d;
                $d->queryPDO(
                    "INSERT INTO {$prefix}printer_stat (printerId, oidId, rawValue, calculatedValue) 
                     VALUES (?, ?, ?, ?)",
                    [$printerId, $oidId, $rawValue, $calculatedValue]
                );
                $success++;
            } catch (\Exception $e) {
                $failed++;
            }
        }
        
        // Return result
        $this->jsonSuccess('Data submitted successfully', [
            'success' => $success,
            'failed' => $failed
        ]);
    }
    
    /**
     * Export data for Excel/PowerBI
     *
     * @return void
     */
    private function exportData(): void
    {
        // Check if user is authenticated
        if (!$this->isAuthenticated()) {
            $this->jsonError('Authentication required', null, 401);
            return;
        }
        
        // Get export type
        $type = $this->get('type', 'printers');
        
        switch ($type) {
            case 'printers':
                $this->exportPrinters();
                break;
            case 'stats':
                $this->exportStats();
                break;
            case 'recent_activity':
                $days = (int)$this->get('days', 15);
                if ($days < 1) { $days = 1; }
                if ($days > 365) { $days = 365; }
                $stats = Printer::getTotalDailyPages($days);
                $this->jsonSuccess('', [
                    'type' => 'recent_activity',
                    'days' => $days,
                    'stats' => $stats,
                    'generated' => date('Y-m-d H:i:s')
                ]);
                break;
            default:
                $this->jsonError('Invalid export type');
                break;
        }
    }
    
    /**
     * Export printers
     *
     * @return void
     */
    private function exportPrinters(): void
    {
        // Get all printers
        $printers = Printer::getAll();
        
        $result = [];
        
        foreach ($printers as $printer) {
            $printerId = $printer->getPrinterId();
            
            // Get current toner level via unified method
            $tonerLevel = $printer->getTonerLevel() ?? 0;
            
            // Get current page count
            $pageCount = 0;
            $pageStats = Printer::getStatistics($printerId, OID::TYPE_PAGE_COUNT, 1);
            if (!empty($pageStats)) {
                $pageCount = $pageStats[0]['rawValue'];
            }
            
            $result[] = [
                'id' => $printerId,
                'name' => $printer->getName(),
                'hostname' => $printer->getHostname(),
                'description' => $printer->getDescription(),
                'lastUpdated' => $printer->getLastUpdated(),
                'created' => $printer->getCreated(),
                'active' => $printer->isActive(),
                'tonerLevel' => $tonerLevel,
                'pageCount' => $pageCount
            ];
        }
        
        // Return printer data
        $this->jsonSuccess('', [
            'printers' => $result,
            'count' => count($result),
            'generated' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Export statistics
     *
     * @return void
     */
    private function exportStats(): void
    {
        // Get parameters
        $printerId = (int)$this->get('printer_id');
        $days = (int)$this->get('days', 30);
        // Clamp days to sane bounds
        if ($days < 1) { $days = 1; }
        if ($days > 365) { $days = 365; }
        $statTypeParam = $this->get('stat_type', OID::TYPE_PAGE_COUNT);

        // Validate parameters
        if ($printerId <= 0) {
            $this->jsonError('Printer ID is required');
            return;
        }
        
        // Check if printer exists
        $printer = Printer::getById($printerId);
        if (!$printer) {
            $this->jsonError('Printer not found', null, 404);
            return;
        }

        // Handle special aggregated types that are not raw OID types
        $normalized = strtolower((string)$statTypeParam);
        if ($normalized === 'totalpagecount' || $normalized === 'total_page_count' || $normalized === 'page_count_total') {
            $series = Printer::getDailyMaxTotalPageCount($printerId, $days);
            $this->jsonSuccess('', [
                'printer' => [
                    'id' => $printerId,
                    'name' => $printer->getName(),
                    'hostname' => $printer->getHostname()
                ],
                'type' => 'totalPageCount',
                'days' => $days,
                'stats' => $series,
                'generated' => date('Y-m-d H:i:s')
            ]);
            return;
        }
        
        // For raw OID types, ensure it's one of the known values
        $type = $statTypeParam;
        $allowedTypes = [OID::TYPE_PAGE_COUNT, OID::TYPE_TONER_CURRENT, OID::TYPE_TONER_MAX];
        if (!in_array($type, $allowedTypes, true)) {
            $type = OID::TYPE_PAGE_COUNT;
        }
        
        // Get statistics
        $stats = Printer::getStatistics($printerId, $type, $days);
        
        // If type is page_count, calculate daily pages
        if ($type === OID::TYPE_PAGE_COUNT) {
            $dailyPages = Printer::getDailyPageCounts($printerId, $days);
            
            // Return daily page counts
            $this->jsonSuccess('', [
                'printer' => [
                    'id' => $printerId,
                    'name' => $printer->getName(),
                    'hostname' => $printer->getHostname()
                ],
                'type' => $type,
                'days' => $days,
                'stats' => $dailyPages,
                'generated' => date('Y-m-d H:i:s')
            ]);
        } else {
            // Return raw statistics
            $this->jsonSuccess('', [
                'printer' => [
                    'id' => $printerId,
                    'name' => $printer->getName(),
                    'hostname' => $printer->getHostname()
                ],
                'type' => $type,
                'days' => $days,
                'stats' => $stats,
                'generated' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    /**
     * Get toner level by hostname
     *
     * @return void
     */
    private function getTonerLevelByHostname(): void
    {
        $hostname = $this->get('hostname', '');
        if (empty($hostname)) {
            $this->jsonError('Hostname is required');
            return;
        }
        $printer = Printer::getByHostname($hostname);
        if (!$printer) {
            $this->jsonError('Printer not found', null, 404);
            return;
        }
        $level = $printer->getTonerLevel();
        $this->jsonSuccess('', [
            'printer' => [
                'id' => $printer->getPrinterId(),
                'name' => $printer->getName(),
                'hostname' => $printer->getHostname(),
            ],
            'tonerLevel' => $level,
        ]);
    }
    
    /**
     * Show API documentation
     *
     * @return void
     */
    private function showDocumentation(): void
    {
        // Render API documentation template
        $this->render('api_documentation', [
            'pageTitle' => 'API Documentation'
        ]);
    }
}