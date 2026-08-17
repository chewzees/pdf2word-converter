<?php
/**
 * Application Configuration
 * PDF to Word Converter
 */

if (defined('APP_NAME')) {
    return;
}

define('APP_NAME', 'PDF to Word Converter');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/Word_Converter');
define('APP_DEBUG', true);

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('CONVERTED_PATH', STORAGE_PATH . '/converted');
define('TEMP_PATH', STORAGE_PATH . '/temp');
define('LOG_PATH', STORAGE_PATH . '/logs');

// Upload settings
define('MAX_FILE_SIZE', 100 * 1024 * 1024); // 100MB
define('ALLOWED_MIME_TYPES', ['application/pdf']);
define('ALLOWED_EXTENSIONS', ['pdf']);
define('MAX_BATCH_FILES', 20);

// Encryption
define('ENCRYPTION_KEY', 'change-this-to-a-random-32-char-key!!'); // 32 chars
define('ENCRYPTION_METHOD', 'AES-256-CBC');

// File expiration (hours)
define('FILE_EXPIRATION_HOURS', 24);

// Auto-delete uploaded PDFs after conversion
define('AUTO_DELETE_UPLOADS', true);

// LibreOffice path (adjust for your system)
// Windows XAMPP typical: 'C:\\Program Files\\LibreOffice\\program\\soffice.exe'
define('LIBREOFFICE_PATH', 'soffice');

// Database
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'pdf_converter');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Queue
define('QUEUE_ENABLED', true);
define('QUEUE_MAX_CONCURRENT', 3);

// Timezone
date_default_timezone_set('UTC');

// Error reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
