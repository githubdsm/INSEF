<?php

declare(strict_types=1);

namespace Insef\Catalog;

use Insef\Config\AppConfig;
use Insef\Log\Logger;
use Insef\Storage\JsonStore;
use InvalidArgumentException;

/**
 * Equivalencias código → nombre. Viven en un JSON privado fuera del directorio público.
 * El código del Excel es la clave estable; el Excel nunca se modifica.
 */
final class CatalogService
{
    public const DIMENSIONS = [
        'banco' => 'Banco',
        'marca' => 'Marca',
        'carroceria' => 'Carrocería',
        'broker' => 'Bróker',
        'aseguradora' => 'Aseguradora',
        'programa' => 'Programa',
    ];

    private const DEFAULTS = ['programa' => ['BtoH' => 'Back to Home', 'BtoB' => 'Back to Brand']];

    public function __construct(private readonly AppConfig $config, private readonly Logger $log)
    {
    }

    private function file(): string
    {
        return $this->config->path('catalogs/catalogs.json');
    }

    /** @return array{version:int, updatedAt:?string, updatedBy:?string, entries:array<string,array<string,string>>} */
    public function load(): array
    {
        $data = JsonStore::read($this->file());
        if (!is_array($data) || !isset($data['entries'])) {
            $entries = [];
            foreach (self::DIMENSIONS as $d => $_) {
                $entries[$d] = self::DEFAULTS[$d] ?? [];
            }
            return ['version' => 0, 'updatedAt' => null, 'updatedBy' => null, 'entries' => $entries];
        }
        foreach (self::DIMENSIONS as $d => $_) {
            $data['entries'][$d] = (array) ($data['entries'][$d] ?? []);
        }
        return $data;
    }

    /**
     * @param array<string,mixed> $entries dimensión => [código => nombre]
     * @return array<string,mixed> catálogo guardado
     */
    public function save(array $entries, int $baseVersion, string $author): array
    {
        $current = $this->load();
        if ($baseVersion !== (int) $current['version']) {
            throw new CatalogConflictException();
        }
        $clean = [];
        foreach (self::DIMENSIONS as $dim => $label) {
            $clean[$dim] = [];
            $names = [];
            foreach ((array) ($entries[$dim] ?? []) as $code => $name) {
                $code = self::text((string) $code, 64);
                $name = self::text((string) $name, 120);
                if ($code === '') {
                    throw new InvalidArgumentException($label . ': hay un código vacío.');
                }
                if ($name === '') {
                    continue; // sin nombre = se muestra el código
                }
                $k = mb_strtolower($name, 'UTF-8');
                if (isset($names[$k])) {
                    throw new InvalidArgumentException($label . ': el nombre "' . $name . '" está asignado a ' . $names[$k] . ' y a ' . $code . '.');
                }
                $names[$k] = $code;
                $clean[$dim][$code] = $name;
            }
        }
        foreach (array_keys($entries) as $dim) {
            if (!isset(self::DIMENSIONS[$dim])) {
                throw new InvalidArgumentException('Catálogo desconocido.');
            }
        }

        if (is_file($this->file())) {
            $backup = $this->config->path('catalogs/backups/catalogs-' . date('Ymd-His') . '-v' . $current['version'] . '.json');
            @copy($this->file(), $backup);
            @chmod($backup, 0640);
            $this->rotateBackups(30);
        }
        $data = [
            'version' => (int) $current['version'] + 1,
            'updatedAt' => date('c'),
            'updatedBy' => $author,
            'entries' => $clean,
        ];
        JsonStore::writeAtomic($this->file(), $data);
        $this->log->info('catalogs.saved', ['version' => $data['version'], 'by' => $author]);
        return $data;
    }

    private static function text(string $s, int $max): string
    {
        $s = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $s);
        $s = trim((string) preg_replace('/\s+/u', ' ', $s));
        if (mb_strlen($s) > $max) {
            throw new InvalidArgumentException('Texto demasiado largo (máximo ' . $max . ' caracteres).');
        }
        return $s;
    }

    private function rotateBackups(int $keep): void
    {
        $files = glob($this->config->path('catalogs/backups') . '/*.json') ?: [];
        sort($files);
        while (count($files) > $keep) {
            @unlink(array_shift($files));
        }
    }
}
