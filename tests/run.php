<?php

declare(strict_types=1);

/**
 * Pruebas del backend sin dependencias adicionales:  php tests/run.php
 * Usa un almacenamiento temporal; no toca storage/ ni SharePoint.
 */

$tmp = sys_get_temp_dir() . '/insef-test-' . bin2hex(random_bytes(4));
putenv('STORAGE_PATH=' . $tmp);
putenv('APP_ENV=test');
putenv('REFRESH_MIN_INTERVAL_SECONDS=300');

/** @var Insef\Config\AppConfig $config */
$config = require dirname(__DIR__) . '/src/bootstrap.php';

use Insef\App;
use Insef\Catalog\CatalogConflictException;
use Insef\Refresh\RefreshTooSoonException;
use Insef\Schema\HeaderNormalizer;
use Insef\Source\LocalFileSource;
use Insef\Storage\JsonStore;
use Insef\Validation\ValueParser;
use Insef\Validation\WorkbookProcessor;

$fails = 0;
$count = 0;
function check(bool $cond, string $name): void
{
    global $fails, $count;
    $count++;
    if (!$cond) {
        $fails++;
        echo "  FALLA  {$name}\n";
    }
}

$fixture = __DIR__ . '/fixtures/historial-ejemplo.xlsx';
$app = new App($config);

// --- Normalización y tipos ---
check(HeaderNormalizer::key(' Bróker ') === HeaderNormalizer::key('BROKER'), 'encabezado Bróker = BROKER');
check(HeaderNormalizer::key('%  Ventas mes') === HeaderNormalizer::key('% Ventas mes'), 'dobles espacios en encabezado');
check(ValueParser::parse('ENERO', 'month') === [1, null], 'mes ENERO');
check(ValueParser::parse('Dic', 'month') === [12, null], 'mes Dic');
check(ValueParser::parse(7, 'month') === [7, null], 'mes numérico');
check(ValueParser::parse('Mes 13', 'month')[1] === 'INVALID_MONTH', 'mes inválido');
check(ValueParser::parse('-', 'number') === [null, null], 'guion = vacío (no cero)');
check(ValueParser::parse('', 'money') === [null, null], 'vacío = null');
check(ValueParser::parse('1,234.50', 'money') === [1234.5, 'NUMBER_AS_TEXT'], 'número como texto');
check(ValueParser::parse('32%', 'percent') === [0.32, 'PERCENT_AS_TEXT'], 'porcentaje con signo');
check(ValueParser::parse(32, 'percent') === [32, 'PERCENT_OUT_OF_RANGE'], 'porcentaje fuera de rango no se reescala');
check(ValueParser::parse(0.32, 'percent') === [0.32, null], 'porcentaje decimal');
check(ValueParser::parse(12.5, 'integer')[1] === 'NON_INTEGER', 'entero con decimales');
check(ValueParser::parse(2026.0, 'year') === [2026, null], 'año desde float');

// --- Libro sin una pestaña → crítico ---
$p = (new WorkbookProcessor($config->schema()))->process(['Bancos' => [['Año', 'Mes', 'Banco', 'Marca', 'Concepto', 'Cifras', 'Broker'], [2026, 'ENERO', 'B1', 'M1', 'X', 1, 'BRO1']]]);
check($p['issues']->hasCritical(), 'pestañas faltantes = crítico');
$p = (new WorkbookProcessor($config->schema()))->process(['Bancos' => [['Año', 'Mes', 'Banco', 'Marca', 'Concepto', 'Cifras']]]);
$codes = array_column($p['issues']->all(), 'code');
check(in_array('HEADER_MISSING', $codes, true), 'encabezado faltante = crítico');

