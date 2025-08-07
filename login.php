<?php
/**
 * Login controller
 * 
 * This file handles user authentication.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection and models
require_once __DIR__ . '/src/bootstrap.php';

// Global Smarty instance
global $s;

// Check if user is already logged in
if (Login::isLoggedIn()) {
    // Redirect to dashboard
    header('Location: ' . getRelativeUrl('index.php'));
    exit;
}

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Validate input
    $username = trim($username);
    $password = trim($password);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        // Attempt to authenticate user
        if (Login::authenticate($username, $password)) {
            // Set success flash message
            $_SESSION['flash_message'] = 'Welcome back, ' . htmlspecialchars($username) . '!';
            $_SESSION['flash_type'] = 'success';
            
            // Redirect to dashboard
            header('Location: ' . getRelativeUrl('index.php'));
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
    
    // If we get here, authentication failed
    $s->assign('error', $error);
}

// Pass the relative URL to the template
$s->assign('loginFormAction', getRelativeUrl('login.php'));

// Display login form
$s->display('login.tpl');