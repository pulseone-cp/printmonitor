<?php
/**
 * Test script for the login functionality
 * 
 * This script tests the login functionality with different capitalizations of the username.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection and models
require_once __DIR__ . '/src/bootstrap.php';

// Global database connection
global $d;

echo "=== Login Test ===\n\n";

// Get the username from the database
try {
    $user = $d->fetchOnePDO("SELECT username FROM user LIMIT 1");
    
    if (!$user) {
        echo "No users found in the database. Please run setup.php first.\n";
        exit;
    }
    
    $originalUsername = $user['username'];
    echo "Original username from database: " . $originalUsername . "\n\n";
    
    // Test different capitalizations of the username
    $testUsernames = [
        $originalUsername,                    // Original username
        strtolower($originalUsername),        // Lowercase
        strtoupper($originalUsername),        // Uppercase
        ucfirst(strtolower($originalUsername)) // First letter uppercase, rest lowercase
    ];
    
    // Get the password from the user (for testing purposes)
    echo "Please enter the password for user '" . $originalUsername . "': ";
    $password = trim(fgets(STDIN));
    
    echo "\n";
    
    // Test each username variation
    foreach ($testUsernames as $testUsername) {
        echo "Testing login with username: " . $testUsername . "\n";
        
        // Attempt to authenticate
        $result = Login::authenticate($testUsername, $password);
        
        if ($result) {
            echo "  - Authentication successful!\n";
        } else {
            echo "  - Authentication failed.\n";
        }
        
        // Logout if logged in
        if (Login::isLoggedIn()) {
            Login::logout();
            echo "  - Logged out.\n";
        }
        
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "=== Test Complete ===\n";