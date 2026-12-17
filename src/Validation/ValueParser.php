<?php

declare(strict_types=1);

namespace Insef\Validation;

use DateTimeInterface;
use Insef\Schema\HeaderNormalizer;

/**
 * Convierte celdas crudas al tipo esperado sin inventar valores:
 * vacíos, guiones y "N/D" se vuelven null (nunca 0).
 * Devuelve [valor, códigoDeHallazgo|null].
 */
final class ValueParser
{
    private const MONTHS = [
        'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6,
        'julio' => 7, 'agosto' => 8, 'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10,
        'noviembre' => 11, 'diciembre' => 12,
        'ene' => 1, 'feb' => 2, 'mar' => 3, 'abr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'ago' => 8, 'sep' => 9, 'sept' => 9, 'oct' => 10, 'nov' => 11, 'dic' => 12,
    ];

    private const EMPTY_MARKERS = ['', '-', '--', '—', 'n/d', 'nd', 'n/a', 'na', 'null', 'sin dato'];

    public static function isBlank(mixed $v): bool
    {
        if ($v === null) {
            return true;
        }
        if (is_string($v)) {
            return in_array(mb_strtolower(trim($v), 'UTF-8'), self::EMPTY_MARKERS, true);
        }
        return false;
    }

    /** @return array{0:mixed,1:?string} */
    public static function parse(mixed $raw, string $type): array
    {
        if (self::isBlank($raw)) {
            return [null, null];
        }
        return match ($type) {
            'year' => self::year($raw),
            'month' => self::month($raw),
            'code' => self::code($raw),
            'text' => [self::clean((string) (is_float($raw) ? self::floatToString($raw) : $raw)), null],
            'percent' => self::percent($raw),
            'integer' => self::number($raw, true),
            default => self::number($raw, false),
        };
    }

    /** @return array{0:mixed,1:?string} */
    private static function year(mixed $raw): array
    {
        if ($raw instanceof DateTimeInterface) {
            return [(int) $raw->format('Y'), 'DATE_AS_YEAR'];
        }
        [$n] = self::number($raw, true);
        if (is_numeric($n) && (int) $n == $n && $n >= 2000 && $n <= 2100) {
            return [(int) $n, null];
        }
        return [null, 'INVALID_YEAR'];
    }

    /** @return array{0:mixed,1:?string} */
    private static function month(mixed $raw): array
    {
        if ($raw instanceof DateTimeInterface) {
            return [(int) $raw->format('n'), 'DATE_AS_MONTH'];
        }
        if (is_int($raw) || is_float($raw) || (is_string($raw) && ctype_digit(trim($raw)))) {
            $n = (int) $raw;
            return ($n >= 1 && $n <= 12 && (float) $raw == $n) ? [$n, null] : [null, 'INVALID_MONTH'];
        }
        $key = trim(HeaderNormalizer::key($raw), '.');
        return isset(self::MONTHS[$key]) ? [self::MONTHS[$key], null] : [null, 'INVALID_MONTH'];
    }

    /** @return array{0:mixed,1:?string} */
    private static function code(mixed $raw): array
    {
        if (is_float($raw)) {
            $raw = self::floatToString($raw);
        }
        $s = self::clean((string) $raw);
        return [$s === '' ? null : $s, null];
    }

    /** @return array{0:mixed,1:?string} */
    private static function percent(mixed $raw): array
    {
        if (is_string($raw) && str_contains($raw, '%')) {
            [$n, $issue] = self::number(str_replace('%', '', $raw), false);
            return $n === null ? [null, 'INVALID_NUMBER'] : [$n / 100, 'PERCENT_AS_TEXT'];
        }
        [$n, $issue] = self::number($raw, false);
        if ($n !== null && ($n > 1 || $n < 0)) {
            // Se conserva el valor tal cual: nunca se reescala automáticamente.
            return [$n, 'PERCENT_OUT_OF_RANGE'];
        }
        return [$n, $issue];
    }

    /** @return array{0:mixed,1:?string} */
    private static function number(mixed $raw, bool $integer): array
    {
        $issue = null;
        if (is_int($raw) || is_float($raw)) {
            $n = $raw;
        } elseif (is_bool($raw) || $raw instanceof DateTimeInterface) {
            return [null, 'INVALID_NUMBER'];
        } else {
            $s = str_replace(['$', ' ', "\u{00A0}", 'MXN', 'mxn'], '', trim((string) $raw));
            if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $s)) {
                $s = str_replace(',', '', $s);
            }
            if (!preg_match('/^-?\d+(\.\d+)?$/', $s)) {
                return [null, 'INVALID_NUMBER'];
            }
            $n = str_contains($s, '.') ? (float) $s : (int) $s;
            $issue = 'NUMBER_AS_TEXT';
        }
        if (is_float($n) && !is_finite($n)) {
            return [null, 'INVALID_NUMBER'];
        }
        if ($integer && is_float($n)) {
            if (floor($n) == $n) {
                $n = (int) $n;
            } else {
                $issue = 'NON_INTEGER';
            }
        }
        if (is_float($n)) {
            $n = round($n, 6);
        }
        return [$n, $issue];
    }

    private static function clean(string $s): string
    {
        $s = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $s);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    private static function floatToString(float $f): string
    {
        return floor($f) == $f ? (string) (int) $f : (string) $f;
    }
}
