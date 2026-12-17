<?php

declare(strict_types=1);

namespace Insef\Storage;

use RuntimeException;

final class JsonStore
{
    /**
     * @param mixed $default
     * @return mixed
     */
    public static function read(string $path, mixed $default = null): mixed
    {
        if (!is_file($path)) {
            return $default;
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return $default;
        }
        try {
            return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $default;
        }
    }

    /**
     * Escritura atómica: archivo temporal en la misma carpeta, fsync y rename().
     * Quien lea el archivo ve la versión anterior completa o la nueva completa, nunca una mezcla.
     */
    public static function writeAtomic(string $path, mixed $data): void
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        self::writeRawAtomic($path, $json);
    }

    public static function writeRawAtomic(string $path, string $content): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear la carpeta de almacenamiento.');
        }
        $tmp = $dir . '/.' . basename($path) . '.tmp-' . bin2hex(random_bytes(4));
        $fh = @fopen($tmp, 'xb');
        if ($fh === false) {
            throw new RuntimeException('No se pudo escribir en el almacenamiento.');
        }
        try {
            if (fwrite($fh, $content) !== strlen($content)) {
                throw new RuntimeException('Escritura incompleta en el almacenamiento.');
            }
            fflush($fh);
            if (function_exists('fsync')) {
                @fsync($fh);
            }
        } finally {
            fclose($fh);
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException('No se pudo publicar el archivo de datos.');
        }
    }
}
