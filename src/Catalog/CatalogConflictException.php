<?php

declare(strict_types=1);

namespace Insef\Catalog;

final class CatalogConflictException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Alguien guardó el catálogo mientras usted lo editaba. Recargue para ver los cambios.');
    }
}
