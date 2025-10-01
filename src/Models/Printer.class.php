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
     * Per-request cache for toner levels by printerId
     * @var array<int,float>
     */
    private static array $tonerLevelCache = [];
    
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
     * Delete printer from database with proper cascading delete
     * Handles foreign key constraints by deleting related records first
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
        
        try {
            // Begin transaction to ensure data integrity
            $d->getLink()->begin_transaction();
            
            // 1. Delete from printer_template table (foreign key constraint)
            $d->queryPDO(
                "DELETE FROM {$prefix}printer_template WHERE printerId = ?",
                [$this->printerId]
            );
            
            // 2. Delete from printer_stat table (foreign key constraint)
            $d->queryPDO(
                "DELETE FROM {$prefix}printer_stat WHERE printerId = ?",
                [$this->printerId]
            );
            
            // 3. Finally delete the printer record
            $d->queryPDO(
                "DELETE FROM {$prefix}printer WHERE printerId = ?",
                [$this->printerId]
            );
            
            // Commit the transaction - if we got this far without exceptions, the delete succeeded
            $d->getLink()->commit();
            
            // Return true since the transaction completed successfully
            return true;
            
        } catch (\Exception $e) {
            // Rollback transaction on any error
            $d->getLink()->rollback();
            
            // Log the error for debugging (optional)
            error_log("Printer deletion failed: " . $e->getMessage());
            
            return false;
        }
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
            $pid = (int)$row['printerId'];
            $level = $row['tonerLevel'] !== null ? (float)$row['tonerLevel'] : null;
            if ($level !== null) {
                self::$tonerLevelCache[$pid] = $level;
                $map[$pid] = $level;
            }
        }
        
        return $map;
    }
    
    /**
     * Get latest toner level percentage for this printer from cached value or DB
     *
     * @return float|null Toner level percentage (0-100) or null if unknown
     */
    public function getTonerLevel(): ?float
    {
        if ($this->printerId === null) {
            return null;
        }
        $pid = $this->printerId;
        if (isset(self::$tonerLevelCache[$pid])) {
            return self::$tonerLevelCache[$pid];
        }
        global $d;
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $row = $d->fetchOnePDO(
            "SELECT ps.calculatedValue as tonerLevel
             FROM {$prefix}printer_stat ps
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE ps.printerId = ? AND o.type = 'toner_current'
             ORDER BY ps.timestamp DESC
             LIMIT 1",
            [$pid]
        );
        if (!$row || $row['tonerLevel'] === null) {
            return null;
        }
        $level = (float)$row['tonerLevel'];
        self::$tonerLevelCache[$pid] = $level;
        return $level;
    }
    
    /**
     * Find a printer by hostname
     */
    public static function getByHostname(string $hostname): ?Printer
    {
        global $d;
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $printerData = $d->fetchOnePDO(
            "SELECT * FROM {$prefix}printer WHERE hostname = ? LIMIT 1",
            [$hostname]
        );
        if (!$printerData) {
            return null;
        }
        return self::fromArray($printerData);
    }
    
    /**
     * Get latest raw value for a given OID type for this printer.
     *
     * @param string $type One of 'page_count', 'toner_max', 'toner_current'
     * @return int|null Latest raw value or null if not found
     */
    public function getLatestRawValueByType(string $type): ?int
    {
        if ($this->printerId === null) {
            return null;
        }
        global $d;
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $row = $d->fetchOnePDO(
            "SELECT ps.rawValue as rawValue
             FROM {$prefix}printer_stat ps
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE ps.printerId = ? AND o.type = ?
             ORDER BY ps.timestamp DESC
             LIMIT 1",
            [$this->printerId, $type]
        );
        if (!$row || $row['rawValue'] === null) {
            return null;
        }
        return (int)$row['rawValue'];
    }
    
    /**
     * Calculate toner percentage (0..100) from a raw current toner reading
     * using the latest available raw toner_max value for this printer.
     * Returns null if calculation isn't possible.
     */
    public function calculateTonerPercentageFromRaw(int $currentRaw): ?float
    {
        if ($this->printerId === null) {
            return null;
        }
        $maxRaw = $this->getLatestRawValueByType('toner_max');
        if ($maxRaw === null || $maxRaw <= 0) {
            return null;
        }
        $percent = ($currentRaw * 100.0) / $maxRaw;
        // Clamp to [0, 100] to avoid bogus values
        if ($percent < 0) { $percent = 0.0; }
        if ($percent > 100) { $percent = 100.0; }
        return $percent;
    }
    
    /**
     * Universal method to get maximum page counter for this printer based on date criteria.
     * 
     * @param \DateTime $date The reference date
     * @param string $operator Comparison operator: '=', '<', '<=', '>', '>='
     * @param bool $getClosestDate If true, gets the closest date matching criteria (for < or > operators)
     * @return int|null Max page counter value or null if none found
     */
    public function getMaxPageCountForDate(\DateTime $date, string $operator = '=', bool $getClosestDate = false): ?int
    {
        global $d;

        if ($this->printerId === null) {
            return null;
        }

        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $dateStr = $date->format('Y-m-d');
        
        // For simple equality check
        if ($operator === '=' && !$getClosestDate) {
            $query = "SELECT MAX(COALESCE(ps.calculatedValue, ps.rawValue)) AS max_value
                     FROM {$prefix}printer_stat ps
                     JOIN {$prefix}oid o ON ps.oidId = o.oidId
                     WHERE ps.printerId = ?
                       AND o.type = 'page_count'
                       AND DATE(ps.timestamp) = ?";
            $params = [$this->printerId, $dateStr];
        } 
        // For getting closest date with comparison operators
        elseif ($getClosestDate && in_array($operator, ['<', '<=', '>', '>='])) {
            $orderBy = in_array($operator, ['<', '<=']) ? 'DESC' : 'ASC';
            $query = "SELECT d, max_value FROM (
                        SELECT DATE(ps.timestamp) AS d, MAX(COALESCE(ps.calculatedValue, ps.rawValue)) AS max_value
                        FROM {$prefix}printer_stat ps
                        JOIN {$prefix}oid o ON ps.oidId = o.oidId
                        WHERE ps.printerId = ?
                          AND o.type = 'page_count'
                          AND DATE(ps.timestamp) {$operator} ?
                        GROUP BY DATE(ps.timestamp)
                        ORDER BY d {$orderBy}
                        LIMIT 1
                      ) t";
            $params = [$this->printerId, $dateStr];
        }
        // For simple comparison without getting closest
        elseif (in_array($operator, ['<', '<=', '>', '>='])) {
            $query = "SELECT MAX(COALESCE(ps.calculatedValue, ps.rawValue)) AS max_value
                     FROM {$prefix}printer_stat ps
                     JOIN {$prefix}oid o ON ps.oidId = o.oidId
                     WHERE ps.printerId = ?
                       AND o.type = 'page_count'
                       AND DATE(ps.timestamp) {$operator} ?";
            $params = [$this->printerId, $dateStr];
        } 
        else {
            return null; // Invalid operator
        }

        $row = $d->fetchOnePDO($query, $params);

        if (!$row || $row['max_value'] === null) {
            return null;
        }

        return (int)$row['max_value'];
    }

    /**
     * Get maximum page counter for this printer on a given date (aggregated over multiple fetches).
     * This method now uses the universal getMaxPageCountForDate method.
     *
     * @param string $date Date in 'Y-m-d' format
     * @return int|null Max page counter value for that date or null if none
     */
    public function getMaxPageCountForDateString(string $date): ?int
    {
        try {
            $dateTime = new \DateTime($date);
            return $this->getMaxPageCountForDate($dateTime);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get the maximum page counter for the closest day before today for this printer.
     * This method now uses the universal getMaxPageCountForDate method.
     *
     * @return int|null Max page counter value for the closest previous day, or null if none
     */
    public function getMaxPageCountBeforeToday(): ?int
    {
        $today = new \DateTime('today');
        return $this->getMaxPageCountForDate($today, '<', true);
    }

    /**
     * Calculate today's printed pages for this printer.
     *
     * Steps:
     * - Get today's maximum page counter value
     * - Get maximum page counter of the closest previous day
     * - Return the positive difference (clamped at 0)
     *
     * @return int Today's printed pages for this printer
     */
    public function getTodaysPrintedPages(): int
    {
        $today = new \DateTime('today');
        return $this->getPagesPrintedForDate($today);
    }

    /**
     * Sum today's printed pages across all active printers.
     *
     * @return int Total pages printed today across printers
     */
    public static function getTotalTodaysPrintedPages(): int
    {
        $total = 0;
        $printers = self::getAll(true);
        foreach ($printers as $printer) {
            if ($printer instanceof self) {
                $total += $printer->getTodaysPrintedPages();
            }
        }
        return $total;
    }

    /**
     * Backwards-compatible alias for total pages printed today.
     *
     * @return int
     */
    public static function getTodayPages(): int
    {
        return self::getTotalTodaysPrintedPages();
    }

    /**
     * Get toner level percentage for this printer at or before a given date-time.
     * If a calculated percentage is not available for that timestamp, attempts to
     * compute it from the raw current toner value using the latest available toner_max.
     *
     * @param \DateTimeInterface $date Reference date/time
     * @return float|null Toner level percentage (0-100) or null if unknown
     */
    public function getTonerLevelForDate(\DateTimeInterface $date): ?float
    {
        if ($this->printerId === null) {
            return null;
        }
        global $d;
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $ts = (new \DateTimeImmutable($date->format('Y-m-d H:i:s')))->format('Y-m-d H:i:s');
        $row = $d->fetchOnePDO(
            "SELECT ps.calculatedValue AS tonerLevel, ps.rawValue AS rawValue
             FROM {$prefix}printer_stat ps
             JOIN {$prefix}oid o ON ps.oidId = o.oidId
             WHERE ps.printerId = ? AND o.type = 'toner_current' AND ps.timestamp <= ?
             ORDER BY ps.timestamp DESC
             LIMIT 1",
            [$this->printerId, $ts]
        );
        if (!$row) {
            return null;
        }
        if ($row['tonerLevel'] !== null) {
            $level = (float)$row['tonerLevel'];
            if ($level < 0) { $level = 0.0; }
            if ($level > 100) { $level = 100.0; }
            return $level;
        }
        if ($row['rawValue'] !== null) {
            $pct = $this->calculateTonerPercentageFromRaw((int)$row['rawValue']);
            return $pct !== null ? ($pct < 0 ? 0.0 : ($pct > 100 ? 100.0 : $pct)) : null;
        }
        return null;
    }

    /**
     * Get pages printed for a specific calendar date for this printer.
     * It uses the difference between the max page counter up to and including
     * that date and the preceding date. Returns 0 when data is insufficient
     * or when the counter did not increase.
     *
     * @param \DateTimeInterface $date Date to evaluate (time part ignored)
     * @return int Pages printed for the given date
     */
    public function getPagesPrintedForDate(\DateTimeInterface $date): int
    {
        // Normalize to date-only
        $day = new \DateTime($date->format('Y-m-d'));
        $prevDay = (clone $day)->modify('-1 day');

        $curMax = $this->getMaxPageCountForDate($day, '<=', true);
        $prevMax = $this->getMaxPageCountForDate($prevDay, '<=', true);

        if ($curMax === null || $prevMax === null) {
            return 0;
        }
        $diff = $curMax - $prevMax;
        return $diff > 0 ? $diff : 0;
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
        // Build a continuous last-N-days series with zeroes for missing data.
        // Uses getMaxPageCountForDate to compute diffs per day.
        $printer = self::getById($printerId);
        if (!$printer) {
            // Return zero-filled series if printer not found
            $out = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $day = new \DateTime('today');
                if ($i > 0) { $day->modify("-{$i} day"); }
                $out[] = [
                    'date' => $day->format('Y-m-d'),
                    'count' => 0
                ];
            }
            return $out;
        }

        $results = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = new \DateTime('today');
            if ($i > 0) { $day->modify("-{$i} day"); }

            $diff = $printer->getPagesPrintedForDate($day);

            $results[] = [
                'date' => $day->format('Y-m-d'),
                'count' => $diff
            ];
        }

        return $results;
    }
    
    /**
     * Get total daily printed pages across all active printers for the last N days.
     * Returns a continuous series with zeroes for missing data.
     *
     * @param int $days Number of days to retrieve (default: 15)
     * @return array<int,array{date:string,count:int}>
     */
    public static function getTotalDailyPages(int $days = 15): array
    {
        if ($days < 1) { $days = 1; }
        if ($days > 365) { $days = 365; }
        $printers = self::getAll(true);
        $results = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = new \DateTime('today');
            if ($i > 0) { $day->modify("-{$i} day"); }
            $dayTotal = 0;
            foreach ($printers as $printer) {
                if (!$printer instanceof self) { continue; }
                $dayTotal += $printer->getPagesPrintedForDate($day);
            }
            $results[] = [
                'date' => $day->format('Y-m-d'),
                'count' => $dayTotal
            ];
        }
        return $results;
    }

    /**
     * Get per-day maximum total page counter values for a specific printer over the last N days.
     * Returns a continuous series ordered oldest->newest.
     *
     * @param int $printerId
     * @param int $days
     * @return array<int,array{date:string,total: int|null}>
     */
    public static function getDailyMaxTotalPageCount(int $printerId, int $days = 30): array
    {
        if ($days < 1) { $days = 1; }
        if ($days > 365) { $days = 365; }

        $printer = self::getById($printerId);
        $out = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = new \DateTime('today');
            if ($i > 0) { $day->modify("-{$i} day"); }
            $val = null;
            if ($printer instanceof self) {
                $v = $printer->getMaxPageCountForDate($day);
                $val = $v === null ? null : (int)$v;
            }
            $out[] = [
                'date' => $day->format('Y-m-d'),
                'total' => $val
            ];
        }
        return $out;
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