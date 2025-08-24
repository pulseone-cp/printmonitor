<?php
//global functions
require_once __DIR__ . "/functions.php";

// Load config if it exists
$configFile = __DIR__ . '/../config/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}

// Ensure DB_PREFIX is defined
if (!defined('DB_PREFIX')) {
    define('DB_PREFIX', '');
}

// Make sure DB_PREFIX is accessible globally
global $DB_PREFIX;
$DB_PREFIX = defined('DB_PREFIX') ? DB_PREFIX : '';

// Default history range for charts (configurable via config/config.php)
if (!defined('PRINTER_HISTORY_DAYS_DEFAULT')) {
    define('PRINTER_HISTORY_DAYS_DEFAULT', 15);
}

require_once __DIR__ . "/Database/_import.php";
require_once __DIR__ . "/Auth/_import.php";
require_once __DIR__ . "/Models/_import.php";
require_once __DIR__ . "/Controllers/_import.php";

// vendor libs
require_once __DIR__ . '/Vendor/kint/kint.phar';

require_once __DIR__ . '/Vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/Vendor/phpmailer/src/OAuth.php';
require_once __DIR__ . '/Vendor/phpmailer/src/SMTP.php';
require_once __DIR__ . '/Vendor/phpmailer/src/PHPMailer.php';

require_once __DIR__ . '/Vendor/smarty/smarty-4.3.0/libs/Smarty.class.php';


//bring up database
global $d;
$d = \Database\Database::getInstance();


//init smarty
global $s;
$s = new Smarty();
$s->setTemplateDir(__DIR__ . '/../smarty/templates/');
$s->setCompileDir(__DIR__ . '/../smarty/templates_c/');
$s->setCacheDir(__DIR__ . '/../smarty/cache/');
if (isTestServer())
	$s->force_compile = true;


