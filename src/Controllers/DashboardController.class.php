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
        
        // Determine history days for dashboard recent activity (configurable, can be overridden via GET)
        $defaultDays = defined('PRINTER_HISTORY_DAYS_DEFAULT') ? PRINTER_HISTORY_DAYS_DEFAULT : 15;
        $requestedDays = (int)$this->get('days', $defaultDays);
        if ($requestedDays < 1) { $requestedDays = $defaultDays; }
        if ($requestedDays > 365) { $requestedDays = 365; }
        $historyDays = $requestedDays;
        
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
            'historyDays' => $historyDays,
        ]);
    }
}