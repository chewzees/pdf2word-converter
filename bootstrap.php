<?php
/**
 * Application Bootstrap
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

// Composer autoload (if installed)
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
} else {
    // Manual PSR-4 fallback for App\ namespace
    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = __DIR__ . '/app/' . $relative . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
}

// Ensure storage directories exist
foreach ([STORAGE_PATH, UPLOAD_PATH, CONVERTED_PATH, TEMP_PATH, LOG_PATH] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
