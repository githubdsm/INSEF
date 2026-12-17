<?php

declare(strict_types=1);

namespace Insef\Refresh;

final class RefreshBusyException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Ya hay una actualización en curso.');
    }
}
