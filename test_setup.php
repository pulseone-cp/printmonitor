<?php
/**
 * Test script for the setup functionality
 * 
 * This script tests the setup detection, redirection, and table prefix functionality.
 * 
 * @author Junie
 * @version 1.0
 */

// Define a constant to indicate we're testing
define('TESTING', true);

// Include bootstrap to get database connection
require_once __DIR__ . '/src/bootstrap.php';

// Global database connection
global $d;

echo "=== Setup Test ===\n\n";

// Test 1: Check if Config class exists and works
echo "Test 1: Config Class\n";
if (class_exists('Config')) {
    echo "  - Config class exists: PASS\n";
    
    // Test Config methods
    try {
        $setupComplete = Config::isSetupComplete();
        echo "  - Config::isSetupComplete() returns: " . ($setupComplete ? 'true' : 'false') . "\n";
        
        $tablePrefix = Config::getTablePrefix();
        echo "  - Config::getTablePrefix() returns: '" . $tablePrefix . "'\n";
        
        echo "  - Config methods work: PASS\n";
    } catch (Exception $e) {
        echo "  - Config methods failed: " . $e->getMessage() . "\n";
    }
} else {
    echo "  - Config class does not exist: FAIL\n";
}

echo "\n";

// Test 2: Check if table prefix is applied to Model class
echo "Test 2: Table Prefix in Model\n";

// Create a test model
class TestModel extends \Model\Model {
    public function __construct() {
        $this->table = 'test';
        parent::__construct();
    }
    
    public function getTableName(): string {
        return $this->table;
    }
}

try {
    $testModel = new TestModel();
    $tableName = $testModel->getTableName();
    $prefix = Config::getTablePrefix();
    
    if (empty($prefix) || strpos($tableName, $prefix) === 0) {
        echo "  - Table prefix applied correctly: PASS\n";
        echo "  - Table name: " . $tableName . "\n";
    } else {
        echo "  - Table prefix not applied correctly: FAIL\n";
        echo "  - Expected prefix: " . $prefix . "\n";
        echo "  - Actual table name: " . $tableName . "\n";
    }
} catch (Exception $e) {
    echo "  - Table prefix test failed: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 3: Check if config file is secure
echo "Test 3: Config File Security\n";

$configFile = __DIR__ . '/config/config.php';
$configDir = dirname($configFile);

if (is_dir($configDir)) {
    echo "  - Config directory exists: PASS\n";
    
    // Check if .htaccess exists
    $htaccessFile = $configDir . '/.htaccess';
    if (file_exists($htaccessFile)) {
        echo "  - .htaccess file exists: PASS\n";
        
        // Check .htaccess content
        $htaccessContent = file_get_contents($htaccessFile);
        if (strpos($htaccessContent, 'Deny from all') !== false) {
            echo "  - .htaccess has correct content: PASS\n";
        } else {
            echo "  - .htaccess does not have correct content: FAIL\n";
        }
    } else {
        echo "  - .htaccess file does not exist: FAIL\n";
    }
    
    // Check if config file exists
    if (file_exists($configFile)) {
        echo "  - Config file exists: PASS\n";
        
        // Check file permissions
        $perms = fileperms($configFile);
        $permsOctal = substr(sprintf('%o', $perms), -4);
        echo "  - Config file permissions: " . $permsOctal . "\n";
        
        // On Windows, permissions work differently, so we'll just check if the file is readable
        if (is_readable($configFile)) {
            echo "  - Config file is readable: PASS\n";
            
            // Try to include the file to see if it's valid PHP
            try {
                $configData = include $configFile;
                if (is_array($configData)) {
                    echo "  - Config file contains valid data: PASS\n";
                } else {
                    echo "  - Config file does not contain valid data: FAIL\n";
                }
            } catch (Exception $e) {
                echo "  - Config file include failed: " . $e->getMessage() . "\n";
            }
        } else {
            echo "  - Config file is not readable: FAIL\n";
        }
    } else {
        echo "  - Config file does not exist: FAIL\n";
    }
} else {
    echo "  - Config directory does not exist: FAIL\n";
}

echo "\n";

// Test 4: Check if setup.php exists and is accessible
echo "Test 4: Setup Page\n";

$setupFile = __DIR__ . '/setup.php';
if (file_exists($setupFile)) {
    echo "  - Setup file exists: PASS\n";
    
    if (is_readable($setupFile)) {
        echo "  - Setup file is readable: PASS\n";
    } else {
        echo "  - Setup file is not readable: FAIL\n";
    }
} else {
    echo "  - Setup file does not exist: FAIL\n";
}

echo "\n";

// Test 5: Check if bootstrap redirect works
echo "Test 5: Bootstrap Redirect\n";
echo "  - This test cannot be automated. Please manually verify that:\n";
echo "    1. If setup is not complete, accessing any page redirects to setup.php\n";
echo "    2. If setup is complete, accessing setup.php redirects to index.php\n";
echo "    3. If setup is complete, accessing setup.php?force=1 shows the setup page\n";

echo "\n";

echo "=== Test Complete ===\n";