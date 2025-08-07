<?php
/**
 * Setup script for the printer monitoring system
 * 
 * This script provides a multi-step setup process for the printer monitoring system,
 * including requirements checking, database configuration, table creation, and admin user creation.
 * 
 * @author Junie
 * @version 1.1
 */

// Skip bootstrap redirect check for setup page
define('SETUP_PAGE', true);

// Include bootstrap to get database connection
require_once __DIR__ . '/src/bootstrap.php';

// Global database connection and Smarty instance
global $d, $s;

// Get current step from GET or POST
$currentStep = isset($_GET['step']) ? (int)$_GET['step'] : (isset($_POST['step']) ? (int)$_POST['step'] : 1);

// Validate step range
if ($currentStep < 1 || $currentStep > 5) {
    $currentStep = 1;
}

// Check if setup is already complete
if (Config::isSetupComplete() && !isset($_GET['force'])) {
    // Redirect to index page
    header('Location: index.php');
    exit;
}

// Start session for state persistence
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    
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
        // Destroy the session and start a new one
        Login::logout();
        session_start();
    }
}

// Process form submissions
$tablePrefix = isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : '';
$randomPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminUsername = isset($_SESSION['adminUsername']) ? $_SESSION['adminUsername'] : 'admin';
$adminPassword = isset($_SESSION['adminPassword']) ? $_SESSION['adminPassword'] : bin2hex(random_bytes(8));
$adminEmail = isset($_SESSION['adminEmail']) ? $_SESSION['adminEmail'] : 'admin@example.com';

// Handle step processing
switch ($currentStep) {
    case 1:
        // Check requirements
        $requirements = checkRequirements();
        $s->assign('requirements', $requirements);
        
        // If all requirements are met, allow proceeding to next step
        if ($requirements['all_passed']) {
            $s->assign('canProceed', true);
        }
        break;
        
    case 2:
        // Database configuration
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get table prefix from form
            $tablePrefix = isset($_POST['tablePrefix']) ? trim($_POST['tablePrefix']) : '';
            
            // Save table prefix to config and session
            Config::setTablePrefix($tablePrefix);
            $_SESSION['tablePrefix'] = $tablePrefix;
            
            // Display confirmation before redirecting
            $s->assign('tablePrefix', $tablePrefix);
            $s->assign('prefixSaved', true);
        } else {
            // Get table prefix from config or session
            $tablePrefix = Config::getTablePrefix();
            if (empty($tablePrefix) && isset($_SESSION['tablePrefix'])) {
                $tablePrefix = $_SESSION['tablePrefix'];
            }
        }
        
        // Get database settings
        $dbSettings = [
            'host' => getenv('DBHOST'),
            'user' => getenv('DBUSER'),
            'name' => getenv('DBNAME'),
            'password' => !empty(getenv('DBPASSWORD'))
        ];
        
        $s->assign('tablePrefix', $tablePrefix);
        $s->assign('dbSettings', $dbSettings);
        break;
        
    case 3:
        // Create tables
        // Get table prefix from session or config
        $tablePrefix = isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : Config::getTablePrefix();
        $s->assign('tablePrefix', $tablePrefix);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Create tables
            $tableResults = createTables($tablePrefix);
            $allTablesCreated = !in_array(false, $tableResults);
            
            // Store results in session
            $_SESSION['tableResults'] = $tableResults;
            $_SESSION['allTablesCreated'] = $allTablesCreated;
            
            $s->assign('tableResults', $tableResults);
            $s->assign('allTablesCreated', $allTablesCreated);
        } else if (isset($_SESSION['tableResults']) && isset($_SESSION['allTablesCreated'])) {
            // Retrieve results from session if available
            $s->assign('tableResults', $_SESSION['tableResults']);
            $s->assign('allTablesCreated', $_SESSION['allTablesCreated']);
        }
        break;
        
    case 4:
        // Create admin user
        // Get table prefix from session or config
        $tablePrefix = isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : Config::getTablePrefix();
        $s->assign('tablePrefix', $tablePrefix);
        $s->assign('randomPassword', $randomPassword);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Get admin user details from form
            $adminUsername = isset($_POST['adminUsername']) ? trim($_POST['adminUsername']) : 'admin';
            $adminPassword = isset($_POST['adminPassword']) ? $_POST['adminPassword'] : $randomPassword;
            $adminEmail = isset($_POST['adminEmail']) ? trim($_POST['adminEmail']) : 'admin@example.com';
            
            // Store admin details in session
            $_SESSION['adminUsername'] = $adminUsername;
            $_SESSION['adminPassword'] = $adminPassword;
            $_SESSION['adminEmail'] = $adminEmail;
            
            // Create admin user
            try {
                $adminCreated = createAdminUser($adminUsername, $adminPassword, $adminEmail);
                $_SESSION['adminCreated'] = $adminCreated;
                $s->assign('adminCreated', $adminCreated);
                $s->assign('adminUsername', $adminUsername);
                $s->assign('adminPassword', $adminPassword);
                $s->assign('adminEmail', $adminEmail);
            } catch (Exception $e) {
                $s->assign('adminError', $e->getMessage());
            }
        } else {
            // Retrieve admin details from session if available
            if (isset($_SESSION['adminCreated']) && $_SESSION['adminCreated']) {
                $s->assign('adminCreated', $_SESSION['adminCreated']);
                $s->assign('adminUsername', $_SESSION['adminUsername']);
                $s->assign('adminPassword', $_SESSION['adminPassword']);
                $s->assign('adminEmail', $_SESSION['adminEmail']);
            }
        }
        break;
        
    case 5:
        // Finalize setup
        // Get table prefix from session or config
        $tablePrefix = isset($_SESSION['tablePrefix']) ? $_SESSION['tablePrefix'] : Config::getTablePrefix();
        $s->assign('tablePrefix', $tablePrefix);
        
        // Get admin details from session
        if (isset($_SESSION['adminUsername'])) {
            $adminUsername = $_SESSION['adminUsername'];
            $s->assign('adminUsername', $adminUsername);
        }
        
        if (isset($_SESSION['adminPassword'])) {
            $adminPassword = $_SESSION['adminPassword'];
            $s->assign('adminPassword', $adminPassword);
        }
        
        if (isset($_SESSION['adminEmail'])) {
            $adminEmail = $_SESSION['adminEmail'];
            $s->assign('adminEmail', $adminEmail);
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Create default OID templates
            createDefaultOIDTemplates();
            
            // Create Login class
            createLoginClass();
            
            // Mark setup as complete
            Config::markSetupComplete();
            
            // Store completion status in session
            $_SESSION['setupCompleted'] = true;
            
            $s->assign('setupCompleted', true);
        } else if (isset($_SESSION['setupCompleted']) && $_SESSION['setupCompleted']) {
            // Retrieve completion status from session
            $s->assign('setupCompleted', true);
        }
        break;
}

