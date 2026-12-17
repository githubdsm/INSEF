<?php

declare(strict_types=1);

/**
 * Punto de arranque común para la API, los scripts de bin/ y las pruebas.
 * Devuelve la configuración de la aplicación.
 */

use Insef\Config\AppConfig;
use Insef\Config\Env;

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';

if (!is_file($autoload)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Dependencias no instaladas. Ejecute: composer install --no-dev\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo '{"error":"SETUP","message":"El sistema no está instalado completamente."}';
    exit;
}

require $autoload;

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

Env::load($root . '/.env');
date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Mexico_City'));

$config = new AppConfig($root);
$config->ensureDirectories();

return $config;
