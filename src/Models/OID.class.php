<?php

namespace Models;

/**
 * OID model class for managing OID data
 */
class OID
{
    private ?int $oidId = null;
    private string $name;
    private string $oidString;
    private ?string $description = null;
    private string $type;
    private ?string $created = null;
    private bool $active = true;
    
    // Valid OID types
    public const TYPE_PAGE_COUNT = 'page_count';
    public const TYPE_TONER_MAX = 'toner_max';
    public const TYPE_TONER_CURRENT = 'toner_current';
    
    /**
     * Constructor
     *
     * @param string $name OID name
     * @param string $oidString OID string (e.g., .1.3.6.1.2.1.43.11.1.1.9.1.1)
     * @param string $type OID type (one of the TYPE_* constants)
     * @param string|null $description Optional description
     */
    public function __construct(string $name = '', string $oidString = '', string $type = self::TYPE_PAGE_COUNT, ?string $description = null)
    {
        $this->name = $name;
        $this->oidString = $oidString;
        $this->type = $type;
        $this->description = $description;
    }
    
    /**
     * Get OID ID
     *
     * @return int|null OID ID or null if not saved
     */
    public function getOidId(): ?int
    {
        return $this->oidId;
    }
    
    /**
     * Get OID name
     *
     * @return string OID name
     */
    public function getName(): string
    {
        return $this->name;
    }
    
    /**
     * Set OID name
     *
     * @param string $name New OID name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }
    
    /**
     * Get OID string
     *
     * @return string OID string
     */
    public function getOidString(): string
    {
        return $this->oidString;
    }
    
    /**
     * Set OID string
     *
     * @param string $oidString New OID string
     * @return self
     */
    public function setOidString(string $oidString): self
    {
        $this->oidString = $oidString;
        return $this;
    }
    
