<?php
require_once __DIR__ . "/src/bootstrap.php";

// Config is now loaded in bootstrap.php

// Set content type to JSON
header('Content-Type: application/json');

// Get endpoint
$endpoint = $_GET['endpoint'] ?? '';

// Create API controller
$controller = new \Controllers\APIController();

// Handle request
$controller->handle();