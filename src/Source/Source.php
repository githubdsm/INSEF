<?php

declare(strict_types=1);

namespace Insef\Source;

interface Source
{
    /** Obtiene el Excel y lo deja en un archivo local (temporal si corresponde). */
    public function fetch(string $tmpDir, int $maxBytes): SourceFile;
}
