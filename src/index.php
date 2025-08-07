<?php
require_once __DIR__ . "/bootstrap.php";

// Load config if it exists
$configFile = __DIR__ . '/../config/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}

// Create router and route request
$router = new \Controllers\Router();
$router->route();