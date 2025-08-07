<?php

namespace Controllers;

use Models\Printer;
use Models\OIDTemplate;

/**
 * Printer controller
 */
class PrinterController extends Controller
{
    /**
     * Handle printer request
     *
     * @return void
     */
    public function handle(): void
    {
        // Require authentication
        $this->requireAuthentication();
        
        // Get action
        $action = $this->get('action', 'list');
        
        // Handle action
        switch ($action) {
            case 'list':
                $this->listPrinters();
                break;
            case 'add':
                $this->addPrinter();
                break;
            case 'edit':
                $this->editPrinter();
                break;
            case 'delete':
                $this->deletePrinter();
                break;
            case 'import':
                $this->importPrinters();
                break;
            case 'detail':
                $this->printerDetail();
                break;
            default:
                $this->redirect('index.php?page=printers');
                break;
        }
    }
    
    /**
     * List printers
     *
     * @return void
     */
    private function listPrinters(): void
    {
        // Get all printers
        $printers = Printer::getAll();
        
        // Get OID templates for adding new printers
        $templates = OIDTemplate::getAll();
        
        // Render printers template
        $this->render('printers', [
            'pageTitle' => 'Printers',
            'printers' => $printers,
            'templates' => $templates
        ]);
    }
    
    /**
     * Add printer
     *
     * @return void
     */
    private function addPrinter(): void
    {
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $name = $this->post('name');
            $hostname = $this->post('hostname');
            $description = $this->post('description');
            $templateId = (int)$this->post('template_id');
            
            // Validate form data
            if (empty($name) || empty($hostname)) {
                $this->redirect('index.php?page=printers&error=Name and hostname are required');
                return;
            }
            
            // Create printer
            $printer = new Printer($name, $hostname, $description);
            if ($printer->save()) {
                // Assign template if selected
                if ($templateId > 0) {
                    $template = OIDTemplate::getById($templateId);
                    if ($template) {
                        $template->assignToPrinter($printer->getPrinterId());
                    }
                }
                
                $this->redirect('index.php?page=printers&success=Printer added successfully');
            } else {
                $this->redirect('index.php?page=printers&error=Failed to add printer');
            }
        } else {
            // Redirect to printer list
            $this->redirect('index.php?page=printers');
        }
    }
    
    /**
     * Edit printer
     *
     * @return void
     */
    private function editPrinter(): void
    {
        // Get printer ID
        $printerId = (int)$this->get('id');
        
        // Check if printer exists
        $printer = Printer::getById($printerId);
        if (!$printer) {
            $this->redirect('index.php?page=printers&error=Printer not found');
            return;
        }
        
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get form data
            $name = $this->post('name');
            $hostname = $this->post('hostname');
            $description = $this->post('description');
            $active = (bool)$this->post('active', true);
            $templateId = (int)$this->post('template_id');
            
            // Validate form data
            if (empty($name) || empty($hostname)) {
                $this->redirect("index.php?page=printers&action=edit&id={$printerId}&error=Name and hostname are required");
                return;
            }
            
            // Update printer
            $printer->setName($name)
                ->setHostname($hostname)
                ->setDescription($description)
                ->setActive($active);
            
            if ($printer->save()) {
                // Assign template if selected
                if ($templateId > 0) {
                    $template = OIDTemplate::getById($templateId);
                    if ($template) {
                        $template->assignToPrinter($printerId);
                    }
                }
                
                $this->redirect('index.php?page=printers&success=Printer updated successfully');
            } else {
                $this->redirect("index.php?page=printers&action=edit&id={$printerId}&error=Failed to update printer");
            }
        } else {
            // Get current template
            $template = OIDTemplate::getByPrinter($printerId);
            $templates = OIDTemplate::getAll();
            
            // Render edit printer template
            $this->render('printer_edit', [
                'pageTitle' => 'Edit Printer',
                'printer' => $printer,
                'template' => $template,
                'templates' => $templates
            ]);
        }
    }
    
    /**
     * Delete printer
     *
     * @return void
     */
    private function deletePrinter(): void
    {
        // Get printer ID
        $printerId = (int)$this->get('id');
        
        // Check if printer exists
        $printer = Printer::getById($printerId);
        if (!$printer) {
            $this->redirect('index.php?page=printers&error=Printer not found');
            return;
        }
        
        // Delete printer
        if ($printer->delete()) {
            $this->redirect('index.php?page=printers&success=Printer deleted successfully');
        } else {
            $this->redirect('index.php?page=printers&error=Failed to delete printer');
        }
    }
    
    /**
     * Import printers from CSV
     *
     * @return void
     */
    private function importPrinters(): void
    {
        // Check if form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get CSV data
            $csvData = $this->post('csv_data');
            $templateId = (int)$this->post('template_id');
            
            // Validate CSV data
            if (empty($csvData)) {
                $this->redirect('index.php?page=printers&error=CSV data is required');
                return;
            }
            
            // Import printers
            $result = Printer::importFromCsv($csvData);
            
            // Assign template if selected
            if ($templateId > 0 && $result['imported'] > 0) {
                $template = OIDTemplate::getById($templateId);
                if ($template) {
                    // Get newly imported printers
                    $printers = Printer::getAll();
                    foreach ($printers as $printer) {
                        $template->assignToPrinter($printer->getPrinterId());
                    }
                }
            }
            
            $this->redirect("index.php?page=printers&success=Imported {$result['imported']} printers, {$result['failed']} failed");
        } else {
            // Get OID templates
            $templates = OIDTemplate::getAll();
            
            // Render import printers template
            $this->render('printer_import', [
                'pageTitle' => 'Import Printers',
                'templates' => $templates
            ]);
        }
    }
    
    /**
     * Show printer detail
     *
     * @return void
     */
    private function printerDetail(): void
    {
        // Get printer ID
        $printerId = (int)$this->get('id');
        
        // Check if printer exists
        $printer = Printer::getById($printerId);
        if (!$printer) {
            $this->redirect('index.php?page=printers&error=Printer not found');
            return;
        }
        
        // Get current toner level
        $tonerLevel = 0;
        $tonerStats = Printer::getStatistics($printerId, 'toner_current', 1);
        if (!empty($tonerStats)) {
            $tonerLevel = $tonerStats[0]['calculatedValue'];
        }
        
        // Get daily page counts
        $dailyPages = Printer::getDailyPageCounts($printerId);
        
        // Get toner history
        $tonerHistory = Printer::getStatistics($printerId, 'toner_current');
        
        // Render printer detail template
        $this->render('printer_detail', [
            'pageTitle' => $printer->getName(),
            'printer' => $printer,
            'tonerLevel' => $tonerLevel,
            'dailyPages' => $dailyPages,
            'tonerHistory' => $tonerHistory
        ]);
    }
}