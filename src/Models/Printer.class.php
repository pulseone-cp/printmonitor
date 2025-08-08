<?php

namespace Models;

/**
 * Printer model class for managing printer data
 */
class Printer
{
    private ?int $printerId = null;
    private string $name;
    private string $hostname;
    private ?string $description = null;
    private ?string $lastUpdated = null;
    private ?string $created = null;
    private bool $active = true;
    
    /**
     * Constructor
     *
     * @param string $name Printer name
     * @param string $hostname Printer hostname or IP address
     * @param string|null $description Optional description
     */
    public function __construct(string $name = '', string $hostname = '', ?string $description = null)
    {
        $this->name = $name;
        $this->hostname = $hostname;
        $this->description = $description;
    }
    
    /**
     * Get printer ID
     *
     * @return int|null Printer ID or null if not saved
     */
    public function getPrinterId(): ?int
    {
        return $this->printerId;
    }
    
    /**
     * Get printer name
     *
     * @return string Printer name
     */
    public function getName(): string
    {
        return $this->name;
    }
    
    /**
     * Set printer name
     *
     * @param string $name New printer name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }
    
    /**
     * Get printer hostname
     *
     * @return string Printer hostname or IP address
     */
    public function getHostname(): string
    {
        return $this->hostname;
    }
    
    /**
     * Set printer hostname
     *
     * @param string $hostname New printer hostname or IP address
     * @return self
     */
    public function setHostname(string $hostname): self
    {
        $this->hostname = $hostname;
        return $this;
    }
    
