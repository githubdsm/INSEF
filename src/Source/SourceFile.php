<?php

declare(strict_types=1);

namespace Insef\Source;

final class SourceFile
{
    public function __construct(
        public readonly string $path,
        public readonly string $name,
        public readonly ?string $lastModified,
        public readonly ?string $etag,
        public readonly int $size,
        public readonly string $origin,
        public readonly bool $temporary,
    ) {
    }
}
