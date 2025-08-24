<?php

namespace Controllers;

use Models\Printer;

/**
 * Dashboard controller
 */
class DashboardController extends Controller
{
    /**
     * Handle dashboard request
     *
     * @return void
     */
    public function handle(): void
    {
        // Require authentication
        $this->requireAuthentication();

        // Get printers and counts
        $printers = Printer::getAll();
        $printerCount = count($printers);
        
        // Get today's total pages printed (across all printers)
        $todayPages = Printer::getTodayPages();
        
        // Build Recent Activity (pages printed per day across all printers)
        $days = 7; // show last 7 days including today
        $labels = [];
        $data = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = new \DateTime('today');
            if ($i > 0) {
                $day->modify("-{$i} day");
            }
            $labels[] = $day->format('Y-m-d');
            
            $dayTotal = 0;
            $prevDay = (clone $day)->modify('-1 day');
            foreach ($printers as $printer) {
                if (!$printer instanceof Printer) {
                    continue;
                }
                // Use closest max values up to and including the day and previous day
                $curMax = $printer->getMaxPageCountForDate($day, '<=', true);
                $prevMax = $printer->getMaxPageCountForDate($prevDay, '<=', true);
                if ($curMax === null || $prevMax === null) {
                    // Missing baseline or current => treat as 0 for that printer/day
                    continue;
                }
                $diff = $curMax - $prevMax;
                if ($diff > 0) {
                    $dayTotal += $diff;
                }
            }
            $data[] = $dayTotal;
        }
        
        // Get printers with low toner using unified method
        $threshold = 20.0;
        $lowTonerPrinters = [];
        foreach ($printers as $p) {
            if (!$p instanceof Printer) { continue; }
            $level = $p->getTonerLevel();
            if ($level !== null && $level < $threshold) {
                $lowTonerPrinters[] = [
                    'printerId' => $p->getPrinterId(),
                    'name' => $p->getName(),
                    'hostname' => $p->getHostname(),
                    'tonerLevel' => round($level, 2),
                ];
            }
        }
        
        // Render dashboard template
        $this->render('dashboard', [
            'pageTitle' => 'Dashboard',
            'printerCount' => $printerCount,
            'todayPages' => $todayPages,
            'lowTonerPrinters' => $lowTonerPrinters,
            'recentActivityLabelsJson' => json_encode($labels),
            'recentActivityDataJson' => json_encode($data),
        ]);
    }
}