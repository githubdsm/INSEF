<?php

declare(strict_types=1);

namespace Insef\Refresh;

use Insef\Config\AppConfig;
use Insef\Excel\WorkbookReader;
use Insef\Graph\GraphException;
use Insef\Log\Logger;
use Insef\Source\Source;
use Insef\Source\SourceFile;
use Insef\Storage\FileLock;
use Insef\Storage\JsonStore;
use Insef\Validation\Issues;
use Insef\Validation\WorkbookProcessor;
use Throwable;

/**
 * Flujo de actualización manual:
 * candado → límite de frecuencia → descarga → lectura → validación → publicación atómica.
 * Si algo crítico falla, la versión vigente no se toca.
 */
final class RefreshService
{
    public function __construct(private readonly AppConfig $config, private readonly Logger $log)
    {
    }

    public function statusFile(): string
    {
        return $this->config->path('state/status.json');
    }

    /** @return array<string,mixed> */
    public function status(): array
    {
        return JsonStore::read($this->statusFile(), []) ?: [];
    }

    public function isRunning(): bool
    {
        return FileLock::isLocked($this->config->path('locks'), 'refresh');
    }

    /** Segundos que faltan para poder actualizar otra vez (0 = ya se puede). */
    public function secondsUntilAllowed(): int
    {
        $last = $this->status()['lastAttempt']['at'] ?? null;
        if ($last === null || $this->config->refreshInterval === 0) {
            return 0;
        }
        return max(0, (strtotime((string) $last) + $this->config->refreshInterval) - time());
    }

    /** @return array<string,mixed> resultado para mostrar al usuario */
    public function run(Source $source, bool $force = false): array
    {
        $lock = FileLock::tryAcquire($this->config->path('locks'), 'refresh');
        if ($lock === null) {
            throw new RefreshBusyException();
        }
        try {
            if (!$force && ($wait = $this->secondsUntilAllowed()) > 0) {
                throw new RefreshTooSoonException($wait);
            }
            return $this->doRun($source);
        } finally {
            $lock->release();
        }
    }

