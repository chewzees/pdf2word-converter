<?php
/**
 * REST API Entry Point
 * All /api/* requests are routed here.
 */

declare(strict_types=1);

// CORS (adjust for production)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Router;
use App\Controllers\UploadController;
use App\Controllers\ConvertController;
use App\Controllers\HistoryController;
use App\Controllers\DashboardController;
use App\Controllers\SettingsController;

$router = new Router();

// Upload
$router->post('upload', [UploadController::class, 'upload']);
$router->get('upload/{id}', [UploadController::class, 'show']);
$router->get('upload/{id}/preview', [UploadController::class, 'preview']);
$router->delete('upload/{id}', [UploadController::class, 'delete']);
$router->get('uploads/recent', [UploadController::class, 'recent']);

// Convert
$router->post('convert', [ConvertController::class, 'convert']);
$router->post('convert/queue', [ConvertController::class, 'enqueue']);
$router->post('convert/process', [ConvertController::class, 'processQueue']);
$router->get('convert/queue/status', [ConvertController::class, 'queueStatus']);

// Download
$router->get('download/{id}', [ConvertController::class, 'download']);
$router->post('download/zip', [ConvertController::class, 'downloadZip']);

// History
$router->get('history', [HistoryController::class, 'index']);
$router->get('history/{id}', [HistoryController::class, 'show']);
$router->delete('history/{id}', [HistoryController::class, 'delete']);
$router->delete('history', [HistoryController::class, 'deleteAll']);

// Dashboard
$router->get('dashboard', [DashboardController::class, 'stats']);

// Settings
$router->get('settings', [SettingsController::class, 'index']);
$router->put('settings', [SettingsController::class, 'update']);
$router->post('settings', [SettingsController::class, 'update']); // fallback for clients without PUT

// Health check
$router->get('health', function () {
    \App\Core\Response::success([
        'status'  => 'ok',
        'version' => APP_VERSION,
        'time'    => date('c'),
    ]);
});

// Dispatch
$method = $_SERVER['REQUEST_METHOD'];
$route = $_GET['route'] ?? '';

// Fallback: derive route from REQUEST_URI
if ($route === '') {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if (preg_match('#/api/(.*)$#', parse_url($uri, PHP_URL_PATH) ?? '', $m)) {
        $route = $m[1];
    }
}

try {
    $router->dispatch($method, $route);
} catch (Throwable $e) {
    $message = APP_DEBUG ? $e->getMessage() : 'Internal server error';
    error_log('[API] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    \App\Core\Response::error($message, 500);
}
