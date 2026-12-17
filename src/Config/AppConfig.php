<?php

declare(strict_types=1);

namespace Insef\Config;

final class AppConfig
{
    public readonly string $root;
    public readonly string $storage;
    public readonly string $basePath;
    public readonly string $env;
    public readonly int $refreshInterval;
    public readonly int $maxFileBytes;
    public readonly int $historyKeep;

    public function __construct(string $root)
    {
        $this->root = $root;
        $this->storage = rtrim(Env::get('STORAGE_PATH', $root . '/storage') ?? '', '/');
        $base = '/' . trim(Env::get('APP_BASE_PATH', '') ?? '', '/');
        $this->basePath = $base === '/' ? '' : $base;
        $this->env = Env::get('APP_ENV', 'production') ?? 'production';
        $this->refreshInterval = max(0, (int) (Env::get('REFRESH_MIN_INTERVAL_SECONDS', '300')));
        $this->maxFileBytes = max(1, (int) Env::get('MAX_FILE_MB', '20')) * 1024 * 1024;
        $this->historyKeep = max(2, (int) Env::get('DATA_HISTORY_KEEP', '10'));
    }

    public function isProduction(): bool
    {
        return $this->env === 'production';
    }

    public function path(string $sub): string
    {
        return $this->storage . '/' . ltrim($sub, '/');
    }

    public function dataFile(): string
    {
        return $this->path('data/current.json');
    }

    public function ensureDirectories(): void
    {
        foreach (['data', 'data/history', 'catalogs', 'catalogs/backups', 'logs', 'reports', 'locks', 'state', 'tmp', 'sessions'] as $dir) {
            $full = $this->path($dir);
            if (!is_dir($full)) {
                @mkdir($full, 0750, true);
            }
        }
    }

    /** @return array<string,mixed> */
    public function schema(): array
    {
        return require $this->root . '/config/schema.php';
    }

    /** @return array<string,mixed> */
    public function kpis(): array
    {
        return require $this->root . '/config/kpis.php';
    }

    public function graphConfigured(): bool
    {
        return Env::missing(self::GRAPH_KEYS) === [];
    }

    public const GRAPH_KEYS = [
        'MICROSOFT_TENANT_ID',
        'MICROSOFT_CLIENT_ID',
        'MICROSOFT_CLIENT_SECRET',
        'SHAREPOINT_DRIVE_ID',
        'SHAREPOINT_ITEM_ID',
    ];
}
