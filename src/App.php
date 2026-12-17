<?php

declare(strict_types=1);

namespace Insef;

use Insef\Auth\AdminAuth;
use Insef\Catalog\CatalogService;
use Insef\Config\AppConfig;
use Insef\Log\Logger;
use Insef\Refresh\RefreshService;

/** Contenedor sencillo de servicios compartido por los endpoints. */
final class App
{
    public readonly Logger $log;

    public function __construct(public readonly AppConfig $config)
    {
        $this->log = new Logger($config->path('logs'));
    }

    public function refresh(): RefreshService
    {
        return new RefreshService($this->config, $this->log);
    }

    public function catalogs(): CatalogService
    {
        return new CatalogService($this->config, $this->log);
    }

    public function auth(): AdminAuth
    {
        return new AdminAuth($this->config, $this->log);
    }
}
