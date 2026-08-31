<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

define('APP_ENV', env('APP_ENV', 'production'));
define('APP_NAME', env('APP_NAME', 'ABV CRM'));
define('APP_URL', rtrim(env('APP_URL', ''), '/'));
define('APP_SECRET', env('APP_SECRET', ''));

define('DB_HOST', env('DB_HOST', ''));
define('DB_PORT', env('DB_PORT', '5432'));
define('DB_NAME', env('DB_NAME', 'postgres'));
define('DB_USER', env('DB_USER', 'postgres'));
define('DB_PASSWORD', env('DB_PASSWORD', ''));
define('DB_SSLMODE', env('DB_SSLMODE', 'require'));

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

date_default_timezone_set('America/Sao_Paulo');