// Assign current step to template
$s->assign('currentStep', $currentStep);

// Display setup template
$s->display('setup.tpl');

/**
 * Check if the system meets the requirements
 * 
 * @return array The requirements check results
 */
function checkRequirements(): array {
    global $d;
    
    $requirements = [];
    
    // Check PHP version
    $phpVersion = phpversion();
    $requirements['php_version_value'] = $phpVersion;
    $requirements['php_version'] = version_compare($phpVersion, '8.4', '>=');
    
    // Check PDO extension
    $requirements['pdo'] = extension_loaded('pdo') && extension_loaded('pdo_mysql');
    
    // Check MySQLi extension
    $requirements['mysqli'] = extension_loaded('mysqli');
    
    // Check database connection
    try {
        $d->queryPDO("SELECT 1");
        $requirements['db_connection'] = true;
    } catch (Exception $e) {
        $requirements['db_connection'] = false;
    }
    
    // Check if config directory is writable
    $configDir = __DIR__ . '/config';
    if (!is_dir($configDir)) {
        mkdir($configDir, 0755, true);
    }
    $requirements['config_writable'] = is_writable($configDir);
    
    // Check if all requirements are met
    $requirements['all_passed'] = !in_array(false, $requirements);
    
    return $requirements;
}

/**
 * Create database tables
 * 
 * @param string $prefix The table prefix
 * @return array The table creation results
 */
