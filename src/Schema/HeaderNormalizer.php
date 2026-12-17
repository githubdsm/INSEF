<?php

declare(strict_types=1);

namespace Insef\Schema;

final class HeaderNormalizer
{
    private const ACCENTS = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
    ];

    /** Clave de comparación: minúsculas, sin acentos y sin ningún espacio. */
    public static function key(mixed $value): string
    {
        $s = trim((string) $value);
        $s = strtr($s, self::ACCENTS);
        $s = mb_strtolower($s, 'UTF-8');
        return (string) preg_replace('/\s+/u', '', $s);
    }
}
