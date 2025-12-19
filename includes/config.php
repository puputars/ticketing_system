<?php
// Database Configuration
define('DB_HOST', '127.0.0.1'); // Gunakan 127.0.0.1 untuk Mac (bukan localhost)
define('DB_USER', 'root');
define('DB_PASS', 'rootpassword');
define('DB_NAME', 'ticketing_system');

// Site Configuration
define('SITE_NAME', 'Ticketing System');
define('SITE_URL', 'http://localhost:8000');

// Upload Configuration
define('UPLOAD_PATH_EVENTS', __DIR__ . '/../uploads/events/');
define('UPLOAD_PATH_PAYMENTS', __DIR__ . '/../uploads/payments/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Session Configuration
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