function createTables(string $prefix = ''): array {
    global $d;
    
    $tables = [
        'user' => "
            CREATE TABLE IF NOT EXISTS {$prefix}user (
                userId INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100),
                isAdmin BOOLEAN DEFAULT FALSE,
                lastLogin DATETIME,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'printer' => "
            CREATE TABLE IF NOT EXISTS {$prefix}printer (
                printerId INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                hostname VARCHAR(255) NOT NULL,
                isActive BOOLEAN DEFAULT TRUE,
                lastUpdated DATETIME,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'oid_template' => "
            CREATE TABLE IF NOT EXISTS {$prefix}oid_template (
                oidTemplateId INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                isDefault BOOLEAN DEFAULT FALSE,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'oid' => "
            CREATE TABLE IF NOT EXISTS {$prefix}oid (
                oidId INT AUTO_INCREMENT PRIMARY KEY,
                oidTemplateId INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                oidString VARCHAR(255) NOT NULL,
                type ENUM('page_count', 'toner_max', 'toner_current') NOT NULL,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (oidTemplateId) REFERENCES {$prefix}oid_template(oidTemplateId) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'printer_oid_template' => "
            CREATE TABLE IF NOT EXISTS {$prefix}printer_oid_template (
                printerId INT NOT NULL,
                oidTemplateId INT NOT NULL,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (printerId, oidTemplateId),
                FOREIGN KEY (printerId) REFERENCES {$prefix}printer(printerId) ON DELETE CASCADE,
                FOREIGN KEY (oidTemplateId) REFERENCES {$prefix}oid_template(oidTemplateId) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ",
        'statistic' => "
            CREATE TABLE IF NOT EXISTS {$prefix}statistic (
                statisticId INT AUTO_INCREMENT PRIMARY KEY,
                printerId INT NOT NULL,
                timestamp DATETIME NOT NULL,
                pageCount INT,
                tonerMax INT,
                tonerCurrent INT,
                tonerPercentage FLOAT,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (printerId) REFERENCES {$prefix}printer(printerId) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        "
    ];
    
    $results = [];
    
    foreach ($tables as $table => $query) {
        try {
            $d->queryPDO($query);
            $results[$table] = true;
        } catch (Exception $e) {
            $results[$table] = false;
            error_log("Error creating table {$table}: " . $e->getMessage());
        }
    }
    
    return $results;
}

/**
 * Create default OID templates
 * 
 * @return bool True if the templates were created, false otherwise
 */
function createDefaultOIDTemplates(): bool {
    global $d;
    
    $prefix = Config::getTablePrefix();
    
    try {
        // Create default OID template
        $d->queryPDO("
            INSERT INTO {$prefix}oid_template (name, description, isDefault) 
            VALUES ('Default', 'Default OID template for most printers', TRUE)
        ");
        
        $templateId = $d->lastInsertIdFromPdo();
        
        // Add default OIDs
        $d->queryPDO("
            INSERT INTO {$prefix}oid (oidTemplateId, name, oidString, type) 
            VALUES 
            (?, 'Page Count 1', '.1.3.6.1.4.1.1347.42.2.5.1.1.3.1', 'page_count'),
            (?, 'Page Count 2', '.1.3.6.1.4.1.1347.43.10.1.1.12.1.1', 'page_count'),
            (?, 'Toner Max Level', '.1.3.6.1.2.1.43.11.1.1.8.1.1', 'toner_max'),
            (?, 'Toner Current Level', '.1.3.6.1.2.1.43.11.1.1.9.1.1', 'toner_current')
        ", [$templateId, $templateId, $templateId, $templateId]);
        
        return true;
    } catch (Exception $e) {
        error_log("Error creating default OID templates: " . $e->getMessage());
        return false;
    }
}

/**
 * Create admin user
 * 
 * @param string $username The admin username
 * @param string $password The admin password
 * @param string $email The admin email
 * @return bool True if the admin user was created, false otherwise
 */
function createAdminUser(string $username, string $password, string $email): bool {
    global $d;
    
    $prefix = Config::getTablePrefix();
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $d->queryPDO("
            INSERT INTO {$prefix}user (username, password, email, isAdmin) 
            VALUES (?, ?, ?, TRUE)
        ", [$username, $hashedPassword, $email]);
        
        return true;
    } catch (Exception $e) {
        error_log("Error creating admin user: " . $e->getMessage());
        throw new Exception("Failed to create admin user: " . $e->getMessage());
    }
}

/**
 * Create Login class
 * 
 * @return bool True if the Login class was created, false otherwise
 */
function createLoginClass(): bool {
    $prefix = Config::getTablePrefix();
    
    $loginClassContent = '<?php
/**
 * Login class for authentication
 * 
 * @author Junie
 * @version 1.0
 */
class Login {
    /**
     * Initialize session
     */
    public static function initSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Check if user is logged in
     * 
     * @return bool
     */
    public static function isLoggedIn(): bool {
        return isset($_SESSION["user_id"]);
    }
    
    /**
     * Check if user is admin
     * 
     * @return bool
     */
    public static function isAdmin(): bool {
        return isset($_SESSION["is_admin"]) && $_SESSION["is_admin"] === true;
    }
    
    /**
     * Authenticate user
     * 
     * @param string $username
     * @param string $password
     * @return bool
     */
    public static function authenticate(string $username, string $password): bool {
        global $d;
        
        try {
            $user = $d->fetchOnePDO("
                SELECT userId, username, password, isAdmin 
                FROM ' . $prefix . 'user 
                WHERE username = ?
            ", [$username]);
            
            if ($user && password_verify($password, $user["password"])) {
                $_SESSION["user_id"] = $user["userId"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["is_admin"] = (bool)$user["isAdmin"];
                
                // Update last login
                $d->queryPDO("
                    UPDATE ' . $prefix . 'user 
                    SET lastLogin = CURRENT_TIMESTAMP 
                    WHERE userId = ?
                ", [$user["userId"]]);
                
                return true;
            }
            
            return false;
        } catch (\Database\DatabaseQueryException $e) {
            error_log("Authentication error: " . $e->getMessage());
            return false;
        }
    }
    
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
';
    
    try {
        file_put_contents(__DIR__ . '/src/Login.php', $loginClassContent);
        return true;
    } catch (Exception $e) {
        error_log("Error creating Login class: " . $e->getMessage());
        return false;
    }
}