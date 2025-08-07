<?php

namespace Controllers;

/**
 * Base controller class
 */
abstract class Controller
{
    /**
     * Smarty instance
     */
    protected \Smarty $smarty;
    
    /**
     * Database instance
     */
    protected \Database\Database $db;
    
    /**
     * Current user
     */
    protected ?\Auth\User $user;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        global $s, $d;
        
        $this->smarty = $s;
        $this->db = $d;
        $this->user = \Auth\User::fromSession();
    }
    
    /**
     * Check if user is authenticated
     *
     * @return bool True if user is authenticated, false otherwise
     */
    protected function isAuthenticated(): bool
    {
        return $this->user !== null;
    }
    
    /**
     * Check if user is admin
     *
     * @return bool True if user is admin, false otherwise
     */
    protected function isAdmin(): bool
    {
        return $this->user !== null && $this->user->isAdmin();
    }
    
    /**
     * Require authentication
     *
     * @return void
     */
    protected function requireAuthentication(): void
    {
        if (!$this->isAuthenticated()) {
            // Get current URL to redirect back after login
            $currentUrl = $_SERVER['REQUEST_URI'] ?? 'index.php';
            
            // Redirect to login page
            $this->redirect('index.php?page=login&redirect=' . urlencode($currentUrl));
            exit;
        }
    }
    
    /**
     * Require admin privileges
     *
     * @return void
     */
    protected function requireAdmin(): void
    {
        if (!$this->isAuthenticated()) {
            // Get current URL to redirect back after login
            $currentUrl = $_SERVER['REQUEST_URI'] ?? 'index.php';
            
            // Redirect to login page
            $this->redirect('index.php?page=login&redirect=' . urlencode($currentUrl));
            exit;
        }
        
        if (!$this->isAdmin()) {
            // User is authenticated but not an admin
            // Redirect to dashboard with error message
            $this->redirect('index.php?error=' . urlencode('You do not have permission to access this page'));
            exit;
        }
    }
    
    /**
     * Redirect to a URL
     *
     * @param string $url URL to redirect to
     * @return void
     */
    protected function redirect(string $url): void
    {
        header('Location: ' . getRelativeUrl($url));
        exit;
    }
    
    /**
     * Render a template
     *
     * @param string $template Template name
     * @param array $data Data to assign to template
     * @return void
     */
    protected function render(string $template, array $data = []): void
    {
        // Assign common template variables
        $this->smarty->assign('page', $template);
        $this->smarty->assign('pageTitle', $data['pageTitle'] ?? ucfirst($template));
        
        if ($this->isAuthenticated()) {
            $this->smarty->assign('username', $this->user->getUsername());
            $this->smarty->assign('isAdmin', $this->user->isAdmin());
        }
        
        // Assign custom data
        foreach ($data as $key => $value) {
            $this->smarty->assign($key, $value);
        }
        
        // Special case for login page which has its own complete HTML structure
        if ($template === 'login') {
            // Display login template directly
            $this->smarty->display($template . '.tpl');
        } else {
            // Display layout template with the specific page template included
            $this->smarty->display('layout.tpl');
        }
    }
    
    /**
     * Return JSON response
     *
     * @param mixed $data Data to return
     * @param int $statusCode HTTP status code
     * @return void
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    /**
     * Return JSON success response
     *
     * @param string $message Success message
     * @param mixed $data Additional data
     * @return void
     */
    protected function jsonSuccess(string $message = '', mixed $data = null): void
    {
        $this->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ]);
    }
    
    /**
     * Return JSON error response
     *
     * @param string $message Error message
     * @param mixed $data Additional data
     * @param int $statusCode HTTP status code
     * @return void
     */
    protected function jsonError(string $message = '', mixed $data = null, int $statusCode = 400): void
    {
        $this->json([
            'status' => 'error',
            'message' => $message,
            'data' => $data
        ], $statusCode);
    }
    
    /**
     * Get POST data
     *
     * @param string $key POST data key
     * @param mixed $default Default value if key doesn't exist
     * @return mixed POST data value or default
     */
    protected function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }
    
    /**
     * Get GET data
     *
     * @param string $key GET data key
     * @param mixed $default Default value if key doesn't exist
     * @return mixed GET data value or default
     */
    protected function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }
    
    /**
     * Handle request
     *
     * @return void
     */
    abstract public function handle(): void;
}