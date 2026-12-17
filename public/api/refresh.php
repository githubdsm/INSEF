<?php

declare(strict_types=1);

// POST: actualización manual desde SharePoint. Protegida con CSRF, candado y límite de frecuencia.

use Insef\Http\Http;
use Insef\Refresh\RefreshBusyException;
use Insef\Refresh\RefreshTooSoonException;
use Insef\Source\SharePointSource;

/** @var Insef\App $app */
$app = require __DIR__ . '/_init.php';
Http::requireMethod('POST');
Http::startSession($app->config);
Http::requireCsrf();
session_write_close(); // no bloquear la sesión mientras se descarga el archivo

if (!$app->config->graphConfigured()) {
    Http::error(503, 'NOT_CONFIGURED', 'La conexión con SharePoint aún no está configurada en el servidor.');
}

ignore_user_abort(true);
set_time_limit(180);

try {
    $result = $app->refresh()->run(SharePointSource::fromEnv());
} catch (RefreshBusyException $e) {
    Http::error(409, 'BUSY', $e->getMessage());
} catch (RefreshTooSoonException $e) {
    header('Retry-After: ' . $e->retryAfter);
    Http::error(429, 'TOO_SOON', $e->getMessage(), ['retryAfterSeconds' => $e->retryAfter]);
}

Http::json($result, $result['result'] === 'failed' ? 422 : 200);
