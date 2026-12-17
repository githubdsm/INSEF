<?php

declare(strict_types=1);

namespace Insef\Log;

/**
 * Log privado en storage/logs/app-AAAA-MM.log (una línea JSON por evento).
 * Elimina del contexto cualquier dato que parezca credencial.
 */
final class Logger
{
    public function __construct(private readonly string $dir)
    {
    }

    /** @param array<string,mixed> $context */
    public function info(string $event, array $context = []): void
    {
        $this->write('info', $event, $context);
    }

    /** @param array<string,mixed> $context */
    public function warning(string $event, array $context = []): void
    {
        $this->write('warning', $event, $context);
    }

    /** @param array<string,mixed> $context */
    public function error(string $event, array $context = []): void
    {
        $this->write('error', $event, $context);
    }

    /** @param array<string,mixed> $context */
    private function write(string $level, string $event, array $context): void
    {
        $line = json_encode([
            'at' => date('c'),
            'level' => $level,
            'event' => $event,
            'context' => self::scrub($context),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $file = $this->dir . '/app-' . date('Y-m') . '.log';
        @file_put_contents($file, $line . "\n", FILE_APPEND | LOCK_EX);
        @chmod($file, 0640);
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function scrub(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match('/secret|password|passwd|token|authorization|cookie|key/i', $key)) {
                $out[$key] = '[omitido]';
            } elseif (is_array($value)) {
                $out[$key] = self::scrub($value);
            } elseif (is_string($value)) {
                $out[$key] = (string) preg_replace('/(Bearer\s+)[A-Za-z0-9\-\._~\+\/]+=*/', '$1[omitido]', $value);
            } else {
                $out[$key] = $value;
            }
        }
        return $out;
    }
}
