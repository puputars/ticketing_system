<?php
/**
 * Router for PHP Built-in Server
 * This file handles routing for the PHP built-in development server
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve static files directly
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Route to index.php for root
if ($uri === '/') {
    require_once __DIR__ . '/index.php';
    return true;
}

// Let PHP handle the routing
return false;
?>
