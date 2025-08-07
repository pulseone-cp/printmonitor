<?php
/**
 * OIDTemplate model
 * 
 * @author Junie
 * @version 1.0
 */

namespace Model;

class OIDTemplate extends Model
{
    /**
     * Constructor
     * 
     * @param \Database\Database|null $db The database connection
     */
    public function __construct(?\Database\Database $db = null)
    {
        parent::__construct($db);
        $this->table = 'oid_template';
        $this->primaryKey = 'oidTemplateId';
    }
    
    /**
     * Get all templates with their OIDs
     * 
     * @return array The templates with their OIDs
     */
    public function getTemplatesWithOIDs(): array
    {
        $templates = $this->findAll(null, [], 'name ASC');
        $result = [];
        
        foreach ($templates as $template) {
            $oidModel = new OID($this->db);
            $oids = $oidModel->findAll('oidTemplateId = ?', [$template['oidTemplateId']]);
            
            $template['oids'] = $oids;
            $result[] = $template;
        }
        
        return $result;
    }
    
    /**
     * Get a template with its OIDs
     * 
     * @param int $templateId The template ID
     * @return array|null The template with its OIDs or null if not found
     */
    public function getTemplateWithOIDs(int $templateId): ?array
    {
        $template = $this->find($templateId);
        
        if (!$template) {
            return null;
        }
        
        $oidModel = new OID($this->db);
        $oids = $oidModel->findAll('oidTemplateId = ?', [$templateId]);
        
        $data = $template->toArray();
        $data['oids'] = $oids;
        
        return $data;
    }
    
    /**
     * Get the default template
     * 
     * @return static|null The default template or null if not found
     */
    public function getDefaultTemplate(): ?static
    {
        $result = $this->db->fetchOnePDO("SELECT * FROM {$this->table} WHERE isDefault = ? LIMIT 1", [true]);
        
        if ($result) {
            return $this->fromArray($result);
        }
        
        return null;
    }
    
    /**
     * Set a template as the default
     * 
     * @return bool True if the template was set as default, false otherwise
     */
    public function setAsDefault(): bool
    {
        if (!isset($this->data[$this->primaryKey])) {
            return false;
        }
        
        try {
            // First, unset any existing default template
            $this->db->queryPDO("UPDATE {$this->table} SET isDefault = ? WHERE isDefault = ?", [false, true]);
            
            // Then, set this template as default
            $this->isDefault = true;
            return $this->save();
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error setting template as default: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get templates used by printers
     * 
     * @return array The templates used by printers
     */
    public function getTemplatesUsedByPrinters(): array
    {
        $query = "
            SELECT ot.*, COUNT(pot.printerId) as printerCount
            FROM oid_template ot
            LEFT JOIN printer_oid_template pot ON ot.oidTemplateId = pot.oidTemplateId
            GROUP BY ot.oidTemplateId
            ORDER BY ot.name ASC
        ";
        
        try {
            return $this->db->getPDO($query);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting templates used by printers: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete a template and its OIDs
     * 
     * @return bool True if the template was deleted, false otherwise
     */
    public function deleteWithOIDs(): bool
    {
        if (!isset($this->data[$this->primaryKey])) {
            return false;
        }
        
        try {
            // Start a transaction
            $this->db->queryPDO("START TRANSACTION");
            
            // Delete OIDs associated with this template
            $this->db->queryPDO("DELETE FROM oid WHERE oidTemplateId = ?", [$this->data[$this->primaryKey]]);
            
            // Delete template-printer associations
            $this->db->queryPDO("DELETE FROM printer_oid_template WHERE oidTemplateId = ?", [$this->data[$this->primaryKey]]);
            
            // Delete the template
            $result = $this->delete();
            
            // Commit the transaction
            $this->db->queryPDO("COMMIT");
            
            return $result;
        } catch (\Database\DatabaseQueryException $e) {
            // Rollback the transaction on error
            $this->db->queryPDO("ROLLBACK");
            error_log("Error deleting template with OIDs: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create a template with OIDs
     * 
     * @param string $name The template name
     * @param string $description The template description
     * @param array $oids The OIDs to add to the template
     * @return bool True if the template was created, false otherwise
     */
    public function createWithOIDs(string $name, string $description, array $oids): bool
    {
        try {
            // Start a transaction
            $this->db->queryPDO("START TRANSACTION");
            
            // Create the template
            $this->name = $name;
            $this->description = $description;
            $this->isDefault = false;
            
            if (!$this->save()) {
                throw new \Exception("Failed to save template");
            }
            
            // Add OIDs to the template
            $oidModel = new OID($this->db);
            
            foreach ($oids as $oidData) {
                $oidModel = new OID($this->db);
                $oidModel->oidTemplateId = $this->data[$this->primaryKey];
                $oidModel->name = $oidData['name'];
                $oidModel->oidString = $oidData['oidString'];
                $oidModel->type = $oidData['type'];
                
                if (!$oidModel->save()) {
                    throw new \Exception("Failed to save OID");
                }
            }
            
            // Commit the transaction
            $this->db->queryPDO("COMMIT");
            
            return true;
        } catch (\Exception $e) {
            // Rollback the transaction on error
            $this->db->queryPDO("ROLLBACK");
            error_log("Error creating template with OIDs: " . $e->getMessage());
            return false;
        }
    }
}