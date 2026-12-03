<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

// Normalizar SCRIPT_NAME cuando Apache sirve la app en un subdirectorio vía .htaccess raíz (ej. http://localhost/edenti/)
if (
    isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI'])
    && str_ends_with($_SERVER['SCRIPT_NAME'], '/public/index.php')
) {
    $baseDir = substr($_SERVER['SCRIPT_NAME'], 0, -strlen('/public/index.php'));
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

    if (
        $baseDir !== ''
        && ($requestPath === $baseDir || str_starts_with($requestPath, $baseDir.'/'))
        && ! str_starts_with($requestPath, $baseDir.'/public/')
        && $requestPath !== $baseDir.'/public'
    ) {
        $_SERVER['SCRIPT_NAME'] = $baseDir.'/index.php';
        $_SERVER['PHP_SELF'] = $baseDir.'/index.php';
    }
}

$app->handleRequest(Request::capture());
