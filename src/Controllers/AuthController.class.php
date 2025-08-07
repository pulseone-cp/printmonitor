<?php

namespace Controllers;

use Auth\User;

/**
 * Authentication controller
 */
class AuthController extends Controller
{
    /**
     * Handle authentication request
     *
     * @return void
     */
    public function handle(): void
    {
        // Check if user is already authenticated
        if ($this->isAuthenticated()) {
            // If already authenticated, redirect to dashboard
            $this->redirect('index.php');
            return;
        }
        
        // Check if logout was requested
        if (isset($_GET['logout'])) {
            // Logout user
            User::logout();
            $this->redirect('index.php?page=login');
            return;
        }
        
        // Check if login form was submitted
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
            $this->processLogin();
            return;
        }
        
        // Display login form
        $this->displayLoginForm();
    }
    
    /**
     * Process login form submission
     *
     * @return void
     */
    private function processLogin(): void
    {
        $username = $this->post('username');
        $password = $this->post('password');
        
        // Validate input
        if (empty($username) || empty($password)) {
            $this->displayLoginForm('Username and password are required');
            return;
        }
        
        // Authenticate user
        $user = User::authenticate($username, $password);
        
        if ($user) {
            // Authentication successful
            $user->saveToSession();
            
            // Redirect to dashboard or requested page
            $redirect = $this->get('redirect', 'index.php');
            $this->redirect($redirect);
        } else {
            // Authentication failed
            $this->displayLoginForm('Invalid username or password');
        }
    }
    
    /**
     * Display login form
     *
     * @param string|null $error Error message to display
     * @return void
     */
    private function displayLoginForm(?string $error = null): void
    {
        $data = [
            'pageTitle' => 'Login'
        ];
        
        if ($error) {
            $data['loginError'] = $error;
        }
        
        // Render login template
        $this->render('login', $data);
    }
}