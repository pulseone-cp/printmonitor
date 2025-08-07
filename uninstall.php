<?php
/**
 * Uninstall script for the printer monitoring system
 * 
 * This script can only be run from the command line (CLI).
 * It will uninstall the product by:
 * 1. Dropping all database tables
 * 2. Unsetting the configuration file
 * 
 * Usage: php uninstall.php
 * 
 * @author Junie
 * @version 1.0
 */

// Verify that the script is being run from CLI
if (php_sapi_name() !== 'cli') {
    echo json_encode([
        'error' => 'This script can only be run from the command line (CLI).'
    ]);
    exit(1);
}

// Include bootstrap to get database connection and configuration
require_once __DIR__ . '/src/bootstrap.php';

// Global database connection
global $d;

echo "=== Printer Monitoring System Uninstaller ===\n\n";
echo "This will uninstall the Printer Monitoring System by:\n";
echo "1. Dropping all database tables\n";
echo "2. Unsetting the configuration file\n\n";
echo "Are you sure you want to continue? (y/n): ";
$confirmation = trim(fgets(STDIN));

if (strtolower($confirmation) !== 'y') {
    echo "\nUninstallation cancelled.\n";
    exit(0);
}

echo "\nStarting uninstallation...\n\n";

// Get the table prefix
$prefix = Config::getTablePrefix();
echo "Using table prefix: " . ($prefix ?: "(none)") . "\n\n";

// Drop tables in the correct order to respect foreign key constraints
$tables = [
    'statistic',
    'printer_oid_template',
    'oid',
    'oid_template',
    'printer',
    'user'
];

echo "Dropping database tables...\n";
$success = true;

foreach ($tables as $table) {
    $tableName = $prefix . $table;
    echo "  - Dropping table '$tableName'... ";
    
    try {
        // Check if table exists before dropping
        $result = $d->fetchOnePDO("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?", [$tableName]);
        
        if ($result) {
            // Table exists, drop it
            $d->queryPDO("DROP TABLE IF EXISTS `$tableName`");
            echo "OK\n";
        } else {
            echo "Table does not exist, skipping\n";
        }
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
        $success = false;
    }
}

echo "\nUnsetting configuration file...\n";

try {
    // Get the config file paths (both lowercase and uppercase)
    $configFileLower = __DIR__ . '/config/config.php';
    $configFileUpper = __DIR__ . '/config/Config.php';
    
    // Check and delete lowercase config file
    if (file_exists($configFileLower)) {
        if (unlink($configFileLower)) {
            echo "  - Configuration file (lowercase) deleted successfully\n";
        } else {
            echo "  - Failed to delete configuration file (lowercase)\n";
            $success = false;
        }
    } else {
        echo "  - Configuration file (lowercase) does not exist, skipping\n";
    }
    
    // Check and delete uppercase config file
    if (file_exists($configFileUpper)) {
        if (unlink($configFileUpper)) {
            echo "  - Configuration file (uppercase) deleted successfully\n";
        } else {
            echo "  - Failed to delete configuration file (uppercase)\n";
            $success = false;
        }
    } else {
        echo "  - Configuration file (uppercase) does not exist, skipping\n";
    }
    
    // Option 2: Reset the configuration in memory and save an empty config
    Config::set('setup_complete', false);
    Config::save();
    echo "  - Configuration reset to initial state\n";
    
} catch (Exception $e) {
    echo "  - ERROR: " . $e->getMessage() . "\n";
    $success = false;
}

echo "\n";
if ($success) {
    echo "Uninstallation completed successfully!\n";
} else {
    echo "Uninstallation completed with errors. Please check the output above.\n";
}

echo "\n=== Uninstallation Complete ===\n";