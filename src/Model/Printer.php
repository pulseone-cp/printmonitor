<?php
/**
 * Printer model
 * 
 * @author Junie
 * @version 1.0
 */

namespace Model;

use DateTime;

class Printer extends Model
{
    /**
     * Constructor
     * 
     * @param \Database\Database|null $db The database connection
     */
    public function __construct(?\Database\Database $db = null)
    {
        parent::__construct($db);
        $this->table = 'printer';
        $this->primaryKey = 'printerId';
    }
    
    /**
     * Get active printers
     * 
     * @return array The active printers
     */
    public function getActive(): array
    {
        return $this->findAll('isActive = ?', [true], 'name ASC');
    }
    
    /**
     * Get inactive printers
     * 
     * @return array The inactive printers
     */
    public function getInactive(): array
    {
        return $this->findAll('isActive = ?', [false], 'name ASC');
    }
    
    /**
     * Set printer active status
     * 
     * @param bool $active The active status
     * @return bool True if the status was updated, false otherwise
     */
    public function setActive(bool $active): bool
    {
        $this->isActive = $active;
        return $this->save();
    }
    
    /**
     * Update the last updated timestamp
     * 
     * @return bool True if the timestamp was updated, false otherwise
     */
    public function updateLastUpdated(): bool
    {
        $this->lastUpdated = (new DateTime())->format('Y-m-d H:i:s');
        return $this->save();
    }
    
    /**
     * Get printers with their OID templates
     * 
     * @return array The printers with their OID templates
     */
    public function getPrintersWithTemplates(): array
    {
        $query = "
            SELECT p.*, ot.name as templateName, ot.oidTemplateId
            FROM printer p
            LEFT JOIN printer_oid_template pot ON p.printerId = pot.printerId
            LEFT JOIN oid_template ot ON pot.oidTemplateId = ot.oidTemplateId
            ORDER BY p.name ASC
        ";
        
        try {
            return $this->db->getPDO($query);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting printers with templates: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get printer with its OID template
     * 
     * @param int $printerId The printer ID
     * @return array|null The printer with its OID template or null if not found
     */
    public function getPrinterWithTemplate(int $printerId): ?array
    {
        $query = "
            SELECT p.*, ot.name as templateName, ot.oidTemplateId
            FROM printer p
            LEFT JOIN printer_oid_template pot ON p.printerId = pot.printerId
            LEFT JOIN oid_template ot ON pot.oidTemplateId = ot.oidTemplateId
            WHERE p.printerId = ?
        ";
        
        try {
            return $this->db->fetchOnePDO($query, [$printerId]);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting printer with template: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Assign OID template to printer
     * 
     * @param int $oidTemplateId The OID template ID
     * @return bool True if the template was assigned, false otherwise
     */
    public function assignTemplate(int $oidTemplateId): bool
    {
        if (!isset($this->data[$this->primaryKey])) {
            return false;
        }
        
        // First, remove any existing template assignments
        $query = "DELETE FROM printer_oid_template WHERE printerId = ?";
        
        try {
            $this->db->queryPDO($query, [$this->data[$this->primaryKey]]);
            
            // Then, insert the new template assignment
            $query = "INSERT INTO printer_oid_template (printerId, oidTemplateId) VALUES (?, ?)";
            $this->db->queryPDO($query, [$this->data[$this->primaryKey], $oidTemplateId]);
            
            return true;
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error assigning template: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Import printers from CSV
     * 
     * @param string $csv The CSV data (format: name,hostname)
     * @return array Array with counts of imported and failed printers
     */
    public function importFromCSV(string $csv): array
    {
        $lines = explode("\n", trim($csv));
        $imported = 0;
        $failed = 0;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }
            
            $parts = explode(',', $line);
            if (count($parts) < 2) {
                $failed++;
                continue;
            }
            
            $name = trim($parts[0]);
            $hostname = trim($parts[1]);
            
            if (empty($name) || empty($hostname)) {
                $failed++;
                continue;
            }
            
            $printer = new self($this->db);
            $printer->name = $name;
            $printer->hostname = $hostname;
            $printer->isActive = true;
            
            if ($printer->save()) {
                $imported++;
            } else {
                $failed++;
            }
        }
        
        return [
            'imported' => $imported,
            'failed' => $failed
        ];
    }
    
    /**
     * Get today's printed pages for a printer
     * 
     * @return int The number of pages printed today
     */
    public function getTodaysPrintedPages(): int
    {
        if (!isset($this->data[$this->primaryKey])) {
            return 0;
        }
        
        $today = (new DateTime())->format('Y-m-d');
        
        $query = "
            SELECT 
                MAX(s1.pageCount) - MIN(s2.pageCount) as pagesPrinted
            FROM 
                statistic s1
            JOIN 
                statistic s2 ON s1.printerId = s2.printerId
            WHERE 
                s1.printerId = ? 
                AND DATE(s1.timestamp) = ?
                AND DATE(s2.timestamp) = ?
                AND s1.timestamp > s2.timestamp
        ";
        
        try {
            $result = $this->db->fetchOnePDO($query, [$this->data[$this->primaryKey], $today, $today]);
            return (int)($result['pagesPrinted'] ?? 0);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting today's printed pages: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get the latest toner percentage for a printer
     * 
     * @return float|null The latest toner percentage or null if not available
     */
    public function getLatestTonerPercentage(): ?float
    {
        if (!isset($this->data[$this->primaryKey])) {
            return null;
        }
        
        $query = "
            SELECT tonerPercentage
            FROM statistic
            WHERE printerId = ?
            ORDER BY timestamp DESC
            LIMIT 1
        ";
        
        try {
            $result = $this->db->fetchOnePDO($query, [$this->data[$this->primaryKey]]);
            return $result ? (float)$result['tonerPercentage'] : null;
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting latest toner percentage: " . $e->getMessage());
            return null;
        }
    }
}