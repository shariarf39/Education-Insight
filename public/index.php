<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Sub-folder install support: when the site is reached through the project root
// (e.g. http://localhost/Client_project/Education_Insight/ → rewritten to /public by the
// root .htaccess), tell Laravel the real base path so routes and URLs don't contain /public.
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI'])) {
    $publicDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');      // /…/Education_Insight/public
    $projectDir = rtrim(str_replace('\\', '/', dirname($publicDir)), '/');                 // /…/Education_Insight
    if (basename($publicDir) === 'public' && ! str_starts_with($_SERVER['REQUEST_URI'], $publicDir.'/')
        && ($projectDir === '' || str_starts_with($_SERVER['REQUEST_URI'], $projectDir.'/') || $_SERVER['REQUEST_URI'] === $projectDir)) {
        $_SERVER['SCRIPT_NAME'] = $projectDir.'/index.php';
        $_SERVER['PHP_SELF'] = $projectDir.'/index.php';
    }
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
