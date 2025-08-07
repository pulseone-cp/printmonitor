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
        
        // Get printer count
        $printers = Printer::getAll();
        $printerCount = count($printers);
        
        // Get today's total pages printed
        $todayPages = Printer::getTodayPages();
        
        // Get printers with low toner
        $lowTonerPrinters = Printer::getLowToner(20.0);
        
        // Render dashboard template
        $this->render('dashboard', [
            'pageTitle' => 'Dashboard',
            'printerCount' => $printerCount,
            'todayPages' => $todayPages,
            'lowTonerPrinters' => $lowTonerPrinters
        ]);
    }
}