<?php
/**
 * Frontend Entry Point — page router
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$page = $_GET['page'] ?? 'home';
$page = preg_replace('/[^a-z0-9\-_]/', '', strtolower($page));

$allowed = ['home', 'converter', 'history', 'settings', 'about', 'dashboard', 'manual'];
if (!in_array($page, $allowed, true)) {
    $page = 'home';
}

$pageTitles = [
    'home'      => 'Home',
    'converter' => 'Converter',
    'history'   => 'History',
    'settings'  => 'Settings',
    'about'     => 'About',
    'dashboard' => 'Dashboard',
    'manual'    => 'User Manual',
];

$currentPage = $page;
$pageTitle = $pageTitles[$page] ?? 'Home';
$viewFile = __DIR__ . '/views/pages/' . $page . '.php';

if (!file_exists($viewFile)) {
    $viewFile = __DIR__ . '/views/pages/home.php';
    $currentPage = 'home';
    $pageTitle = 'Home';
}

require __DIR__ . '/views/layouts/main.php';
