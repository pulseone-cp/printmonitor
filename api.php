<?php
require_once __DIR__ . "/src/bootstrap.php";

// Config is now loaded in bootstrap.php

// Get endpoint
$endpoint = $_GET['endpoint'] ?? '';

// Set content type to JSON only for non-documentation endpoints
if ($endpoint !== 'documentation') {
    header('Content-Type: application/json');
}

// Create API controller
$controller = new \Controllers\APIController();

// Handle request
$controller->handle();