    /**
     * Get OID description
     *
     * @return string|null OID description or null if not set
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }
    
    /**
     * Set OID description
     *
     * @param string|null $description New OID description
     * @return self
     */
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }
    
    /**
     * Get OID type
     *
     * @return string OID type
     */
    public function getType(): string
    {
        return $this->type;
    }
    
    /**
     * Set OID type
     *
     * @param string $type New OID type (one of the TYPE_* constants)
     * @return self
     * @throws \InvalidArgumentException If type is invalid
     */
    public function setType(string $type): self
    {
        $validTypes = [self::TYPE_PAGE_COUNT, self::TYPE_TONER_MAX, self::TYPE_TONER_CURRENT];
        if (!in_array($type, $validTypes)) {
            throw new \InvalidArgumentException("Invalid OID type: {$type}");
        }
        
        $this->type = $type;
        return $this;
    }
    
    /**
     * Get created timestamp
     *
     * @return string|null Created timestamp or null if not set
     */
    public function getCreated(): ?string
    {
        return $this->created;
    }
    
    /**
     * Check if OID is active
     *
     * @return bool True if OID is active, false otherwise
     */
    public function isActive(): bool
    {
        return $this->active;
    }
    
    /**
     * Set OID active status
     *
     * @param bool $active New active status
     * @return self
     */
    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }
    
    /**
     * Save OID to database
     *
     * @return bool True if save was successful, false otherwise
     */
    public function save(): bool
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        
        if ($this->oidId === null) {
            // Insert new OID
            $d->queryPDO(
                "INSERT INTO {$prefix}oid (name, oidString, description, type, created, active) 
                 VALUES (?, ?, ?, ?, NOW(), ?)",
                [$this->name, $this->oidString, $this->description, $this->type, $this->active ? 1 : 0]
            );
            
            $this->oidId = $d->lastInsertIdFromPdo();
            return $this->oidId !== null;
        } else {
            // Update existing OID
            try {
                $d->queryPDO(
                    "UPDATE {$prefix}oid 
                     SET name = ?, oidString = ?, description = ?, type = ?, active = ? 
                     WHERE oidId = ?",
                    [$this->name, $this->oidString, $this->description, $this->type, $this->active ? 1 : 0, $this->oidId]
                );
                
                // If we got here, the query was successful, even if no rows were affected
                // (which would happen if no values were changed)
                return true;
            } catch (\Exception $e) {
                // Only return false if there was an actual error
                return false;
            }
        }
    }
    
    /**
     * Delete OID from database
     *
     * @return bool True if delete was successful, false otherwise
     */
    public function delete(): bool
    {
        if ($this->oidId === null) {
            return false;
        }
        
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        
        try {
            $d->queryPDO(
                "DELETE FROM {$prefix}oid WHERE oidId = ?",
                [$this->oidId]
            );
            
            // If we got here, the query was successful, even if no rows were affected
            return true;
        } catch (\Exception $e) {
            // Only return false if there was an actual error
            return false;
        }
    }
    
    /**
     * Load OID from database by ID
     *
     * @param int $oidId OID ID
     * @return OID|null OID object or null if not found
     */
    public static function getById(int $oidId): ?OID
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $oidData = $d->fetchOnePDO(
            "SELECT * FROM {$prefix}oid WHERE oidId = ?",
            [$oidId]
        );
        
        if (!$oidData) {
            return null;
        }
        
        return self::fromArray($oidData);
    }
    
    /**
     * Get all OIDs
     *
     * @param bool $activeOnly Whether to return only active OIDs (default: true)
     * @return array Array of OID objects
     */
    public static function getAll(bool $activeOnly = true): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $query = "SELECT * FROM {$prefix}oid";
        
        if ($activeOnly) {
            $query .= " WHERE active = 1";
        }
        
        $query .= " ORDER BY name";
        
        $oidsData = $d->getPDO($query);
        $oids = [];
        
        foreach ($oidsData as $oidData) {
            $oids[] = self::fromArray($oidData);
        }
        
        return $oids;
    }
    
    /**
     * Get OIDs by type
     *
     * @param string $type OID type (one of the TYPE_* constants)
     * @param bool $activeOnly Whether to return only active OIDs (default: true)
     * @return array Array of OID objects
     */
    public static function getByType(string $type, bool $activeOnly = true): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $query = "SELECT * FROM {$prefix}oid WHERE type = ?";
        
        if ($activeOnly) {
            $query .= " AND active = 1";
        }
        
        $query .= " ORDER BY name";
        
        $oidsData = $d->getPDO($query, [$type]);
        $oids = [];
        
        foreach ($oidsData as $oidData) {
            $oids[] = self::fromArray($oidData);
        }
        
        return $oids;
    }
    
    /**
     * Create an OID object from an array of data
     *
     * @param array $data OID data
     * @return OID OID object
     */
    public static function fromArray(array $data): OID
    {
        $oid = new self();
        $oid->oidId = (int)$data['oidId'];
        $oid->name = $data['name'];
        $oid->oidString = $data['oidString'];
        $oid->description = $data['description'];
        $oid->type = $data['type'];
        $oid->created = $data['created'];
        $oid->active = (bool)$data['active'];
        
        return $oid;
    }
}

/**
 * OIDTemplate model class for managing OID templates
 */
class OIDTemplate
{
    private ?int $templateId = null;
    private string $name;
    private ?string $description = null;
    private ?string $created = null;
    private bool $active = true;
    private array $oids = [];
    
    /**
     * Constructor
     *
     * @param string $name Template name
     * @param string|null $description Optional description
     */
    public function __construct(string $name = '', ?string $description = null)
    {
        $this->name = $name;
        $this->description = $description;
    }
    
    /**
     * Get template ID
     *
     * @return int|null Template ID or null if not saved
     */
    public function getTemplateId(): ?int
    {
        return $this->templateId;
    }
    
    /**
     * Get template name
     *
     * @return string Template name
     */
    public function getName(): string
    {
        return $this->name;
    }
    
