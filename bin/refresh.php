#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Actualización manual desde la terminal (misma lógica que el botón).
 *   php bin/refresh.php                 desde SharePoint
 *   php bin/refresh.php --file=ruta.xlsx  desde un archivo local (pruebas o carga inicial)
 * Ignora el límite de 5 minutos, pero respeta el candado.
 */

use Insef\App;
use Insef\Source\LocalFileSource;
use Insef\Source\SharePointSource;

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$app = new App($config);

$opts = getopt('', ['file:']);
if (isset($opts['file'])) {
    $source = new LocalFileSource((string) $opts['file']);
} elseif ($config->graphConfigured()) {
    $source = SharePointSource::fromEnv();
} else {
    fwrite(STDERR, "Falta configurar SharePoint en .env (o use --file=ruta.xlsx).\n");
    exit(2);
}

try {
    $r = $app->refresh()->run($source, true);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

echo "Resultado: {$r['result']}  (intento {$r['id']})\n";
foreach ($r['counts'] as $sheet => $n) {
    echo "  {$sheet}: {$n} registros\n";
}
foreach ($r['issues'] as $i) {
    $rows = $i['rows'] ? ' — renglones ' . implode(', ', array_slice($i['rows'], 0, 10)) . (count($i['rows']) > 10 ? '…' : '') : '';
    printf("  [%s] %s %s (x%d)%s\n", strtoupper($i['level']), $i['sheet'] ?? '-', $i['message'], $i['count'], $rows);
}
exit($r['result'] === 'failed' ? 1 : 0);
