#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Restaura una versión anterior de los datos.
 *   php bin/rollback.php            lista las versiones guardadas
 *   php bin/rollback.php VERSION    restaura esa versión como vigente
 */

use Insef\App;

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$refresh = (new App($config))->refresh();

if (!isset($argv[1])) {
    echo "Versiones disponibles (la más reciente primero):\n";
    foreach ($refresh->history() as $v) {
        echo "  {$v}\n";
    }
    exit(0);
}
try {
    $refresh->rollback($argv[1]);
    echo "Versión {$argv[1]} restaurada como vigente.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
