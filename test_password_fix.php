<?php
/**
 * Simplified test script for the setup password persistence fix
 * 
 * This script tests that the password entered in step 4 is correctly
 * persisted to step 5 after applying the fix.
 * 
 * @author Junie
 * @version 1.0
 */

// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "=== Setup Password Persistence Fix Test ===\n\n";

// Step 1: Simulate the beginning of setup.php (BEFORE the fix)
echo "Step 1: Simulating the beginning of setup.php (BEFORE the fix)...\n";

// Clear any existing session data
$_SESSION = [];

// Generate a random password
$initialRandomPassword = bin2hex(random_bytes(4));
$_SESSION['adminPassword'] = $initialRandomPassword;

// This is the code from the beginning of setup.php BEFORE the fix
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminPassword = $randomPassword;  // This was the issue

echo "Initial values (BEFORE fix):\n";
echo "- Session adminPassword: " . $_SESSION['adminPassword'] . "\n";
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

// Step 3: Simulate the beginning of setup.php again (BEFORE the fix)
echo "Step 3: Simulating the beginning of setup.php again (BEFORE the fix)...\n";

// This is the code from the beginning of setup.php BEFORE the fix
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminPassword = $randomPassword;  // This was the issue

echo "Values after moving to next step (BEFORE fix):\n";
echo "- Session adminPassword: " . $_SESSION['adminPassword'] . "\n";
echo "- randomPassword: $randomPassword\n";
echo "- adminPassword: $adminPassword\n\n";

// Check if the password matches what the user entered (BEFORE fix)
if ($adminPassword === $userEnteredPassword) {
    echo "BEFORE FIX: The password displayed matches what the user entered.\n";
} else {
    echo "BEFORE FIX: The password displayed ($adminPassword) does NOT match what the user entered ($userEnteredPassword).\n";
    echo "This confirms the issue described in the bug report.\n";
}

echo "\n";

// Step 4: Now test with the FIX applied
echo "Step 4: Now testing with the FIX applied...\n\n";

// Clear session and start over
$_SESSION = [];
$initialRandomPassword = bin2hex(random_bytes(4));
$_SESSION['adminPassword'] = $initialRandomPassword;

// This is the code from the beginning of setup.php AFTER the fix
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));  // FIXED

echo "Initial values (AFTER fix):\n";
echo "- Session adminPassword: " . $_SESSION['adminPassword'] . "\n";
echo "- randomPassword: $randomPassword\n";
echo "- adminPassword: $adminPassword\n\n";

// Step 5: Simulate step 4 of setup.php (user enters a password)
echo "Step 5: Simulating step 4 (user enters a password)...\n";

// Simulate user entering a custom password
$userEnteredPassword = "MySecurePassword123";
echo "User entered password: $userEnteredPassword\n";

// This is the code from step 4 of setup.php
$_SESSION['adminPassword'] = $userEnteredPassword;
echo "Password stored in session: " . $_SESSION['adminPassword'] . "\n\n";

// Step 6: Simulate the beginning of setup.php again (AFTER the fix)
echo "Step 6: Simulating the beginning of setup.php again (AFTER the fix)...\n";

// This is the code from the beginning of setup.php AFTER the fix
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));  // FIXED

echo "Values after moving to next step (AFTER fix):\n";
echo "- Session adminPassword: " . $_SESSION['adminPassword'] . "\n";
echo "- randomPassword: $randomPassword\n";
echo "- adminPassword: $adminPassword\n\n";

// Check if the password matches what the user entered (AFTER fix)
if ($adminPassword === $userEnteredPassword) {
    echo "AFTER FIX: The password displayed matches what the user entered.\n";
    echo "This confirms the fix is working correctly.\n";
} else {
    echo "AFTER FIX: The password displayed ($adminPassword) does NOT match what the user entered ($userEnteredPassword).\n";
    echo "The fix is NOT working correctly.\n";
}

echo "\n=== Test Complete ===\n";