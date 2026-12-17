<?php

declare(strict_types=1);

// GET: equivalencias código → nombre (solo lectura, público).

use Insef\Catalog\CatalogService;
use Insef\Http\Http;

/** @var Insef\App $app */
$app = require __DIR__ . '/_init.php';
Http::requireMethod('GET');

$cat = $app->catalogs()->load();
Http::json([
    'version' => $cat['version'],
    'updatedAt' => $cat['updatedAt'],
    'updatedBy' => $cat['updatedBy'],
    'dimensions' => CatalogService::DIMENSIONS,
    'entries' => $cat['entries'],
]);
