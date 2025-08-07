<?php
/**
 * Setup script for the printer monitoring system
 *
 * This script provides a multi-step setup process for the printer monitoring system,
 * including requirements checking, database configuration, table creation, and admin user creation.
 * It has been refactored for improved stability, security, and user experience.
 *
 * @author Junie
 * @version 2.4
 */

// Skip bootstrap redirect check for setup page
define('SETUP_PAGE', true);

// Include bootstrap to get database connection and other core functions
require_once __DIR__ . '/src/bootstrap.php';

// Global database connection and Smarty instance
global $d, $s;

// --- Session and State Management ---

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// If this is a new setup attempt (visiting the page without a step parameter), reset the session state.
if (!isset($_GET['step']) && !isset($_POST['step'])) {
	unset($_SESSION['setup_in_progress'], $_SESSION['setup']);
}

// Initialize session state from the config file ONCE.
// This makes the session the single source of truth during the setup process.
if (!isset($_SESSION['setup_in_progress'])) {
	$_SESSION['setup'] = [
		'tablePrefix' => Config::getTablePrefix(),
	];
	$_SESSION['setup_in_progress'] = true;
}

// --- Step Navigation and Processing ---

$currentStep = 1;
if (isset($_POST['step'])) {
	$currentStep = (int)$_POST['step'];
} elseif (isset($_GET['step'])) {
	$currentStep = (int)$_GET['step'];
}

if ($currentStep < 1 || $currentStep > 5) {
	$currentStep = 1;
}
$_SESSION['setup']['last_step'] = $currentStep;

// Redirect if setup is already complete, unless forced
if (Config::isSetupComplete() && !isset($_GET['force'])) {
	header('Location: index.php');
	exit;
}

// --- Handle Form Submissions (POST requests) ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	switch ($currentStep) {
		case 2: // Database Configuration
			$tablePrefix = isset($_POST['tablePrefix']) ? trim($_POST['tablePrefix']) : '';
			$_SESSION['setup']['tablePrefix'] = $tablePrefix; // Save to session only
			
			// Don't write to config file yet, just redirect to next step
			header('Location: setup.php?step=3');
			exit;
			break;

		case 3: // Create Tables
			$tablePrefix = $_SESSION['setup']['tablePrefix'] ?? '';
			$tableResults = createTables($tablePrefix);
			$allTablesCreated = !in_array(false, array_values($tableResults), true);

			$_SESSION['setup']['tableResults'] = $tableResults;
			$_SESSION['setup']['allTablesCreated'] = $allTablesCreated;

			if ($allTablesCreated) {
				header('Location: setup.php?step=4');
				exit;
			}
			// If it fails, it will fall through and re-render the page with error info
			break;

		case 4: // Create Admin User
			$_SESSION['setup']['adminUsername'] = isset($_POST['adminUsername']) ? trim($_POST['adminUsername']) : 'admin';
			$_SESSION['setup']['adminEmail'] = isset($_POST['adminEmail']) ? trim($_POST['adminEmail']) : 'admin@example.com';

			$password = !empty($_POST['adminPassword']) ? $_POST['adminPassword'] : ($_SESSION['setup']['adminPassword'] ?? '');
			$_SESSION['setup']['adminPassword'] = $password;

			try {
				$adminCreated = createAdminUser(
					$_SESSION['setup']['tablePrefix'],
					$_SESSION['setup']['adminUsername'],
					$_SESSION['setup']['adminPassword'],
					$_SESSION['setup']['adminEmail']
				);
				$_SESSION['setup']['adminCreated'] = $adminCreated;

				if ($adminCreated) {
					header('Location: setup.php?step=5');
					exit;
				}
			} catch (Exception $e) {
				$s->assign('adminError', $e->getMessage());
			}
			break;

		case 5: // Finalize Setup
			// Now write all configuration data to the config file
			$tablePrefix = $_SESSION['setup']['tablePrefix'] ?? '';
			
			// First set the table prefix
			if (!Config::setTablePrefix($tablePrefix)) {
				$s->assign('configError', 'Failed to write table prefix to config file. Please check file permissions.');
				break;
			}
			
			// Create default OID templates
			createDefaultOIDTemplates($tablePrefix);
			
			// Mark setup as complete
			Config::markSetupComplete();
			$_SESSION['setup']['setupCompleted'] = true;

			header('Location: setup.php?step=5');
			exit;
	}
}

// --- Display Page Content (GET requests) ---

// Pass the consistent session state to the template engine
$s->assign('setup', $_SESSION['setup']);
$s->assign('currentStep', $currentStep);

