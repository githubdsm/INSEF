<?php

declare(strict_types=1);

namespace Insef\Validation;

use Insef\Schema\HeaderNormalizer;

/** Reglas de negocio confirmadas: duplicados, conciliación de porcentajes, acumulados y conceptos nuevos. */
final class BusinessRules
{
    /**
     * @param array<string,mixed> $schema
     * @param array<string,string> $knownConcepts
     */
    public function __construct(private readonly array $schema, private readonly array $knownConcepts)
    {
    }

    /** @param array<string,array<string,mixed>> $sheets */
    public function check(array $sheets, Issues $issues): void
    {
        foreach ($this->schema['sheets'] as $key => $def) {
            if (isset($sheets[$key])) {
                $this->duplicates($key, $def['key'], $sheets[$key], $issues);
            }
        }
        foreach ($this->schema['shares'] ?? [] as $rule) {
            if (isset($sheets[$rule['sheet']])) {
                $this->shares($rule, $sheets[$rule['sheet']], $issues);
            }
        }
        foreach ($this->schema['cumulative'] ?? [] as $rule) {
            if (isset($sheets[$rule['sheet']])) {
                $this->cumulative($rule, $sheets[$rule['sheet']], $issues);
            }
        }
        if (isset($sheets['bancos'])) {
            $this->concepts($sheets['bancos'], $issues);
        }
    }

    /** @param array<string,mixed> $sheet */
    private function idx(array $sheet, string $field): int
    {
        $i = array_search($field, $sheet['fields'], true);
        if ($i === false) {
            throw new \LogicException('Campo desconocido: ' . $field);
        }
        return $i;
    }

    /**
     * @param list<string> $key
     * @param array<string,mixed> $sheet
     */
    private function duplicates(string $sheetKey, array $key, array $sheet, Issues $issues): void
    {
        $cols = array_map(fn (string $f): int => $this->idx($sheet, $f), $key);
        $seen = [];
        foreach ($sheet['rows'] as $n => $row) {
            $k = implode("\x1F", array_map(static fn (int $c): string => (string) $row[$c], $cols));
            if (isset($seen[$k])) {
                $issues->add(Issues::WARNING, $sheetKey, 'DUPLICATE_KEY',
                    'Registro duplicado (' . implode(' + ', $key) . '): se reporta, no se elimina', $sheet['excelRows'][$n]);
            }
            $seen[$k] = true;
        }
    }

    /**
     * @param array<string,mixed> $rule
     * @param array<string,mixed> $sheet
     */
    private function shares(array $rule, array $sheet, Issues $issues): void
    {
        $tol = (float) ($this->schema['shareTolerance'] ?? 0.005);
        $pi = $this->idx($sheet, $rule['field']);
        $vi = $this->idx($sheet, $rule['value']);
        $gi = array_map(fn (string $f): int => $this->idx($sheet, $f), $rule['group']);
        $totals = [];
        foreach ($sheet['rows'] as $row) {
            $g = implode("\x1F", array_map(static fn (int $c): string => (string) $row[$c], $gi));
            $totals[$g] = ($totals[$g] ?? 0) + (is_numeric($row[$vi]) ? $row[$vi] : 0);
        }
        foreach ($sheet['rows'] as $n => $row) {
            $g = implode("\x1F", array_map(static fn (int $c): string => (string) $row[$c], $gi));
            if ($row[$pi] === null || $row[$vi] === null || $totals[$g] == 0) {
                continue;
            }
            $calc = $row[$vi] / $totals[$g];
            if (abs($row[$pi] - $calc) > $tol) {
                $issues->add(Issues::WARNING, $rule['sheet'], 'PCT_MISMATCH',
                    'No coincide con la definición: ' . $rule['label'] . '. Se muestra el valor del archivo', $sheet['excelRows'][$n]);
            }
        }
    }

    /**
     * @param array<string,mixed> $rule
     * @param array<string,mixed> $sheet
     */
    private function cumulative(array $rule, array $sheet, Issues $issues): void
    {
        $fi = $this->idx($sheet, $rule['field']);
        $mi = $this->idx($sheet, 'mes');
        $si = array_map(fn (string $f): int => $this->idx($sheet, $f), $rule['series']);
        $series = [];
        foreach ($sheet['rows'] as $n => $row) {
            $s = implode("\x1F", array_map(static fn (int $c): string => (string) $row[$c], $si));
            $series[$s][] = [$row[$mi], $row[$fi], $sheet['excelRows'][$n]];
        }
        foreach ($series as $points) {
            usort($points, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
            $prev = null;
            foreach ($points as [$mes, $value, $excelRow]) {
                if ($value === null) {
                    continue;
                }
                if ($prev !== null && $value < $prev) {
                    $issues->add(Issues::WARNING, $rule['sheet'], 'ACUM_DECREASE',
                        'El acumulado del año es menor que el del mes anterior', $excelRow);
                }
                $prev = $value;
            }
        }
    }

    /** @param array<string,mixed> $sheet */
    private function concepts(array $sheet, Issues $issues): void
    {
        $known = array_map([HeaderNormalizer::class, 'key'], array_values($this->knownConcepts));
        $ci = $this->idx($sheet, 'concepto');
        $reported = [];
        foreach ($sheet['rows'] as $n => $row) {
            $name = (string) $row[$ci];
            if (!in_array(HeaderNormalizer::key($name), $known, true) && !isset($reported[$name])) {
                $reported[$name] = true;
                $issues->add(Issues::INFO, 'bancos', 'NEW_CONCEPT',
                    'Concepto nuevo sin fórmula: "' . $name . '". Se muestra su total, pero no entra en ninguna tasa', $sheet['excelRows'][$n]);
            }
        }
    }
}
