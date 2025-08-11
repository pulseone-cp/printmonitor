<?php
require_once __DIR__ . "/src/bootstrap.php";

// Create router and route request
$router = new \Controllers\Router();
$router->route();