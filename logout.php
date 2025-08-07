<?php
/**
 * Logout controller
 * 
 * This file handles user logout.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection and models
require_once __DIR__ . '/src/bootstrap.php';

// Log the user out
Login::logout();

// Set flash message
$_SESSION['flash_message'] = 'You have been successfully logged out.';
$_SESSION['flash_type'] = 'info';

// Redirect to login page
header('Location: ' . getRelativeUrl('login.php'));
exit;