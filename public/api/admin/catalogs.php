<?php

declare(strict_types=1);

// POST: guarda equivalencias (solo administrador).

use Insef\Catalog\CatalogConflictException;
use Insef\Http\Http;

/** @var Insef\App $app */
$app = require dirname(__DIR__) . '/_init.php';
Http::requireMethod('POST');
Http::startSession($app->config);
Http::requireCsrf();
if (!$app->auth()->isAdmin()) {
    Http::error(401, 'UNAUTHORIZED', 'Inicie sesión como administrador.');
}

$body = Http::jsonBody(512 * 1024);
try {
    $saved = $app->catalogs()->save((array) ($body['entries'] ?? []), (int) ($body['baseVersion'] ?? -1), 'Administrador');
} catch (CatalogConflictException $e) {
    Http::error(409, 'CONFLICT', $e->getMessage());
} catch (InvalidArgumentException $e) {
    Http::error(422, 'INVALID', $e->getMessage());
}
Http::json(['ok' => true, 'version' => $saved['version'], 'updatedAt' => $saved['updatedAt'], 'updatedBy' => $saved['updatedBy'], 'entries' => $saved['entries']]);
