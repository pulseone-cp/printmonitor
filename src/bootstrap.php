<?php
//global functions
require_once __DIR__ . "/functions.php";

require_once __DIR__ . "/Database/_import.php";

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

//bring up session
\Login::initSession();


//init smarty
global $s;
$s = new Smarty();
$s->setTemplateDir(__DIR__ . '/../smarty/templates/');
$s->setCompileDir(__DIR__ . '/../smarty/templates_c/');
$s->setCacheDir(__DIR__ . '/../smarty/cache/');
if (isTestServer())
	$s->force_compile = true;


