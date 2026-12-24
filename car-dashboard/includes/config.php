<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base configuration
define('BASE_URL', 'http://localhost/car-dashboard');
define('SITE_NAME', 'QUOLYWHEELS');

// Database configuration: the same login as the public site (config.local.php in the project root)
$db_config_file = dirname(__DIR__, 2) . '/config.local.php';
if (!is_file($db_config_file)) {
    http_response_code(500);
    die('Missing config.local.php. Copy config.local.example.php and fill in the database login.');
}
$db_config = require $db_config_file;
define('DB_HOST', $db_config['host']);
define('DB_NAME', $db_config['database']);
define('DB_USER', $db_config['username']);
define('DB_PASS', $db_config['password']);
unset($db_config, $db_config_file);

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// File paths
define('ASSETS_PATH', BASE_URL . '/assets');
define('UPLOADS_PATH', __DIR__ . '/uploads');

// Security
define('CSRF_TOKEN_SECRET', 'your-secret-key-here'); // Change this to a random string in production
define('PASSWORD_PEPPER', 'your-password-pepper');   // Change this to a random string in production

// Timezone default
define('DEFAULT_TIMEZONE', 'UTC');

// File upload settings
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2MB in bytes
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);