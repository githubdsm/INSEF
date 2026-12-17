<?php

declare(strict_types=1);

// GET ?id=...: reporte de validación de un intento de actualización (sin datos sensibles).

use Insef\Http\Http;
use Insef\Storage\JsonStore;

/** @var Insef\App $app */
$app = require __DIR__ . '/_init.php';
Http::requireMethod('GET');

$id = (string) ($_GET['id'] ?? '');
if (!preg_match('/^\d{8}-\d{6}-[a-f0-9]{6}$/', $id)) {
    Http::error(400, 'BAD_REQUEST', 'Identificador no válido.');
}
$report = JsonStore::read($app->config->path('reports/' . $id . '.json'));
if (!is_array($report)) {
    Http::error(404, 'NOT_FOUND', 'El reporte ya no existe.');
}
Http::json($report);
