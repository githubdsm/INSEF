<?php

declare(strict_types=1);

namespace Insef\Validation;

use Insef\Schema\HeaderNormalizer;

/**
 * Convierte el libro leído en el conjunto de datos normalizado y registra los hallazgos.
 * No modifica códigos de origen, no convierte vacíos en cero y no elimina duplicados.
 */
final class WorkbookProcessor
{
    private const MESSAGES = [
        'INVALID_YEAR' => 'Año no reconocido: la fila se excluye',
        'INVALID_MONTH' => 'Mes no reconocido: la fila se excluye',
        'DATE_AS_YEAR' => 'Año capturado como fecha: se tomó el año',
        'DATE_AS_MONTH' => 'Mes capturado como fecha: se tomó el mes',
        'INVALID_NUMBER' => 'Valor no numérico en una métrica: se muestra N/D',
        'NUMBER_AS_TEXT' => 'Número guardado como texto: se convirtió',
        'PERCENT_AS_TEXT' => 'Porcentaje escrito con %: se convirtió a escala 0 a 1',
        'PERCENT_OUT_OF_RANGE' => 'Porcentaje fuera de 0 a 1 (¿se capturó 32 en lugar de 0.32?): se muestra como viene',
        'NON_INTEGER' => 'Cantidad con decimales donde se esperaba un entero',
    ];

    private const LEVELS = [
        'INVALID_YEAR' => Issues::WARNING,
        'INVALID_MONTH' => Issues::WARNING,
        'INVALID_NUMBER' => Issues::WARNING,
        'PERCENT_OUT_OF_RANGE' => Issues::WARNING,
        'NON_INTEGER' => Issues::WARNING,
    ];

    /** @param array<string,mixed> $schema */
    public function __construct(private readonly array $schema)
    {
    }

    /**
     * @param array<string,list<list<mixed>>> $workbook
     * @return array{sheets: array<string,array<string,mixed>>, issues: Issues, stats: array<string,array<string,int>>}
     */
    public function process(array $workbook, array $knownConcepts = []): array
    {
        $issues = new Issues((int) ($this->schema['limits']['maxRowsPerIssue'] ?? 50));
        $sheets = [];
        $stats = [];

        $byKey = [];
        foreach ($workbook as $name => $rows) {
            $byKey[HeaderNormalizer::key($name)] = $name;
        }
        $used = [];

        foreach ($this->schema['sheets'] as $sheetKey => $def) {
            $found = null;
            foreach ($def['names'] as $candidate) {
                $k = HeaderNormalizer::key($candidate);
                if (isset($byKey[$k])) {
                    $found = $byKey[$k];
                    break;
                }
            }
            if ($found === null) {
                $issues->add(Issues::CRITICAL, $sheetKey, 'SHEET_MISSING', 'No se encontró la pestaña "' . $def['label'] . '"');
                continue;
            }
            $used[$found] = true;
            $result = $this->processSheet($sheetKey, $def, $workbook[$found], $issues);
            if ($result !== null) {
                $sheets[$sheetKey] = $result['sheet'];
                $stats[$sheetKey] = $result['stats'];
            }
        }

        foreach ($workbook as $name => $_) {
            if (!isset($used[$name])) {
                $issues->add(Issues::INFO, null, 'EXTRA_SHEET', 'Pestaña adicional ignorada: "' . $name . '"');
            }
        }

        if (!$issues->hasCritical()) {
            (new BusinessRules($this->schema, $knownConcepts))->check($sheets, $issues);
        }

        return ['sheets' => $sheets, 'issues' => $issues, 'stats' => $stats];
    }

