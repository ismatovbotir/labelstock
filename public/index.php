<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The home page for guests: a ready copy, sent before Laravel starts (see bootstrap/fast-home.php).
if (! file_exists(__DIR__.'/../storage/framework/down')
    && ($page = (require __DIR__.'/../bootstrap/fast-home.php')($_SERVER, $_COOKIE, __DIR__.'/../storage/framework/home'))) {
    array_map(fn (string $header) => header($header), $page['headers']);
    echo $page['html'];
    exit;
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
