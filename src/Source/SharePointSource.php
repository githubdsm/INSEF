<?php

declare(strict_types=1);

namespace Insef\Source;

use Insef\Config\Env;
use Insef\Graph\GraphClient;
use Insef\Graph\GraphException;

final class SharePointSource implements Source
{
    public function __construct(
        private readonly GraphClient $graph,
        private readonly string $driveId,
        private readonly string $itemId,
    ) {
    }

    public static function fromEnv(): self
    {
        return new self(
            new GraphClient(
                (string) Env::get('MICROSOFT_TENANT_ID'),
                (string) Env::get('MICROSOFT_CLIENT_ID'),
                (string) Env::get('MICROSOFT_CLIENT_SECRET'),
            ),
            (string) Env::get('SHAREPOINT_DRIVE_ID'),
            (string) Env::get('SHAREPOINT_ITEM_ID'),
        );
    }

    public function fetch(string $tmpDir, int $maxBytes): SourceFile
    {
        $meta = $this->graph->getJson('/drives/' . rawurlencode($this->driveId) . '/items/' . rawurlencode($this->itemId)
            . '?$select=id,name,size,eTag,lastModifiedDateTime,file');
        if (!isset($meta['file'])) {
            throw new GraphException('El elemento configurado en SharePoint no es un archivo.');
        }
        if ((int) ($meta['size'] ?? 0) > $maxBytes) {
            throw new GraphException('El archivo excede el tamaño máximo permitido.');
        }
        if (!preg_match('/\.xlsx$/i', (string) ($meta['name'] ?? ''))) {
            throw new GraphException('El archivo configurado no es un .xlsx.');
        }
        $dest = $tmpDir . '/source-' . bin2hex(random_bytes(6)) . '.xlsx';
        $this->graph->download($this->driveId, $this->itemId, $dest, $maxBytes);
        @chmod($dest, 0600);
        return new SourceFile(
            $dest,
            (string) $meta['name'],
            isset($meta['lastModifiedDateTime']) ? (string) $meta['lastModifiedDateTime'] : null,
            isset($meta['eTag']) ? (string) $meta['eTag'] : null,
            (int) filesize($dest),
            'sharepoint',
            true,
        );
    }
}