    /**
     * Get printer description
     *
     * @return string|null Printer description or null if not set
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }
    
    /**
     * Set printer description
     *
     * @param string|null $description New printer description
     * @return self
     */
    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }
    
    /**
     * Get last updated timestamp
     *
     * @return string|null Last updated timestamp or null if not set
     */
    public function getLastUpdated(): ?string
    {
        return $this->lastUpdated;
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
     * Check if printer is active
     *
     * @return bool True if printer is active, false otherwise
     */
    public function isActive(): bool
    {
        return $this->active;
    }
    
    /**
     * Set printer active status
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
     * Save printer to database
     *
     * @return bool True if save was successful, false otherwise
     */
    public function save(): bool
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        
        if ($this->printerId === null) {
            // Insert new printer
            $d->queryPDO(
                "INSERT INTO {$prefix}printer (name, hostname, description, created, active) 
                 VALUES (?, ?, ?, NOW(), ?)",
                [$this->name, $this->hostname, $this->description, $this->active ? 1 : 0]
            );
            
            $this->printerId = $d->lastInsertIdFromPdo();
            return $this->printerId !== null;
        } else {
            // Update existing printer
            $d->queryPDO(
                "UPDATE {$prefix}printer 
                 SET name = ?, hostname = ?, description = ?, active = ? 
                 WHERE printerId = ?",
                [$this->name, $this->hostname, $this->description, $this->active ? 1 : 0, $this->printerId]
            );
            
            return $d->getLink()->affected_rows > 0;
        }
    }
    
    /**
     * Delete printer from database
     *
     * @return bool True if delete was successful, false otherwise
     */
    public function delete(): bool
    {
        if ($this->printerId === null) {
            return false;
        }
        
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $d->queryPDO(
            "DELETE FROM {$prefix}printer WHERE printerId = ?",
            [$this->printerId]
        );
        
        return $d->getLink()->affected_rows > 0;
    }
    
    /**
     * Update last updated timestamp
     *
     * @return bool True if update was successful, false otherwise
     */
    public function updateLastUpdated(): bool
    {
        if ($this->printerId === null) {
            return false;
        }
        
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $d->queryPDO(
            "UPDATE {$prefix}printer SET lastUpdated = NOW() WHERE printerId = ?",
            [$this->printerId]
        );
        
        return $d->getLink()->affected_rows > 0;
    }
    
    /**
     * Load printer from database by ID
     *
     * @param int $printerId Printer ID
     * @return Printer|null Printer object or null if not found
     */
    public static function getById(int $printerId): ?Printer
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $printerData = $d->fetchOnePDO(
            "SELECT * FROM {$prefix}printer WHERE printerId = ?",
            [$printerId]
        );
        
        if (!$printerData) {
            return null;
        }
        
        return self::fromArray($printerData);
    }
    
    /**
     * Get all printers
     *
     * @param bool $activeOnly Whether to return only active printers (default: true)
     * @return array Array of Printer objects
     */
    public static function getAll(bool $activeOnly = true): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $query = "SELECT * FROM {$prefix}printer";
        
        if ($activeOnly) {
            $query .= " WHERE active = 1";
        }
        
        $query .= " ORDER BY name";
        
        $printersData = $d->getPDO($query);
        $printers = [];
        
        foreach ($printersData as $printerData) {
            $printers[] = self::fromArray($printerData);
        }
        
        return $printers;
    }
    
    /**
     * Get printers with low toner
     *
     * @param float $threshold Toner level threshold (default: 20.0)
     * @return array Array of printer data with toner levels
     */
    public static function getLowToner(float $threshold = 20.0): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        return $d->getPDO(
            "SELECT p.printerId, p.name, p.hostname, ps.calculatedValue as tonerLevel
             FROM {$prefix}printer p
             JOIN {$prefix}printer_stat ps ON p.printerId = ps.printerId
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE o.type = 'toner_current' AND ps.calculatedValue < ?
             AND p.active = 1
             AND ps.timestamp = (
                 SELECT MAX(timestamp) FROM {$prefix}printer_stat
                 WHERE printerId = p.printerId AND oidId = o.oidId
             )",
            [$threshold]
        );
    }
    
    /**
     * Get current toner levels for active printers (latest 'toner_current' value)
     *
     * @return array Associative array [printerId => tonerLevel]
     */
    public static function getCurrentTonerLevels(): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $rows = $d->getPDO(
            "SELECT p.printerId, ps.calculatedValue as tonerLevel
             FROM {$prefix}printer p
             JOIN {$prefix}printer_stat ps ON p.printerId = ps.printerId
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE o.type = 'toner_current'
             AND p.active = 1
             AND ps.timestamp = (
                 SELECT MAX(timestamp) FROM {$prefix}printer_stat
                 WHERE printerId = p.printerId AND oidId = o.oidId
             )"
        );
        
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['printerId']] = (float)$row['tonerLevel'];
        }
        
        return $map;
    }
    
    /**
     * Get today's total pages printed
     *
     * @return int Total pages printed today
     */
    public static function getTodayPages(): int
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $today = date('Y-m-d');
        
        $result = $d->fetchOnePDO(
            "SELECT SUM(calculatedValue) as total FROM {$prefix}printer_stat ps
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE DATE(ps.timestamp) = ? AND o.type = 'page_count'",
            [$today]
        );

		// $result = $d->fetchOnePDO(
        //     "SELECT p.printerId, p.name, MAX(ps.calculatedValue) as PagesToday
		// 		FROM pm1_printer as p
		// 		LEFT JOIN pm1_printer_stat as ps ON p.printerId = ps.printerId
		// 		LEFT JOIN pm1_oid as o ON ps.oidId = o.oidId
		// 		WHERE o.type = 'page_count'
		// 		AND DATE(ps.timestamp) = ?
		// 		GROUP BY p.printerId;",
        //     [$today]
        // );
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Get printer statistics
     *
     * @param int $printerId Printer ID
     * @param string $type Statistic type ('page_count', 'toner_max', 'toner_current')
     * @param int $days Number of days to retrieve (default: 30)
     * @return array Array of statistics data
     */
    public static function getStatistics(int $printerId, string $type, int $days = 30): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        return $d->getPDO(
            "SELECT ps.statId, ps.rawValue, ps.calculatedValue, ps.timestamp
             FROM {$prefix}printer_stat ps
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE ps.printerId = ? AND o.type = ?
             AND ps.timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)
             ORDER BY ps.timestamp",
            [$printerId, $type, $days]
        );
    }
    
    /**
     * Get daily page counts for a printer
     *
     * @param int $printerId Printer ID
     * @param int $days Number of days to retrieve (default: 30)
     * @return array Array of daily page counts
     */
    public static function getDailyPageCounts(int $printerId, int $days = 30): array
    {
        global $d;
        
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $pageHistory = $d->getPDO(
            "SELECT DATE(ps.timestamp) as date, MAX(ps.rawValue) as pageCount
             FROM {$prefix}printer_stat ps
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE ps.printerId = ? AND o.type = 'page_count'
             AND ps.timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)
             GROUP BY DATE(ps.timestamp)
             ORDER BY date",
            [$printerId, $days]
        );
        
        // Calculate daily page counts
        $dailyPages = [];
        $previousCount = null;
        
        foreach ($pageHistory as $record) {
            if ($previousCount !== null) {
                $dailyPages[] = [
                    'date' => $record['date'],
                    'count' => max(0, $record['pageCount'] - $previousCount)
                ];
            }
            $previousCount = $record['pageCount'];
        }
        
        return $dailyPages;
    }
    
    /**
     * Create a Printer object from an array of data
     *
     * @param array $data Printer data
     * @return Printer Printer object
     */
    private static function fromArray(array $data): Printer
    {
        $printer = new self();
        $printer->printerId = (int)$data['printerId'];
        $printer->name = $data['name'];
        $printer->hostname = $data['hostname'];
        $printer->description = $data['description'];
        $printer->lastUpdated = $data['lastUpdated'];
        $printer->created = $data['created'];
        $printer->active = (bool)$data['active'];
        
        return $printer;
    }
    
    /**
     * Import printers from CSV data
     *
     * @param string $csvData CSV data (name,hostname[,description])
     * @return array Array with counts of imported and failed printers
     */
    public static function importFromCsv(string $csvData): array
    {
        $lines = explode("\n", str_replace("\r", "", $csvData));
        $imported = 0;
        $failed = 0;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }
            
            $parts = str_getcsv($line);
            if (count($parts) < 2) {
                $failed++;
                continue;
            }
            
            $name = trim($parts[0]);
            $hostname = trim($parts[1]);
            $description = isset($parts[2]) ? trim($parts[2]) : null;
            
            if (empty($name) || empty($hostname)) {
                $failed++;
                continue;
            }
            
            $printer = new self($name, $hostname, $description);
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
}