    /**
     * Set template name
     *
     * @param string $name New template name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }
    
    /**
     * Get template description
     *
     * @return string|null Template description or null if not set
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }
    
    /**
     * Set template description
     *
     * @param string|null $description New template description
     * @return self
     */
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }
    
    /**
     * Get created timestamp
     *
     * @return string|null Created timestamp or null if not set
     */
    public function getCreated(): ?string
    {
        return $this->created;
    }
    
    /**
     * Check if template is active
     *
     * @return bool True if template is active, false otherwise
     */
    public function isActive(): bool
    {
        return $this->active;
    }
    
    /**
     * Set template active status
     *
     * @param bool $active New active status
     * @return self
     */
    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }
    
    /**
     * Get OIDs in this template
     *
     * @return array Array of OID objects
     */
    public function getOIDs(): array
    {
        if (empty($this->oids) && $this->templateId !== null) {
            $this->loadOIDs();
        }
        
        return $this->oids;
    }
    
    /**
     * Add an OID to this template
     *
     * @param OID $oid OID to add
     * @return self
     */
    public function addOID(OID $oid): self
    {
        $this->oids[] = $oid;
        return $this;
    }
    
    /**
     * Remove an OID from this template
     *
     * @param int $oidId ID of OID to remove
     * @return self
     */
    public function removeOID(int $oidId): self
    {
        foreach ($this->oids as $key => $oid) {
            if ($oid->getOidId() === $oidId) {
                unset($this->oids[$key]);
                break;
            }
        }
        
        return $this;
    }
    
    /**
     * Load OIDs for this template from database
     *
     * @return self
     */
    private function loadOIDs(): self
    {
        if ($this->templateId === null) {
            return $this;
        }
        
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $oidsData = $d->getPDO(
            "SELECT o.* FROM {$prefix}oid o
             JOIN {$prefix}oid_template_item ti ON o.oidId = ti.oidId
             WHERE ti.templateId = ?
             ORDER BY o.name",
            [$this->templateId]
        );
        
        $this->oids = [];
        foreach ($oidsData as $oidData) {
            $this->oids[] = OID::fromArray($oidData);
        }
        
        return $this;
    }
    
    /**
     * Save template to database
     *
     * @return bool True if save was successful, false otherwise
     */
    public function save(): bool
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        
        try {
            // Start transaction
            $d->getPDOConnection()->beginTransaction();
            
            if ($this->templateId === null) {
                // Insert new template
                $d->queryPDO(
                    "INSERT INTO {$prefix}oid_template (name, description, created, active) 
                     VALUES (?, ?, NOW(), ?)",
                    [$this->name, $this->description, $this->active ? 1 : 0]
                );
                
                $this->templateId = $d->lastInsertIdFromPdo();
                
                // Insert OIDs
                foreach ($this->oids as $oid) {
                    $d->queryPDO(
                        "INSERT INTO {$prefix}oid_template_item (templateId, oidId) 
                         VALUES (?, ?)",
                        [$this->templateId, $oid->getOidId()]
                    );
                }
            } else {
                // Update existing template
                $d->queryPDO(
                    "UPDATE {$prefix}oid_template 
                     SET name = ?, description = ?, active = ? 
                     WHERE templateId = ?",
                    [$this->name, $this->description, $this->active ? 1 : 0, $this->templateId]
                );
                
                // Delete existing OID associations
                $d->queryPDO(
                    "DELETE FROM {$prefix}oid_template_item WHERE templateId = ?",
                    [$this->templateId]
                );
                
                // Insert new OID associations
                foreach ($this->oids as $oid) {
                    $d->queryPDO(
                        "INSERT INTO {$prefix}oid_template_item (templateId, oidId) 
                         VALUES (?, ?)",
                        [$this->templateId, $oid->getOidId()]
                    );
                }
            }
            
            // Commit transaction
            $d->getPDOConnection()->commit();
            
            return true;
        } catch (\Exception $e) {
            // Rollback transaction on error
            $d->getPDOConnection()->rollBack();
            return false;
        }
    }
    
    /**
     * Delete template from database
     *
     * @return bool True if delete was successful, false otherwise
     */
    public function delete(): bool
    {
        if ($this->templateId === null) {
            return false;
        }
        
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        
        try {
            // Start transaction
            $d->getPDOConnection()->beginTransaction();
            
            // Delete OID associations
            $d->queryPDO(
                "DELETE FROM {$prefix}oid_template_item WHERE templateId = ?",
                [$this->templateId]
            );
            
            // Delete template
            $d->queryPDO(
                "DELETE FROM {$prefix}oid_template WHERE templateId = ?",
                [$this->templateId]
            );
            
            // Commit transaction
            $d->getPDOConnection()->commit();
            
            return true;
        } catch (\Exception $e) {
            // Rollback transaction on error
            $d->getPDOConnection()->rollBack();
            return false;
        }
    }
    
    /**
     * Load template from database by ID
     *
     * @param int $templateId Template ID
     * @return OIDTemplate|null Template object or null if not found
     */
    public static function getById(int $templateId): ?OIDTemplate
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $templateData = $d->fetchOnePDO(
            "SELECT * FROM {$prefix}oid_template WHERE templateId = ?",
            [$templateId]
        );
        
        if (!$templateData) {
            return null;
        }
        
        $template = self::fromArray($templateData);
        $template->loadOIDs();
        
        return $template;
    }
    
    /**
     * Get all templates
     *
     * @param bool $activeOnly Whether to return only active templates (default: true)
     * @return array Array of OIDTemplate objects
     */
    public static function getAll(bool $activeOnly = true): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $query = "SELECT * FROM {$prefix}oid_template";
        
        if ($activeOnly) {
            $query .= " WHERE active = 1";
        }
        
        $query .= " ORDER BY name";
        
        $templatesData = $d->getPDO($query);
        $templates = [];
        
        foreach ($templatesData as $templateData) {
            $template = self::fromArray($templateData);
            $template->loadOIDs();
            $templates[] = $template;
        }
        
        return $templates;
    }
    
    /**
     * Create an OIDTemplate object from an array of data
     *
     * @param array $data Template data
     * @return OIDTemplate Template object
     */
    private static function fromArray(array $data): OIDTemplate
    {
        $template = new self();
        $template->templateId = (int)$data['templateId'];
        $template->name = $data['name'];
        $template->description = $data['description'];
        $template->created = $data['created'];
        $template->active = (bool)$data['active'];
        
        return $template;
    }
    
    /**
     * Assign a template to a printer
     *
     * @param int $printerId Printer ID
     * @return bool True if assignment was successful, false otherwise
     */
    public function assignToPrinter(int $printerId): bool
    {
        if ($this->templateId === null) {
            return false;
        }
        
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        
        // Check if printer exists
        $printer = $d->fetchOnePDO(
            "SELECT printerId FROM {$prefix}printer WHERE printerId = ?",
            [$printerId]
        );
        
        if (!$printer) {
            return false;
        }
        
        // Delete existing assignments
        $d->queryPDO(
            "DELETE FROM {$prefix}printer_template WHERE printerId = ?",
            [$printerId]
        );
        
        // Create new assignment
        try {
            $d->queryPDO(
                "INSERT INTO {$prefix}printer_template (printerId, templateId, created) 
                 VALUES (?, ?, NOW())",
                [$printerId, $this->templateId]
            );
            
            // If we got here, the query was successful, even if no rows were affected
            return true;
        } catch (\Exception $e) {
            // Only return false if there was an actual error
            return false;
        }
    }
    
    /**
     * Get template assigned to a printer
     *
     * @param int $printerId Printer ID
     * @return OIDTemplate|null Template object or null if not found
     */
    public static function getByPrinter(int $printerId): ?OIDTemplate
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $templateData = $d->fetchOnePDO(
            "SELECT t.* FROM {$prefix}oid_template t
             JOIN {$prefix}printer_template pt ON t.templateId = pt.templateId
             WHERE pt.printerId = ?",
            [$printerId]
        );
        
        if (!$templateData) {
            return null;
        }
        
        $template = self::fromArray($templateData);
        $template->loadOIDs();
        
        return $template;
    }
}