    /** @return array<string,mixed> */
    private function doRun(Source $source): array
    {
        $attemptId = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        $startedAt = date('c');
        $status = $this->status();
        $status['lastAttempt'] = ['at' => $startedAt, 'id' => $attemptId, 'result' => 'running'];
        JsonStore::writeAtomic($this->statusFile(), $status);

        $schema = $this->config->schema();
        $issues = new Issues();
        $file = null;
        $processed = null;
        $sourceInfo = null;

        try {
            $file = $source->fetch($this->config->path('tmp'), $this->config->maxFileBytes);
            $sourceInfo = ['origin' => $file->origin, 'file' => $file->name, 'lastModified' => $file->lastModified, 'etag' => $file->etag, 'size' => $file->size];
            $workbook = (new WorkbookReader())->read($file->path, (int) ($schema['limits']['maxRowsPerSheet'] ?? 200000));
            $processed = (new WorkbookProcessor($schema))->process($workbook, $this->config->kpis()['bancosConceptos'] ?? []);
            $issues = $processed['issues'];
        } catch (GraphException $e) {
            $issues->add(Issues::CRITICAL, null, 'SOURCE_ERROR', $e->getMessage());
            $this->log->error('refresh.source', ['attempt' => $attemptId, 'http' => $e->httpStatus, 'code' => $e->graphCode, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            $issues->add(Issues::CRITICAL, null, 'FILE_UNREADABLE', 'No se pudo leer el archivo de Excel: ' . self::safeMessage($e));
            $this->log->error('refresh.read', ['attempt' => $attemptId, 'type' => $e::class, 'message' => $e->getMessage()]);
        } finally {
            if ($file instanceof SourceFile && $file->temporary) {
                @unlink($file->path);
            }
        }

        $counts = [];
        foreach ($processed['sheets'] ?? [] as $key => $sheet) {
            $counts[$key] = count($sheet['rows']);
        }
        $result = $issues->hasCritical() ? 'failed' : ($issues->count(Issues::WARNING) > 0 ? 'warnings' : 'ok');

        $report = [
            'id' => $attemptId,
            'at' => $startedAt,
            'finishedAt' => date('c'),
            'result' => $result,
            'source' => $sourceInfo,
            'counts' => $counts,
            'stats' => $processed['stats'] ?? [],
            'issues' => $issues->all(),
        ];
        JsonStore::writeAtomic($this->config->path('reports/' . $attemptId . '.json'), $report);
        $this->rotate($this->config->path('reports'), 50);

        $version = null;
        if ($result !== 'failed') {
            $version = $attemptId;
            $sheets = [];
            foreach ($processed['sheets'] as $key => $sheet) {
                $sheets[$key] = ['label' => $sheet['label'], 'fields' => $sheet['fields'], 'rows' => $sheet['rows'], 'excelRows' => $sheet['excelRows']];
            }
            $dataset = [
                'version' => $version,
                'generatedAt' => date('c'),
                'source' => $sourceInfo,
                'status' => $result,
                'counts' => $counts,
                'sheets' => $sheets,
                'quality' => $issues->all(),
                'definitions' => array_map(static fn ($r) => ['sheet' => $r['sheet'], 'field' => $r['field'], 'value' => $r['value'], 'group' => $r['group'], 'label' => $r['label']], $schema['shares'] ?? []),
            ];
            // 1) copia en el historial; 2) reemplazo atómico de la versión vigente.
            JsonStore::writeAtomic($this->config->path('data/history/' . $version . '.json'), $dataset);
            JsonStore::writeAtomic($this->config->dataFile(), $dataset);
            $this->rotate($this->config->path('data/history'), $this->config->historyKeep);
        }

        $summary = [
            'at' => $startedAt,
            'id' => $attemptId,
            'result' => $result,
            'counts' => $counts,
            'critical' => $issues->count(Issues::CRITICAL),
            'warnings' => $issues->count(Issues::WARNING),
            'message' => $result === 'failed' ? (string) ($issues->all()[0]['message'] ?? 'Error') : null,
        ];
        $status = $this->status();
        $status['lastAttempt'] = $summary;
        if ($version !== null) {
            $status['lastSuccess'] = $summary + ['version' => $version, 'source' => $sourceInfo];
        }
        JsonStore::writeAtomic($this->statusFile(), $status);
        $this->log->info('refresh.done', ['attempt' => $attemptId, 'result' => $result, 'counts' => $counts]);

        return $summary + ['version' => $version, 'issues' => $issues->all()];
    }

    private static function safeMessage(Throwable $e): string
    {
        $m = $e->getMessage();
        // Evita exponer rutas del servidor.
        $m = (string) preg_replace('#(/[\w.\-]+){2,}#', '[ruta]', $m);
        return mb_substr($m, 0, 200);
    }

    private function rotate(string $dir, int $keep): void
    {
        $files = glob($dir . '/*.json') ?: [];
        sort($files);
        while (count($files) > $keep) {
            @unlink(array_shift($files));
        }
    }

    /** @return list<string> versiones disponibles para restaurar */
    public function history(): array
    {
        $files = glob($this->config->path('data/history') . '/*.json') ?: [];
        rsort($files);
        return array_map(static fn ($f) => basename($f, '.json'), $files);
    }

    public function rollback(string $version): void
    {
        if (!preg_match('/^\d{8}-\d{6}-[a-f0-9]{6}$/', $version)) {
            throw new \InvalidArgumentException('Versión no válida.');
        }
        $file = $this->config->path('data/history/' . $version . '.json');
        $data = JsonStore::read($file);
        if (!is_array($data) || !isset($data['sheets'])) {
            throw new \InvalidArgumentException('La versión no existe o está dañada.');
        }
        JsonStore::writeAtomic($this->config->dataFile(), $data);
        $status = $this->status();
        $status['lastSuccess'] = $status['lastSuccess'] ?? [];
        $status['lastSuccess']['version'] = $version;
        $status['lastSuccess']['restoredAt'] = date('c');
        JsonStore::writeAtomic($this->statusFile(), $status);
        $this->log->info('data.rollback', ['version' => $version]);
    }
}
