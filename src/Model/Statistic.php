<?php
/**
 * Statistic model
 * 
 * @author Junie
 * @version 1.0
 */

namespace Model;

use DateTime;

class Statistic extends Model
{
    /**
     * Constructor
     * 
     * @param \Database\Database|null $db The database connection
     */
    public function __construct(?\Database\Database $db = null)
    {
        parent::__construct($db);
        $this->table = 'statistic';
        $this->primaryKey = 'statisticId';
    }
    
    /**
     * Get statistics for a printer
     * 
     * @param int $printerId The printer ID
     * @param int|null $limit The maximum number of statistics to return
     * @return array The statistics
     */
    public function getForPrinter(int $printerId, ?int $limit = null): array
    {
        return $this->findAll('printerId = ?', [$printerId], 'timestamp DESC', $limit);
    }
    
    /**
     * Get statistics for a printer within a date range
     * 
     * @param int $printerId The printer ID
     * @param DateTime $startDate The start date
     * @param DateTime $endDate The end date
     * @return array The statistics
     */
    public function getForPrinterInDateRange(int $printerId, DateTime $startDate, DateTime $endDate): array
    {
        return $this->findAll(
            'printerId = ? AND timestamp BETWEEN ? AND ?',
            [$printerId, $startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')],
            'timestamp ASC'
        );
    }
    
    /**
     * Get the latest statistic for a printer
     * 
     * @param int $printerId The printer ID
     * @return static|null The latest statistic or null if not found
     */
    public function getLatestForPrinter(int $printerId): ?static
    {
        $result = $this->db->fetchOnePDO(
            "SELECT * FROM {$this->table} WHERE printerId = ? ORDER BY timestamp DESC LIMIT 1",
            [$printerId]
        );
        
        if ($result) {
            return $this->fromArray($result);
        }
        
        return null;
    }
    
    /**
     * Get the earliest statistic for a printer on a specific date
     * 
     * @param int $printerId The printer ID
     * @param DateTime $date The date
     * @return static|null The earliest statistic or null if not found
     */
    public function getEarliestForPrinterOnDate(int $printerId, DateTime $date): ?static
    {
        $dateStr = $date->format('Y-m-d');
        
        $result = $this->db->fetchOnePDO(
            "SELECT * FROM {$this->table} WHERE printerId = ? AND DATE(timestamp) = ? ORDER BY timestamp ASC LIMIT 1",
            [$printerId, $dateStr]
        );
        
        if ($result) {
            return $this->fromArray($result);
        }
        
        return null;
    }
    
    /**
     * Get the latest statistic for a printer on a specific date
     * 
     * @param int $printerId The printer ID
     * @param DateTime $date The date
     * @return static|null The latest statistic or null if not found
     */
    public function getLatestForPrinterOnDate(int $printerId, DateTime $date): ?static
    {
        $dateStr = $date->format('Y-m-d');
        
        $result = $this->db->fetchOnePDO(
            "SELECT * FROM {$this->table} WHERE printerId = ? AND DATE(timestamp) = ? ORDER BY timestamp DESC LIMIT 1",
            [$printerId, $dateStr]
        );
        
        if ($result) {
            return $this->fromArray($result);
        }
        
        return null;
    }
    
    /**
     * Get daily page counts for a printer
     * 
     * @param int $printerId The printer ID
     * @param int $days The number of days to include
     * @return array The daily page counts
     */
    public function getDailyPageCountsForPrinter(int $printerId, int $days = 30): array
    {
        $query = "
            SELECT 
                DATE(s1.timestamp) as date,
                MAX(s1.pageCount) - MIN(s2.pageCount) as pagesPrinted
            FROM 
                (
                    SELECT 
                        DATE(timestamp) as day,
                        MAX(timestamp) as max_time,
                        MIN(timestamp) as min_time
                    FROM 
                        statistic
                    WHERE 
                        printerId = ?
                        AND timestamp >= DATE_SUB(CURRENT_DATE(), INTERVAL ? DAY)
                    GROUP BY 
                        DATE(timestamp)
                ) as days
            JOIN 
                statistic s1 ON DATE(s1.timestamp) = days.day AND s1.timestamp = days.max_time
            JOIN 
                statistic s2 ON DATE(s2.timestamp) = days.day AND s2.timestamp = days.min_time
            WHERE 
                s1.printerId = ? AND s2.printerId = ?
            GROUP BY 
                DATE(s1.timestamp)
            ORDER BY 
                DATE(s1.timestamp) ASC
        ";
        
        try {
            return $this->db->getPDO($query, [$printerId, $days, $printerId, $printerId]);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting daily page counts: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get toner level history for a printer
     * 
     * @param int $printerId The printer ID
     * @param int $days The number of days to include
     * @return array The toner level history
     */
    public function getTonerLevelHistoryForPrinter(int $printerId, int $days = 30): array
    {
        $query = "
            SELECT 
                DATE(timestamp) as date,
                AVG(tonerPercentage) as averageTonerPercentage
            FROM 
                statistic
            WHERE 
                printerId = ?
                AND timestamp >= DATE_SUB(CURRENT_DATE(), INTERVAL ? DAY)
            GROUP BY 
                DATE(timestamp)
            ORDER BY 
                DATE(timestamp) ASC
        ";
        
        try {
            return $this->db->getPDO($query, [$printerId, $days]);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting toner level history: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get total pages printed today for all printers
     * 
     * @return int The total pages printed today
     */
    public function getTotalPagesPrintedToday(): int
    {
        $today = (new DateTime())->format('Y-m-d');
        
        $query = "
            SELECT 
                SUM(MAX(s1.pageCount) - MIN(s2.pageCount)) as totalPagesPrinted
            FROM 
                (
                    SELECT 
                        printerId,
                        MAX(timestamp) as max_time,
                        MIN(timestamp) as min_time
                    FROM 
                        statistic
                    WHERE 
                        DATE(timestamp) = ?
                    GROUP BY 
                        printerId
                ) as printers
            JOIN 
                statistic s1 ON s1.printerId = printers.printerId AND s1.timestamp = printers.max_time
            JOIN 
                statistic s2 ON s2.printerId = printers.printerId AND s2.timestamp = printers.min_time
        ";
        
        try {
            $result = $this->db->fetchOnePDO($query, [$today]);
            return (int)($result['totalPagesPrinted'] ?? 0);
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Error getting total pages printed today: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Create a new statistic from SNMP data
     * 
     * @param int $printerId The printer ID
     * @param int|null $pageCount The page count
     * @param int|null $tonerMax The maximum toner level
     * @param int|null $tonerCurrent The current toner level
     * @return bool True if the statistic was created, false otherwise
     */
    public function createFromSNMPData(int $printerId, ?int $pageCount = null, ?int $tonerMax = null, ?int $tonerCurrent = null): bool
    {
        $this->printerId = $printerId;
        $this->timestamp = (new DateTime())->format('Y-m-d H:i:s');
        $this->pageCount = $pageCount;
        $this->tonerMax = $tonerMax;
        $this->tonerCurrent = $tonerCurrent;
        
        // Calculate toner percentage if both max and current are available
        if ($tonerMax !== null && $tonerCurrent !== null && $tonerMax > 0) {
            $this->tonerPercentage = ($tonerCurrent * 100) / $tonerMax;
        } else {
            $this->tonerPercentage = null;
        }
        
        // Update printer's last updated timestamp
        $printer = new Printer($this->db);
        if ($printer->find($printerId)) {
            $printer->updateLastUpdated();
        }
        
        return $this->save();
    }
}