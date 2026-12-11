<?php

declare(strict_types=1);

use App\App;
use App\Core\Env;
use App\Core\Request;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

// The PHP built-in server (local development) serves existing files itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && realpath($file) !== __FILE__) {
        return false;
    }
}

(new App($root, Env::fromFile($root . '/.env')))->handle(Request::fromGlobals())->send();