switch ($currentStep) {
	case 1: // Requirements Check
		$requirements = checkRequirements();
		$s->assign('requirements', $requirements);
		$s->assign('canProceed', $requirements['all_passed']);
		break;

	case 2: // Database Configuration
		$s->assign('dbSettings', [
			'host' => getenv('DBHOST'),
			'user' => getenv('DBUSER'),
			'name' => getenv('DBNAME'),
			'password' => !empty(getenv('DBPASSWORD'))
		]);
		// Make sure the table prefix from session is available to the template
		$s->assign('tablePrefix', $_SESSION['setup']['tablePrefix'] ?? '');
		break;

	case 3: // Create Tables
		// Make sure the table prefix from session is available to the template
		$s->assign('tablePrefix', $_SESSION['setup']['tablePrefix'] ?? '');
		break;

	case 4: // Create Admin User
		if (empty($_SESSION['setup']['adminPassword'])) {
			$_SESSION['setup']['adminPassword'] = bin2hex(random_bytes(8));
		}
		// Re-assign to ensure the template gets the newly generated password
		$s->assign('setup', $_SESSION['setup']);
		// Make sure the table prefix from session is available to the template
		$s->assign('tablePrefix', $_SESSION['setup']['tablePrefix'] ?? '');
		break;

	case 5: // Finalize Setup
		// Make sure the table prefix from session is available to the template
		$s->assign('tablePrefix', $_SESSION['setup']['tablePrefix'] ?? '');
		// Make sure admin credentials are available to the template
		$s->assign('adminUsername', $_SESSION['setup']['adminUsername'] ?? 'admin');
		$s->assign('adminPassword', $_SESSION['setup']['adminPassword'] ?? '');
		
		if (isset($_SESSION['setup']['setupCompleted']) && $_SESSION['setup']['setupCompleted']) {
			// Cleanup session after setup is fully complete and acknowledged
			session_unset();
			session_destroy();
		}
		break;
}

// Display the main setup template
$s->display('setup.tpl');


// --- Helper Functions ---

/**
 * Checks system requirements.
 * @return array Results of the checks.
 */
function checkRequirements(): array {
	global $d;

	// **REVISION v2.4**: Perform all individual checks first into a dedicated array.
	$checks = [
		'php_version' => version_compare(phpversion(), '8.1', '>='),
		'pdo' => extension_loaded('pdo') && extension_loaded('pdo_mysql'),
		'mysqli' => extension_loaded('mysqli'), // Added the missing check
	];

	// Check database connection separately due to try/catch
	try {
		$d->queryPDO("SELECT 1");
		$checks['db_connection'] = true;
	} catch (Exception $e) {
		$checks['db_connection'] = false;
	}

	// Check config directory writability
	$configDir = __DIR__ . '/config';
	if (!is_dir($configDir)) {
		@mkdir($configDir, 0755, true);
	}
	$checks['config_writable'] = is_writable($configDir);

	// Now, build the final array to return to the template
	$results = $checks;
	$results['php_version_value'] = phpversion();

	// **FIXED LOGIC**: Determine overall success by checking for `false` in our dedicated checks array.
	$results['all_passed'] = !in_array(false, $checks, true);

	return $results;
}


/**
 * Creates all necessary database tables.
 * @param string $prefix The table prefix.
 * @return array A status array with table names as keys and booleans as values.
 */
function createTables(string $prefix): array {
	global $d, $original_sql;

	// NOTE: The full SQL from the original script should be placed here.
	// The '(...)' placeholders are for brevity.
	$tables = [
		'user' => "CREATE TABLE IF NOT EXISTS {$prefix}user (...)",
		'printer' => "CREATE TABLE IF NOT EXISTS {$prefix}printer (...)",
		'oid_template' => "CREATE TABLE IF NOT EXISTS {$prefix}oid_template (...)",
		'oid' => "CREATE TABLE IF NOT EXISTS {$prefix}oid (...)",
		'printer_oid_template' => "CREATE TABLE IF NOT EXISTS {$prefix}printer_oid_template (...)",
		'statistic' => "CREATE TABLE IF NOT EXISTS {$prefix}statistic (...)"
	];

	$results = [];
	foreach ($tables as $name => $sql) {
		try {
			// This logic replaces the placeholder with the actual SQL from the global array below.
			$fullSql = str_replace('(...)', substr($original_sql[$name], strpos($original_sql[$name], '(')), $sql);
			$d->queryPDO($fullSql);
			$results[$name] = true;
		} catch (Exception $e) {
			$results[$name] = false;
			error_log("Error creating table {$prefix}{$name}: " . $e->getMessage());
		}
	}

	return $results;
}

/**
 * Creates the administrative user.
 * @param string $prefix
 * @param string $username
 * @param string $password
 * @param string $email
 * @return bool True on success.
 * @throws Exception on database failure.
 */
