<?php
/**
 * Test script for the setup password persistence issue
 * 
 * This script simulates the setup process to verify if the password
 * entered in step 4 is correctly persisted to step 5.
 * 
 * @author Junie
 * @version 1.0
 */

// Skip bootstrap redirect check for setup page
define('SETUP_PAGE', true);

// Include bootstrap to get database connection
require_once __DIR__ . '/src/bootstrap.php';

echo "=== Setup Password Persistence Test ===\n\n";

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Step 1: Simulate the beginning of setup.php
echo "Step 1: Simulating the beginning of setup.php...\n";

// This is the code from the beginning of setup.php
$tablePrefix = isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : '';
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminUsername = isset($_SESSION['adminUsername']) ? $_SESSION['adminUsername'] : 'admin';
$adminPassword = $randomPassword;  // This line might be the issue
$adminEmail = isset($_SESSION['adminEmail']) ? $_SESSION['adminEmail'] : 'admin@example.com';

echo "Initial values:\n";
echo "- randomPassword: $randomPassword\n";
echo "- adminPassword: $adminPassword\n\n";

// Step 2: Simulate step 4 of setup.php (user enters a password)
echo "Step 2: Simulating step 4 (user enters a password)...\n";

// Simulate user entering a custom password
$userEnteredPassword = "MySecurePassword123";
echo "User entered password: $userEnteredPassword\n";

// This is the code from step 4 of setup.php
$_SESSION['adminPassword'] = $userEnteredPassword;
echo "Password stored in session: " . $_SESSION['adminPassword'] . "\n\n";

// Step 3: Simulate the beginning of setup.php again (as if user moved to step 5)
echo "Step 3: Simulating the beginning of setup.php again (as if user moved to step 5)...\n";

// This is the code from the beginning of setup.php, run again
$tablePrefix = isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : '';
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminUsername = isset($_SESSION['adminUsername']) ? $_SESSION['adminUsername'] : 'admin';
$adminPassword = $randomPassword;  // This line might be the issue
$adminEmail = isset($_SESSION['adminEmail']) ? $_SESSION['adminEmail'] : 'admin@example.com';

echo "Values after moving to next step:\n";
echo "- randomPassword: $randomPassword\n";
echo "- adminPassword: $adminPassword\n";
echo "- Session adminPassword: " . $_SESSION['adminPassword'] . "\n\n";

// Step 4: Simulate step 5 of setup.php
echo "Step 4: Simulating step 5 (displaying password to user)...\n";

// This is the code from step 5 of setup.php
if (isset($_SESSION['adminPassword'])) {
    $adminPassword = $_SESSION['adminPassword'];
}

echo "Final adminPassword (what would be displayed to user): $adminPassword\n\n";

// Check if the password matches what the user entered
if ($adminPassword === $userEnteredPassword) {
    echo "SUCCESS: The password displayed matches what the user entered.\n";
} else {
    echo "FAILURE: The password displayed ($adminPassword) does NOT match what the user entered ($userEnteredPassword).\n";
    echo "This confirms the issue described in the bug report.\n";
}

echo "\n=== Test Complete ===\n";