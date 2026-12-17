<?php

declare(strict_types=1);

// Imprime el JSON que generaría el backend para el Excel de ejemplo (lo usan las pruebas de JavaScript).

$tmp = sys_get_temp_dir() . '/insef-fx-' . bin2hex(random_bytes(4));
putenv('STORAGE_PATH=' . $tmp);
$config = require dirname(__DIR__) . '/src/bootstrap.php';
(new Insef\App($config))->refresh()->run(new Insef\Source\LocalFileSource(__DIR__ . '/fixtures/historial-ejemplo.xlsx'), true);
readfile($config->dataFile());
exec('rm -rf ' . escapeshellarg($tmp));