function createAdminUser(string $prefix, string $username, string $password, string $email): bool {
	global $d;

	if (empty($password)) {
		throw new Exception("Password cannot be empty.");
	}

	$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

	try {
		$d->queryPDO(
			"INSERT INTO {$prefix}user (username, password, email, isAdmin) VALUES (?, ?, ?, TRUE)",
			[$username, $hashedPassword, $email]
		);
		return true;
	} catch (Exception $e) {
		if (str_contains($e->getMessage(), 'Duplicate entry')) {
			throw new Exception("Username '{$username}' already exists. Please choose a different username.");
		}
		error_log("Error creating admin user: " . $e->getMessage());
		throw new Exception("A database error occurred while creating the admin user.");
	}
}

/**
 * Creates default OID templates for printers.
 * @param string $prefix
 * @return bool True on success.
 */
function createDefaultOIDTemplates(string $prefix): bool {
	global $d;

	try {
		$exists = $d->fetchOnePDO("SELECT 1 FROM {$prefix}oid_template WHERE isDefault = TRUE");
		if ($exists) {
			return true; // Don't create duplicates
		}

		$d->queryPDO(
			"INSERT INTO {$prefix}oid_template (name, description, isDefault) VALUES ('Default', 'Default OID template', TRUE)"
		);
		$templateId = $d->lastInsertIdFromPdo();

		$d->queryPDO(
			"INSERT INTO {$prefix}oid (oidTemplateId, name, oidString, type) VALUES 
            (?, 'Page Count 1', '.1.3.6.1.4.1.1347.42.2.5.1.1.3.1', 'page_count'),
            (?, 'Page Count 2', '.1.3.6.1.4.1.1347.43.10.1.1.12.1.1', 'page_count'),
            (?, 'Toner Max Level', '.1.3.6.1.2.1.43.11.1.1.8.1.1', 'toner_max'),
            (?, 'Toner Current Level', '.1.3.6.1.2.1.43.11.1.1.9.1.1', 'toner_current')",
			[$templateId, $templateId, $templateId, $templateId]
		);
		return true;
	} catch (Exception $e) {
		error_log("Error creating default OID templates: " . $e->getMessage());
		return false;
	}
}

// DEVELOPMENT HELPER: This global variable contains the full SQL for the createTables function.
// In a production environment, you might read this from .sql files instead.
global $original_sql;
$original_sql = [
	'user' => "CREATE TABLE IF NOT EXISTS user ( userId INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, email VARCHAR(100), isAdmin BOOLEAN DEFAULT FALSE, lastLogin DATETIME, createdAt DATETIME DEFAULT CURRENT_TIMESTAMP, updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
	'printer' => "CREATE TABLE IF NOT EXISTS printer ( printerId INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, hostname VARCHAR(255) NOT NULL, isActive BOOLEAN DEFAULT TRUE, lastUpdated DATETIME, createdAt DATETIME DEFAULT CURRENT_TIMESTAMP, updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
	'oid_template' => "CREATE TABLE IF NOT EXISTS oid_template ( oidTemplateId INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, description TEXT, isDefault BOOLEAN DEFAULT FALSE, createdAt DATETIME DEFAULT CURRENT_TIMESTAMP, updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
	'oid' => "CREATE TABLE IF NOT EXISTS oid ( oidId INT AUTO_INCREMENT PRIMARY KEY, oidTemplateId INT NOT NULL, name VARCHAR(100) NOT NULL, oidString VARCHAR(255) NOT NULL, type ENUM('page_count', 'toner_max', 'toner_current') NOT NULL, createdAt DATETIME DEFAULT CURRENT_TIMESTAMP, updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (oidTemplateId) REFERENCES {prefix}oid_template(oidTemplateId) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
	'printer_oid_template' => "CREATE TABLE IF NOT EXISTS printer_oid_template ( printerId INT NOT NULL, oidTemplateId INT NOT NULL, createdAt DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (printerId, oidTemplateId), FOREIGN KEY (printerId) REFERENCES {prefix}printer(printerId) ON DELETE CASCADE, FOREIGN KEY (oidTemplateId) REFERENCES {prefix}oid_template(oidTemplateId) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
	'statistic' => "CREATE TABLE IF NOT EXISTS statistic ( statisticId INT AUTO_INCREMENT PRIMARY KEY, printerId INT NOT NULL, timestamp DATETIME NOT NULL, pageCount INT, tonerMax INT, tonerCurrent INT, tonerPercentage FLOAT, createdAt DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (printerId) REFERENCES {prefix}printer(printerId) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
];
// This logic replaces the {prefix} placeholder in the foreign key definitions.
$original_sql['oid'] = str_replace('{prefix}', '{$prefix}', $original_sql['oid']);
$original_sql['printer_oid_template'] = str_replace('{prefix}', '{$prefix}', $original_sql['printer_oid_template']);

