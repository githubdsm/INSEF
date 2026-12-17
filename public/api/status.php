<?php

declare(strict_types=1);

// GET: estado de actualización, token CSRF y si la sesión es de administrador.

use Insef\Http\Http;

/** @var Insef\App $app */
$app = require __DIR__ . '/_init.php';
Http::requireMethod('GET');
Http::startSession($app->config);

$refresh = $app->refresh();
$status = $refresh->status();

Http::json([
    'csrf' => Http::csrfToken(),
    'isAdmin' => $app->auth()->isAdmin(),
    'adminConfigured' => $app->auth()->isConfigured(),
    'sourceConfigured' => $app->config->graphConfigured(),
    'running' => $refresh->isRunning(),
    'refreshIntervalSeconds' => $app->config->refreshInterval,
    'retryAfterSeconds' => $refresh->secondsUntilAllowed(),
    'lastSuccess' => $status['lastSuccess'] ?? null,
    'lastAttempt' => $status['lastAttempt'] ?? null,
    'serverTime' => date('c'),
]);
