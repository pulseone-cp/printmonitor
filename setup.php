<?php
/**
 * Setup script for the printer monitoring system
 * 
 * This script initializes the database with the necessary tables and creates an admin user with a random password.
 * 
 * @author Junie
 * @version 1.0
 */

// Include bootstrap to get database connection
require_once __DIR__ . '/src/bootstrap.php';

// Global database connection
global $d;

// Function to create tables
function createTables(): void {
    global $d;
    
    try {
        // Create users table
        $d->queryPDO("
            CREATE TABLE IF NOT EXISTS user (
                userId INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                email VARCHAR(100),
                isAdmin BOOLEAN DEFAULT FALSE,
                lastLogin DATETIME,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Create printer table
        $d->queryPDO("
            CREATE TABLE IF NOT EXISTS printer (
                printerId INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                hostname VARCHAR(255) NOT NULL,
                isActive BOOLEAN DEFAULT TRUE,
                lastUpdated DATETIME,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Create OID template sets table
        $d->queryPDO("
            CREATE TABLE IF NOT EXISTS oid_template (
                oidTemplateId INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                isDefault BOOLEAN DEFAULT FALSE,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Create OIDs table
        $d->queryPDO("
            CREATE TABLE IF NOT EXISTS oid (
                oidId INT AUTO_INCREMENT PRIMARY KEY,
                oidTemplateId INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                oidString VARCHAR(255) NOT NULL,
                type ENUM('page_count', 'toner_max', 'toner_current') NOT NULL,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (oidTemplateId) REFERENCES oid_template(oidTemplateId) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Create printer_oid_template table to associate printers with OID templates
        $d->queryPDO("
            CREATE TABLE IF NOT EXISTS printer_oid_template (
                printerId INT NOT NULL,
                oidTemplateId INT NOT NULL,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (printerId, oidTemplateId),
                FOREIGN KEY (printerId) REFERENCES printer(printerId) ON DELETE CASCADE,
                FOREIGN KEY (oidTemplateId) REFERENCES oid_template(oidTemplateId) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Create statistics table
        $d->queryPDO("
            CREATE TABLE IF NOT EXISTS statistic (
                statisticId INT AUTO_INCREMENT PRIMARY KEY,
                printerId INT NOT NULL,
                timestamp DATETIME NOT NULL,
                pageCount INT,
                tonerMax INT,
                tonerCurrent INT,
                tonerPercentage FLOAT,
                createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (printerId) REFERENCES printer(printerId) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        echo "Tables created successfully.\n";
    } catch (\Database\DatabaseQueryException $e) {
        die("Error creating tables: " . $e->getMessage() . "\n");
    }
}

// Function to create default OID templates
function createDefaultOIDTemplates(): void {
    global $d;
    
    try {
        // Create default OID template
        $d->queryPDO("
            INSERT INTO oid_template (name, description, isDefault) 
            VALUES ('Default', 'Default OID template for most printers', TRUE)
        ");
        
        $templateId = $d->lastInsertIdFromPdo();
        
        // Add default OIDs
        $d->queryPDO("
            INSERT INTO oid (oidTemplateId, name, oidString, type) 
            VALUES 
            (?, 'Page Count 1', '.1.3.6.1.4.1.1347.42.2.5.1.1.3.1', 'page_count'),
            (?, 'Page Count 2', '.1.3.6.1.4.1.1347.43.10.1.1.12.1.1', 'page_count'),
            (?, 'Toner Max Level', '.1.3.6.1.2.1.43.11.1.1.8.1.1', 'toner_max'),
            (?, 'Toner Current Level', '.1.3.6.1.2.1.43.11.1.1.9.1.1', 'toner_current')
        ", [$templateId, $templateId, $templateId, $templateId]);
        
        echo "Default OID templates created successfully.\n";
    } catch (\Database\DatabaseQueryException $e) {
        die("Error creating default OID templates: " . $e->getMessage() . "\n");
    }
}

// Function to create admin user
function createAdminUser(): string {
    global $d;
    
    // Generate random password
    $password = bin2hex(random_bytes(8));
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $d->queryPDO("
            INSERT INTO user (username, password, email, isAdmin) 
            VALUES ('admin', ?, 'admin@example.com', TRUE)
        ", [$hashedPassword]);
        
        echo "Admin user created successfully.\n";
        return $password;
    } catch (\Database\DatabaseQueryException $e) {
        die("Error creating admin user: " . $e->getMessage() . "\n");
    }
}

// Create Login class
function createLoginClass(): void {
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
                FROM user 
                WHERE username = ?
            ", [$username]);
            
            if ($user && password_verify($password, $user["password"])) {
                $_SESSION["user_id"] = $user["userId"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["is_admin"] = (bool)$user["isAdmin"];
                
                // Update last login
                $d->queryPDO("
                    UPDATE user 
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
    
    file_put_contents(__DIR__ . '/src/Login.php', $loginClassContent);
    echo "Login class created successfully.\n";
}

// Main execution
echo "Starting setup...\n";

// Create tables
createTables();

// Create default OID templates
createDefaultOIDTemplates();

// Create admin user
$adminPassword = createAdminUser();

// Create Login class
createLoginClass();

echo "\nSetup completed successfully!\n";
echo "Admin username: admin\n";
echo "Admin password: $adminPassword\n";
echo "Please save these credentials in a secure location.\n";