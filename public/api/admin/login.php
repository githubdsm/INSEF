<?php

declare(strict_types=1);

use Insef\Http\Http;

/** @var Insef\App $app */
$app = require dirname(__DIR__) . '/_init.php';
Http::requireMethod('POST');
Http::startSession($app->config);
Http::requireCsrf();

$body = Http::jsonBody(4096);
$result = $app->auth()->login((string) ($body['password'] ?? ''), Http::clientIp());

if ($result['ok']) {
    Http::json(['ok' => true, 'csrf' => Http::csrfToken()]);
}
match ($result['reason'] ?? '') {
    'locked' => Http::error(423, 'LOCKED', 'Demasiados intentos. Espere ' . (int) ceil(($result['retryAfter'] ?? 900) / 60) . ' minutos.'),
    'not_configured' => Http::error(503, 'NOT_CONFIGURED', 'La contraseña de administrador no está configurada en el servidor.'),
    default => Http::error(401, 'INVALID', 'Contraseña incorrecta.'),
};
