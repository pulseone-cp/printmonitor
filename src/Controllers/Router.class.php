<?php

namespace Controllers;

/**
 * Router class for handling routing
 */
class Router
{
    /**
     * Route request to appropriate controller
     *
     * @return void
     */
    public function route(): void
    {
        // Handle logout globally before any other checks
        if (isset($_GET['logout'])) {
            \Auth\User::logout();
            $this->redirect('index.php?page=login&message=' . urlencode('You have been logged out.'));
            return;
        }
        
        // Check if setup is needed
        if ($this->needsSetup() && !$this->isSetupPage()) {
            $this->redirect('setup.php');
            return;
        }
        
        // Get page from URL
        $page = $_GET['page'] ?? '';
        
        // Handle API requests
        if ($page === 'api') {
            $controller = new APIController();
            $controller->handle();
            return;
        }
        
        // Route to appropriate controller based on page
        switch ($page) {
            case 'login':
                $controller = new AuthController();
                break;
            case 'printers':
                $controller = new PrinterController();
                break;
            case 'oids':
                $controller = new OIDController();
                break;
            case 'users':
                $controller = new UserController();
                break;
            default:
                $controller = new DashboardController();
                break;
        }

        // Handle request
        $controller->handle();
    }
    
    /**
     * Check if setup is needed
     *
     * @return bool True if setup is needed, false otherwise
     */
    private function needsSetup(): bool
    {
        // Check if setup is marked as complete in the session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['setup']['setup_complete']) && $_SESSION['setup']['setup_complete']) {
            return false;
        }
        
        global $d, $DB_PREFIX;
        
        try {
            // Try to query the user table to see if it exists
            $d->query("SELECT 1 FROM {$DB_PREFIX}user LIMIT 1");
            return false;
        } catch (\Database\DatabaseQueryException $e) {
            // Table doesn't exist, setup needed
            return true;
        }
    }
    
    /**
     * Check if current page is setup page
     *
     * @return bool True if current page is setup page, false otherwise
     */
    private function isSetupPage(): bool
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        return basename($script) === 'setup.php';
    }
    
    /**
     * Redirect to a URL
     *
     * @param string $url URL to redirect to
     * @return void
     */
    private function redirect(string $url): void
    {
        header('Location: ' . getRelativeUrl($url));
        exit;
    }
}