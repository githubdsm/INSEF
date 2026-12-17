<?php

declare(strict_types=1);

// GET: descarga el catálogo vigente como respaldo (solo administrador).

use Insef\Http\Http;

/** @var Insef\App $app */
$app = require dirname(__DIR__) . '/_init.php';
Http::requireMethod('GET');
Http::startSession($app->config);
if (!$app->auth()->isAdmin()) {
    Http::error(401, 'UNAUTHORIZED', 'Inicie sesión como administrador.');
}
Http::securityHeaders();
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="catalogos-insef-' . date('Ymd-His') . '.json"');
echo json_encode($app->catalogs()->load(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
