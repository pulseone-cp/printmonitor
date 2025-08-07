<?php
//global functions
require_once __DIR__ . "/functions.php";

require_once __DIR__ . "/Database/_import.php";

// Load configuration class
require_once __DIR__ . "/Config.php";

// Load Login class
require_once __DIR__ . "/Login.php";

// vendor libs
require_once __DIR__ . '/Vendor/kint/kint.phar';

require_once __DIR__ . '/Vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/Vendor/phpmailer/src/OAuth.php';
require_once __DIR__ . '/Vendor/phpmailer/src/SMTP.php';
require_once __DIR__ . '/Vendor/phpmailer/src/PHPMailer.php';

require_once __DIR__ . '/Vendor/smarty/smarty-4.3.0/libs/Smarty.class.php';

// Initialize configuration
Config::init();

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

// Assign common URLs to Smarty for templates
$s->assign('loginUrl', getRelativeUrl('login.php'));
$s->assign('logoutUrl', getRelativeUrl('logout.php'));
$s->assign('indexUrl', getRelativeUrl('index.php'));
$s->assign('printersUrl', getRelativeUrl('printers.php'));
$s->assign('templatesUrl', getRelativeUrl('templates.php'));
$s->assign('usersUrl', getRelativeUrl('users.php'));
$s->assign('importUrl', getRelativeUrl('import.php'));
$s->assign('apiInfoUrl', getRelativeUrl('api_info.php'));
$s->assign('baseUrl', getBasePath());

// Check if the application has been set up
// Skip redirect if we're already on the setup page (SETUP_PAGE constant is defined)
if (!defined('SETUP_PAGE') && !Config::isSetupComplete()) {
    header('Location: ' . getRelativeUrl('setup.php'));
    exit;
}


