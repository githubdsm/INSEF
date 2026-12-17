<?php

declare(strict_types=1);

namespace Insef\Source;

use RuntimeException;

/** Fuente para pruebas y carga inicial desde línea de comandos (bin/refresh.php --file=...). */
final class LocalFileSource implements Source
{
    public function __construct(private readonly string $path)
    {
    }

    public function fetch(string $tmpDir, int $maxBytes): SourceFile
    {
        if (!is_file($this->path) || !is_readable($this->path)) {
            throw new RuntimeException('No se puede leer el archivo indicado.');
        }
        $size = (int) filesize($this->path);
        if ($size > $maxBytes) {
            throw new RuntimeException('El archivo excede el tamaño máximo permitido.');
        }
        return new SourceFile(
            $this->path,
            basename($this->path),
            date('c', (int) filemtime($this->path)),
            null,
            $size,
            'local',
            false,
        );
    }
}
