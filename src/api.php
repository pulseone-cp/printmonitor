<?php
require_once __DIR__ . "/bootstrap.php";

// Load config if it exists
$configFile = __DIR__ . '/../config/config.php';
if (file_exists($configFile)) {
    require_once $configFile;
}

// Set content type to JSON
header('Content-Type: application/json');

// Get endpoint
$endpoint = $_GET['endpoint'] ?? '';

// Create API controller
$controller = new \Controllers\APIController();

// Handle request
$controller->handle();