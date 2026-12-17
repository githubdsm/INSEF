<?php

declare(strict_types=1);

use Insef\Http\Http;

/** @var Insef\App $app */
$app = require dirname(__DIR__) . '/_init.php';
Http::requireMethod('POST');
Http::startSession($app->config);
Http::requireCsrf();
$app->auth()->logout();
Http::json(['ok' => true, 'csrf' => Http::csrfToken()]);
