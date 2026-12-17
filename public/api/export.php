<?php

declare(strict_types=1);

// POST: convierte a .xlsx la tabla que el usuario ve (filas ya filtradas en el navegador).
// No recalcula nada: así el archivo coincide siempre con la pantalla.

use Insef\Http\Http;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** @var Insef\App $app */
$app = require __DIR__ . '/_init.php';
Http::requireMethod('POST');
Http::startSession($app->config);
Http::requireCsrf();
session_write_close();

$body = Http::jsonBody(8 * 1024 * 1024);
$columns = $body['columns'] ?? null;
$rows = $body['rows'] ?? null;
if (!is_array($columns) || !is_array($rows) || count($columns) === 0 || count($columns) > 40 || count($rows) > 100000) {
    Http::error(400, 'BAD_REQUEST', 'Tabla no válida para exportar.');
}

$cell = static function (mixed $v): string|int|float|null {
    if (is_int($v) || is_float($v) || $v === null) {
        return $v;
    }
    $s = mb_substr((string) $v, 0, 500);
    // Evita inyección de fórmulas al abrir el archivo en Excel.
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
};

$title = mb_substr(trim((string) ($body['title'] ?? 'Exportación')), 0, 120);
$filename = preg_replace('/[^A-Za-z0-9 _\-]/', '', (string) ($body['filename'] ?? 'insef')) ?: 'insef';
$filename = mb_substr($filename, 0, 80) . '.xlsx';

Http::securityHeaders();
$writer = new Writer();
$writer->openToBrowser($filename);
$bold = (new Style())->setFontBold();
$writer->addRow(Row::fromValues([$cell($title)], $bold));
$writer->addRow(Row::fromValues(['Generado: ' . date('d/m/Y H:i')]));
foreach ((array) ($body['filters'] ?? []) as $f) {
    if (is_array($f) && count($f) === 2) {
        $writer->addRow(Row::fromValues([$cell((string) $f[0]), $cell((string) $f[1])]));
    }
}
$writer->addRow(Row::fromValues([]));
$writer->addRow(Row::fromValues(array_map($cell, $columns), $bold));
foreach ($rows as $r) {
    if (is_array($r)) {
        $writer->addRow(Row::fromValues(array_map($cell, array_slice(array_values($r), 0, count($columns)))));
    }
}
$writer->close();
