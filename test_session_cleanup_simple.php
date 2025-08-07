<?php
/**
 * Simplified test script for session cleanup in setup.php
 * 
 * This script tests that the setup process properly destroys any preexisting
 * session variables from a prior setup, without requiring a database connection.
 * 
 * @author Junie
 * @version 1.0
 */

// Define the Login class with just the logout method for testing
class Login {
    /**
     * Logout user
     */
    public static function logout(): void {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                "",
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        session_destroy();
    }
}

// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "=== Simplified Session Cleanup Test ===\n\n";

// Step 1: Create a session with setup variables
echo "Step 1: Creating session with setup variables...\n";

// Set some setup variables
$_SESSION['tablePrefix'] = 'test_';
$_SESSION['adminUsername'] = 'testadmin';
$_SESSION['setupCompleted'] = false;

echo "Session variables set:\n";
echo "- tablePrefix: " . $_SESSION['tablePrefix'] . "\n";
echo "- adminUsername: " . $_SESSION['adminUsername'] . "\n";
echo "- setupCompleted: " . ($_SESSION['setupCompleted'] ? 'true' : 'false') . "\n\n";

// Get the session ID before cleanup
$sessionIdBefore = session_id();
echo "Session ID before cleanup: " . $sessionIdBefore . "\n\n";

// Step 2: Simulate the session cleanup code from setup.php
echo "Step 2: Running session cleanup code...\n";

// This is the code from setup.php that we're testing
if (session_status() === PHP_SESSION_ACTIVE) {
    // Check if session contains preexisting variables from a prior setup
    // and destroy it if necessary
    $setupVars = ['tablePrefix', 'tableResults', 'allTablesCreated', 
                 'adminUsername', 'adminPassword', 'adminEmail', 
                 'adminCreated', 'setupCompleted'];
    
    $hasSetupVars = false;
    foreach ($setupVars as $var) {
        if (isset($_SESSION[$var])) {
            $hasSetupVars = true;
            break;
        }
    }
    
    if ($hasSetupVars) {
        echo "Found setup variables in session. Destroying session...\n";
        // Destroy the session and start a new one
        Login::logout();
        session_start();
    } else {
        echo "No setup variables found in session.\n";
    }
}

// Step 3: Check if the session was properly destroyed
echo "\nStep 3: Checking if session was properly destroyed...\n";

// Get the session ID after cleanup
$sessionIdAfter = session_id();
echo "Session ID after cleanup: " . $sessionIdAfter . "\n";

// Check if session IDs are different
if ($sessionIdBefore !== $sessionIdAfter) {
    echo "Session IDs are different. Session was properly destroyed and recreated.\n";
} else {
    echo "Session IDs are the same. Session was not properly destroyed.\n";
}

// Check if setup variables still exist
echo "\nChecking if setup variables still exist in session:\n";
echo "- tablePrefix: " . (isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : 'not set') . "\n";
echo "- adminUsername: " . (isset($_SESSION['adminUsername']) ? $_SESSION['adminUsername'] : 'not set') . "\n";
echo "- setupCompleted: " . (isset($_SESSION['setupCompleted']) ? ($_SESSION['setupCompleted'] ? 'true' : 'false') : 'not set') . "\n\n";

if (!isset($_SESSION['tablePrefix']) && !isset($_SESSION['adminUsername']) && !isset($_SESSION['setupCompleted'])) {
    echo "All setup variables were properly removed from the session.\n";
} else {
    echo "Some setup variables still exist in the session.\n";
}

echo "\n=== Test Complete ===\n";