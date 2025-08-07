<?php
/**
 * OID model
 * 
 * @author Junie
 * @version 1.0
 */

namespace Model;

class OID extends Model
{
    /**
     * OID type for page count
     */
    public const TYPE_PAGE_COUNT = 'page_count';
    
    /**
     * OID type for maximum toner level
     */
    public const TYPE_TONER_MAX = 'toner_max';
    
    /**
     * OID type for current toner level
     */
    public const TYPE_TONER_CURRENT = 'toner_current';
    
    /**
     * Constructor
     * 
     * @param \Database\Database|null $db The database connection
     */
    public function __construct(?\Database\Database $db = null)
    {
        parent::__construct($db);
        $this->table = 'oid';
        $this->primaryKey = 'oidId';
    }
    
    /**
     * Get OIDs by template ID
     * 
     * @param int $templateId The template ID
     * @return array The OIDs
     */
    public function getByTemplateId(int $templateId): array
    {
        return $this->findAll('oidTemplateId = ?', [$templateId], 'type ASC');
    }
    
    /**
     * Get OIDs by type
     * 
     * @param string $type The OID type
     * @return array The OIDs
     */
    public function getByType(string $type): array
    {
        return $this->findAll('type = ?', [$type]);
    }
    
    /**
     * Get OIDs by template ID and type
     * 
     * @param int $templateId The template ID
     * @param string $type The OID type
     * @return array The OIDs
     */
    public function getByTemplateIdAndType(int $templateId, string $type): array
    {
        return $this->findAll('oidTemplateId = ? AND type = ?', [$templateId, $type]);
    }
    
    /**
     * Get OIDs for a printer
     * 
     * @param int $printerId The printer ID
     * @return array The OIDs
     */
    public function getForPrinter(int $printerId): array
    {
        $query = "
            SELECT o.*
            FROM oid o
            JOIN printer_oid_template pot ON o.oidTemplateId = pot.oidTemplateId
            WHERE pot.printerId = ?
            ORDER BY o.type ASC
        ";
        
        try {
            return $this->db->getPDO($query, [$printerId]);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting OIDs for printer: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get OIDs for a printer by type
     * 
     * @param int $printerId The printer ID
     * @param string $type The OID type
     * @return array The OIDs
     */
    public function getForPrinterByType(int $printerId, string $type): array
    {
        $query = "
            SELECT o.*
            FROM oid o
            JOIN printer_oid_template pot ON o.oidTemplateId = pot.oidTemplateId
            WHERE pot.printerId = ? AND o.type = ?
        ";
        
        try {
            return $this->db->getPDO($query, [$printerId, $type]);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting OIDs for printer by type: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all OIDs grouped by template
     * 
     * @return array The OIDs grouped by template
     */
    public function getAllGroupedByTemplate(): array
    {
        $query = "
            SELECT o.*, ot.name as templateName
            FROM oid o
            JOIN oid_template ot ON o.oidTemplateId = ot.oidTemplateId
            ORDER BY ot.name ASC, o.type ASC
        ";
        
        try {
            $results = $this->db->getPDO($query);
            $grouped = [];
            
            foreach ($results as $result) {
                $templateId = $result['oidTemplateId'];
                
                if (!isset($grouped[$templateId])) {
                    $grouped[$templateId] = [
                        'templateId' => $templateId,
                        'templateName' => $result['templateName'],
                        'oids' => []
                    ];
                }
                
                $grouped[$templateId]['oids'][] = $result;
            }
            
            return array_values($grouped);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting all OIDs grouped by template: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Validate OID string
     * 
     * @param string $oidString The OID string
     * @return bool True if the OID string is valid, false otherwise
     */
    public static function validateOIDString(string $oidString): bool
    {
        // OID strings should start with a dot and contain only dots and numbers
        return (bool)preg_match('/^(\.\d+)+$/', $oidString);
    }
    
    /**
     * Get all OID types
     * 
     * @return array The OID types
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_PAGE_COUNT => 'Page Count',
            self::TYPE_TONER_MAX => 'Maximum Toner Level',
            self::TYPE_TONER_CURRENT => 'Current Toner Level'
        ];
    }
}