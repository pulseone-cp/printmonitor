<?php
/**
 * Base Model class for all models
 * 
 * @author Junie
 * @version 1.0
 */

namespace Model;

use Database\DatabaseQueryException;

abstract class Model
{
    /**
     * The database connection
     * 
     * @var \Database\Database
     */
    protected \Database\Database $db;
    
    /**
     * The table name
     * 
     * @var string
     */
    protected string $table;
    
    /**
     * The primary key column name
     * 
     * @var string
     */
    protected string $primaryKey;
    
    /**
     * The model data
     * 
     * @var array
     */
    protected array $data = [];
    
    /**
     * Constructor
     * 
     * @param \Database\Database|null $db The database connection
     */
    public function __construct(?\Database\Database $db = null)
    {
        global $d;
        $this->db = $db ?? $d;
        
        // Apply table prefix if set
        if (isset($this->table) && class_exists('\Config')) {
            $prefix = \Config::getTablePrefix();
            if (!empty($prefix)) {
                $this->table = $prefix . $this->table;
            }
        }
    }
    
    /**
     * Get a property value
     * 
     * @param string $name The property name
     * @return mixed The property value
     */
    public function __get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }
    
    /**
     * Set a property value
     * 
     * @param string $name The property name
     * @param mixed $value The property value
     */
    public function __set(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
    }
    
    /**
     * Check if a property exists
     * 
     * @param string $name The property name
     * @return bool True if the property exists, false otherwise
     */
    public function __isset(string $name): bool
    {
        return isset($this->data[$name]);
    }
    
    /**
     * Find a record by ID
     * 
     * @param int $id The record ID
     * @return static|null The model instance or null if not found
     */
    public function find(int $id): ?static
    {
        try {
            $result = $this->db->fetchOnePDO("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?", [$id]);
            
            if ($result) {
                $this->data = $result;
                return $this;
            }
            
            return null;
        } catch (DatabaseQueryException $e) {
            error_log("Error finding record: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Find all records
     * 
     * @param string|null $where The WHERE clause
     * @param array $params The query parameters
     * @param string|null $orderBy The ORDER BY clause
     * @param int|null $limit The LIMIT clause
     * @param int|null $offset The OFFSET clause
     * @return array The records
     */
    public function findAll(?string $where = null, array $params = [], ?string $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        $query = "SELECT * FROM {$this->table}";
        
        if ($where) {
            $query .= " WHERE $where";
        }
        
        if ($orderBy) {
            $query .= " ORDER BY $orderBy";
        }
        
        if ($limit) {
            $query .= " LIMIT $limit";
            
            if ($offset) {
                $query .= " OFFSET $offset";
            }
        }
        
        try {
            return $this->db->getPDO($query, $params);
        } catch (DatabaseQueryException $e) {
            error_log("Error finding records: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Save the record
     * 
     * @return bool True if the record was saved, false otherwise
     */
    public function save(): bool
    {
        if (isset($this->data[$this->primaryKey]) && $this->data[$this->primaryKey] > 0) {
            return $this->update();
        }
        
        return $this->insert();
    }
    
    /**
     * Insert a new record
     * 
     * @return bool True if the record was inserted, false otherwise
     */
    protected function insert(): bool
    {
        $fields = [];
        $placeholders = [];
        $values = [];
        
        foreach ($this->data as $field => $value) {
            if ($field === $this->primaryKey && empty($value)) {
                continue;
            }
            
            $fields[] = $field;
            $placeholders[] = '?';
            $values[] = $value;
        }
        
        $query = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        try {
            $this->db->queryPDO($query, $values);
            $this->data[$this->primaryKey] = $this->db->lastInsertIdFromPdo();
            return true;
        } catch (DatabaseQueryException $e) {
            error_log("Error inserting record: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update an existing record
     * 
     * @return bool True if the record was updated, false otherwise
     */
    protected function update(): bool
    {
        $fields = [];
        $values = [];
        
        foreach ($this->data as $field => $value) {
            if ($field === $this->primaryKey) {
                continue;
            }
            
            $fields[] = "$field = ?";
            $values[] = $value;
        }
        
        $values[] = $this->data[$this->primaryKey];
        
        $query = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE {$this->primaryKey} = ?";
        
        try {
            $this->db->queryPDO($query, $values);
            return true;
        } catch (DatabaseQueryException $e) {
            error_log("Error updating record: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete the record
     * 
     * @return bool True if the record was deleted, false otherwise
     */
    public function delete(): bool
    {
        if (!isset($this->data[$this->primaryKey])) {
            return false;
        }
        
        $query = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        
        try {
            $this->db->queryPDO($query, [$this->data[$this->primaryKey]]);
            $this->data = [];
            return true;
        } catch (DatabaseQueryException $e) {
            error_log("Error deleting record: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get the data as an array
     * 
     * @return array The data
     */
    public function toArray(): array
    {
        return $this->data;
    }
    
    /**
     * Set the data from an array
     * 
     * @param array $data The data
     * @return static The model instance
     */
    public function fromArray(array $data): static
    {
        $this->data = $data;
        return $this;
    }
    
    /**
     * Count records
     * 
     * @param string|null $where The WHERE clause
     * @param array $params The query parameters
     * @return int The number of records
     */
    public function count(?string $where = null, array $params = []): int
    {
        $query = "SELECT COUNT(*) as count FROM {$this->table}";
        
        if ($where) {
            $query .= " WHERE $where";
        }
        
        try {
            $result = $this->db->fetchOnePDO($query, $params);
            return (int)($result['count'] ?? 0);
        } catch (DatabaseQueryException $e) {
            error_log("Error counting records: " . $e->getMessage());
            return 0;
        }
    }
}