    /**
     * @param array<string,mixed> $def
     * @param list<list<mixed>> $rows
     * @return array{sheet: array<string,mixed>, stats: array<string,int>}|null
     */
    private function processSheet(string $sheetKey, array $def, array $rows, Issues $issues): ?array
    {
        // Encabezado = primer renglón con contenido.
        $headerIndex = null;
        foreach ($rows as $i => $row) {
            if ($this->rowHasContent($row)) {
                $headerIndex = $i;
                break;
            }
        }
        if ($headerIndex === null) {
            $issues->add(Issues::CRITICAL, $sheetKey, 'SHEET_EMPTY', 'La pestaña "' . $def['label'] . '" está vacía');
            return null;
        }

        $headerKeys = [];
        foreach ($rows[$headerIndex] as $col => $h) {
            if (!ValueParser::isBlank($h)) {
                $headerKeys[$col] = HeaderNormalizer::key($h);
            }
        }

        $colMap = [];
        $expectedKeys = [];
        foreach ($def['columns'] as $c) {
            $accepted = array_map([HeaderNormalizer::class, 'key'], array_merge([$c['header']], $c['aliases'] ?? []));
            $matches = array_keys(array_filter($headerKeys, static fn (string $k): bool => in_array($k, $accepted, true)));
            $expectedKeys = array_merge($expectedKeys, $accepted);
            if (count($matches) === 0) {
                $issues->add(Issues::CRITICAL, $sheetKey, 'HEADER_MISSING', 'Falta la columna "' . $c['header'] . '"');
            } elseif (count($matches) > 1) {
                $issues->add(Issues::CRITICAL, $sheetKey, 'HEADER_AMBIGUOUS', 'La columna "' . $c['header'] . '" aparece más de una vez');
            } else {
                $colMap[$c['field']] = $matches[0];
                if ($headerKeys[$matches[0]] !== HeaderNormalizer::key($c['header'])) {
                    $issues->add(Issues::INFO, $sheetKey, 'HEADER_ALIAS', 'Encabezado reconocido con otra escritura: "' . $c['header'] . '"');
                }
            }
        }
        foreach ($headerKeys as $col => $k) {
            if (!in_array($k, $expectedKeys, true)) {
                $issues->add(Issues::INFO, $sheetKey, 'EXTRA_COLUMN', 'Columna adicional ignorada: "' . trim((string) $rows[$headerIndex][$col]) . '"');
            }
        }
        if (count($colMap) !== count($def['columns'])) {
            return null;
        }

        $fields = array_column($def['columns'], 'field');
        $out = [];
        $excelRows = [];
        $stats = ['read' => 0, 'empty' => 0, 'excluded' => 0, 'valid' => 0];

        $total = count($rows);
        for ($i = $headerIndex + 1; $i < $total; $i++) {
            $row = $rows[$i];
            $excelRow = $i + 1;
            if (!$this->rowHasContent($row)) {
                $stats['empty']++;
                continue;
            }
            $stats['read']++;
            $record = [];
            $exclude = false;
            foreach ($def['columns'] as $c) {
                [$value, $code] = ValueParser::parse($row[$colMap[$c['field']]] ?? null, $c['type']);
                if ($code !== null) {
                    $issues->add(self::LEVELS[$code] ?? Issues::INFO, $sheetKey, $code, ($c['header']) . ': ' . (self::MESSAGES[$code] ?? $code), $excelRow);
                }
                if ($value === null && !empty($c['dimension'])) {
                    if ($code === null) {
                        $issues->add(Issues::WARNING, $sheetKey, 'MISSING_DIMENSION', $c['header'] . ': dato vacío en una dimensión, la fila se excluye', $excelRow);
                    }
                    $exclude = true;
                }
                if ($value === null && empty($c['dimension']) && $code === null && in_array($c['type'], ['number', 'integer', 'money', 'percent'], true)) {
                    $issues->add(Issues::WARNING, $sheetKey, 'MISSING_VALUE', $c['header'] . ': valor vacío, se muestra N/D', $excelRow);
                }
                if ($value === null && empty($c['dimension']) && $c['type'] === 'text') {
                    $issues->add(Issues::INFO, $sheetKey, 'MISSING_TEXT', $c['header'] . ': sin dato, se muestra N/D', $excelRow);
                }
                if (!empty($c['nonNegative']) && is_numeric($value) && $value < 0) {
                    $issues->add(Issues::WARNING, $sheetKey, 'NEGATIVE_VALUE', $c['header'] . ': valor negativo inesperado', $excelRow);
                }
                $record[] = $value;
            }
            if ($exclude) {
                $stats['excluded']++;
                continue;
            }
            $out[] = $record;
            $excelRows[] = $excelRow;
            $stats['valid']++;
        }

        if ($stats['empty'] > 0) {
            $issues->add(Issues::INFO, $sheetKey, 'EMPTY_ROWS', $stats['empty'] . ' renglón(es) vacío(s) omitido(s)');
        }
        if ($stats['valid'] === 0) {
            $issues->add(Issues::CRITICAL, $sheetKey, 'SHEET_EMPTY', 'La pestaña "' . $def['label'] . '" no tiene filas válidas');
            return null;
        }

        return [
            'sheet' => ['label' => $def['label'], 'fields' => $fields, 'rows' => $out, 'excelRows' => $excelRows],
            'stats' => $stats,
        ];
    }

    /** @param list<mixed> $row */
    private function rowHasContent(array $row): bool
    {
        foreach ($row as $v) {
            if ($v !== null && !(is_string($v) && trim($v) === '')) {
                return true;
            }
        }
        return false;
    }
}
