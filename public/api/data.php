<?php

declare(strict_types=1);

// GET: datos vigentes (JSON generado en la última actualización válida).

use Insef\Http\Http;

/** @var Insef\App $app */
$app = require __DIR__ . '/_init.php';
Http::requireMethod('GET');

$file = $app->config->dataFile();
if (!is_file($file)) {
    Http::error(404, 'NO_DATA', 'Aún no hay datos. Presione “Actualizar información”.');
}

clearstatcache(true, $file);
$etag = '"' . md5(filemtime($file) . '-' . filesize($file)) . '"';
Http::securityHeaders(true);
header('Cache-Control: no-cache');
header('ETag: ' . $etag);
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Content-Length: ' . filesize($file));
readfile($file);
