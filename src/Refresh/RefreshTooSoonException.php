<?php

declare(strict_types=1);

namespace Insef\Refresh;

final class RefreshTooSoonException extends \RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct('La información se actualizó hace poco. Podrá actualizar de nuevo en ' . (int) ceil($retryAfter / 60) . ' minuto(s).');
    }
}