// --- Archivo de ejemplo completo ---
$r = $app->refresh()->run(new LocalFileSource($fixture), true);
check($r['result'] === 'warnings', 'resultado con advertencias');
check($r['counts'] === ['bancos' => 30, 'creditos' => 51, 'seguros' => 120, 'bhbb' => 80], 'conteos 30/51/120/80');
$byCode = [];
foreach ($r['issues'] as $i) {
    $byCode[$i['code']][] = $i;
}
check(!isset($byCode['DUPLICATE_KEY']), 'sin duplicados en el ejemplo');
check(count($byCode['ACUM_DECREASE'] ?? []) === 1 && $byCode['ACUM_DECREASE'][0]['count'] === 42, 'acumulado que baja: 42');
$pct = array_values(array_filter($byCode['PCT_MISMATCH'] ?? [], static fn ($i) => $i['sheet'] === 'seguros'));
check(count($pct) === 1 && $pct[0]['count'] === 3 && str_contains($pct[0]['message'], 'Acumulado'), '% acumulado no cuadra en 3 renglones');
check(!array_filter($byCode['PCT_MISMATCH'] ?? [], static fn ($i) => $i['sheet'] === 'bhbb'), '% siniestros atendidos cuadra');
check(!array_filter($byCode['PCT_MISMATCH'] ?? [], static fn ($i) => str_contains($i['message'], 'Ventas mes')), '% ventas mes cuadra (incluye fórmula =G74/40)');
check(($byCode['MISSING_TEXT'][0]['count'] ?? 0) === 11, '11 créditos sin plan');

$data = JsonStore::read($config->dataFile());
check(is_array($data) && $data['version'] === $r['version'], 'versión vigente publicada');
$seg = $data['sheets']['seguros'];
$iMes = array_search('pctMes', $seg['fields'], true);
$found = false;
foreach ($seg['rows'] as $n => $row) {
    if ($seg['excelRows'][$n] === 74) {
        $found = abs($row[$iMes] - 0.775) < 1e-9;
    }
}
check($found, 'celda con fórmula usa el valor calculado (0.775)');
$cre = $data['sheets']['creditos'];
$iEng = array_search('engPct', $cre['fields'], true);
check(count(array_filter($cre['rows'], static fn ($row) => $row[$iEng] === null)) === 4, 'vacíos se guardan como null, no cero');

// --- Límite de frecuencia y conservación de la última versión válida ---
$tooSoon = false;
try {
    $app->refresh()->run(new LocalFileSource($fixture));
} catch (RefreshTooSoonException) {
    $tooSoon = true;
}
check($tooSoon, 'límite de 5 minutos');
$bad = $tmp . '/no-es-excel.xlsx';
file_put_contents($bad, 'texto');
$r2 = $app->refresh()->run(new LocalFileSource($bad), true);
check($r2['result'] === 'failed', 'archivo inválido = fallido');
check((JsonStore::read($config->dataFile())['version'] ?? '') === $r['version'], 'falla no reemplaza la versión vigente');
$status = $app->refresh()->status();
check($status['lastAttempt']['result'] === 'failed' && $status['lastSuccess']['version'] === $r['version'], 'estado distingue último intento y última exitosa');

// --- Catálogos ---
$cat = $app->catalogs();
check($cat->load()['entries']['programa']['BtoH'] === 'Back to Home', 'BtoH por defecto');
$saved = $cat->save(['banco' => ['B1' => 'Banco Uno'], 'programa' => ['BtoH' => 'Back to Home', 'BtoB' => 'Back to Brand']], 0, 'Administrador');
check($saved['version'] === 1, 'catálogo guardado v1');
$conflict = false;
try {
    $cat->save(['banco' => []], 0, 'Administrador');
} catch (CatalogConflictException) {
    $conflict = true;
}
check($conflict, 'conflicto de versión detectado');
$dup = false;
try {
    $cat->save(['banco' => ['B1' => 'Igual', 'B2' => 'igual']], 1, 'Administrador');
} catch (InvalidArgumentException) {
    $dup = true;
}
check($dup, 'nombre repetido en la misma dimensión se rechaza');
$cat->save(['banco' => ['B1' => 'Banco Uno', 'B2' => 'Banco Dos']], 1, 'Administrador');
check(count(glob($tmp . '/catalogs/backups/*.json') ?: []) === 1, 'respaldo creado antes de sobrescribir');
check($cat->load()['version'] === 2 && $cat->load()['entries']['banco']['B2'] === 'Banco Dos', 'catálogo v2 guardado');

// --- Limpieza ---
exec('rm -rf ' . escapeshellarg($tmp));
echo $fails === 0 ? "OK: {$count} pruebas\n" : "{$fails} de {$count} pruebas fallaron\n";
exit($fails === 0 ? 0 : 1);
