<?php

declare(strict_types=1);

// Inicialización común de la API. No se debe invocar directamente.
if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(404);
    exit;
}

use Insef\App;
use Insef\Http\Http;

$config = require dirname(__DIR__, 2) . '/src/bootstrap.php';
$app = new App($config);

set_exception_handler(static function (Throwable $e) use ($app): void {
    $app->log->error('api.unhandled', ['type' => $e::class, 'message' => $e->getMessage(), 'file' => basename($e->getFile()), 'line' => $e->getLine()]);
    Http::error(500, 'SERVER_ERROR', 'Ocurrió un error interno. Quedó registrado en el log del servidor.');
});

return $app;
