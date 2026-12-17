#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Verifica la instalación sin mostrar ningún valor secreto.
 *   php bin/check-env.php          revisión local
 *   php bin/check-env.php --graph  además prueba la conexión con SharePoint
 */

use Insef\Config\AppConfig;
use Insef\Config\Env;
use Insef\Source\SharePointSource;

/** @var AppConfig $config */
$config = require dirname(__DIR__) . '/src/bootstrap.php';
$ok = true;
$line = static function (bool $pass, string $text) use (&$ok): void {
    $ok = $ok && $pass;
    echo ($pass ? '  OK    ' : '  FALTA ') . $text . "\n";
};

echo "PHP y extensiones\n";
$line(PHP_VERSION_ID >= 80200, 'PHP ' . PHP_VERSION . ' (se requiere 8.2 o superior)');
foreach (['curl', 'dom', 'fileinfo', 'json', 'mbstring', 'openssl', 'xmlreader', 'zip'] as $ext) {
    $line(extension_loaded($ext), 'extensión ' . $ext);
}

echo "\nAlmacenamiento ({$config->storage})\n";
foreach (['data', 'catalogs', 'logs', 'reports', 'locks', 'state', 'tmp', 'sessions'] as $d) {
    $line(is_dir($config->path($d)) && is_writable($config->path($d)), $d . '/ con permiso de escritura');
}
$line(!str_starts_with(realpath($config->storage) ?: '', realpath($config->root . '/public') ?: '///'), 'storage/ fuera de la carpeta pública');

echo "\nVariables de .env (solo se revisa que existan)\n";
foreach (['APP_ENV', 'APP_BASE_PATH', 'ADMIN_PASSWORD_HASH', ...AppConfig::GRAPH_KEYS] as $k) {
    $line(Env::has($k), $k);
}
$line(str_starts_with((string) Env::get('ADMIN_PASSWORD_HASH', ''), '$argon2') || str_starts_with((string) Env::get('ADMIN_PASSWORD_HASH', ''), '$2y$'), 'ADMIN_PASSWORD_HASH tiene formato de hash');
$envFile = $config->root . '/.env';
if (is_file($envFile)) {
    $perms = fileperms($envFile) & 0777;
    $line(($perms & 0007) === 0, '.env no es legible por otros usuarios (permisos ' . decoct($perms) . ')');
}

if (in_array('--graph', $argv, true)) {
    echo "\nConexión con SharePoint\n";
    try {
        $file = SharePointSource::fromEnv()->fetch($config->path('tmp'), $config->maxFileBytes);
        $line(true, 'descarga de "' . $file->name . '" (' . number_format($file->size) . ' bytes)');
        @unlink($file->path);
    } catch (Throwable $e) {
        $line(false, $e->getMessage());
    }
}

echo $ok ? "\nTodo en orden.\n" : "\nHay puntos por corregir.\n";
exit($ok ? 0 : 1);
