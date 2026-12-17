<?php

declare(strict_types=1);

namespace Insef\Graph;

/**
 * Obtiene Site ID, Drive ID e Item ID a partir de la URL del sitio y la ruta del archivo.
 * Acepta rutas como "Docuinsef/Historial_indicadores.xlsx" o "INSEF/Docuinsef/Historial_indicadores.xlsx":
 * prueba la ruta en cada biblioteca del sitio y también interpreta el primer segmento como nombre de biblioteca.
 */
final class SharePointResolver
{
    public function __construct(private readonly GraphClient $graph)
    {
    }

    /** @return array{siteId:string, driveId:string, driveName:string, itemId:string, name:string, webUrl:string} */
    public function resolve(string $siteUrl, string $filePath): array
    {
        $u = parse_url(trim($siteUrl));
        if (empty($u['host']) || empty($u['path']) || ($u['scheme'] ?? '') !== 'https') {
            throw new GraphException('La URL del sitio debe ser como https://empresa.sharepoint.com/sites/NOMBRE');
        }
        $sitePath = rtrim($u['path'], '/');
        $site = $this->graph->getJson('/sites/' . $u['host'] . ':' . $sitePath . '?$select=id,name,webUrl');
        $drives = $this->graph->getJson('/sites/' . rawurlencode((string) $site['id']) . '/drives?$select=id,name,webUrl')['value'] ?? [];
        if ($drives === []) {
            throw new GraphException('El sitio no tiene bibliotecas visibles para la aplicación.');
        }

        $segments = array_values(array_filter(explode('/', str_replace('\\', '/', trim($filePath))), static fn ($s) => $s !== ''));
        $siteName = strtolower(basename($sitePath));
        if (count($segments) > 1 && strtolower($segments[0]) === $siteName) {
            array_shift($segments); // "INSEF/..." repite el nombre del sitio
        }
        if ($segments === []) {
            throw new GraphException('La ruta del archivo está vacía.');
        }

        $candidates = [];
        foreach ($drives as $drive) {
            $libFolder = strtolower(rawurldecode(basename((string) parse_url((string) ($drive['webUrl'] ?? ''), PHP_URL_PATH))));
            $first = strtolower($segments[0]);
            if (count($segments) > 1 && ($first === strtolower((string) $drive['name']) || $first === $libFolder)) {
                $candidates[] = [$drive, array_slice($segments, 1)];
            }
        }
        foreach ($drives as $drive) {
            $candidates[] = [$drive, $segments];
        }

        foreach ($candidates as [$drive, $parts]) {
            $encoded = implode('/', array_map('rawurlencode', $parts));
            try {
                $item = $this->graph->getJson('/drives/' . rawurlencode((string) $drive['id']) . '/root:/' . $encoded . '?$select=id,name,webUrl,file');
            } catch (GraphException $e) {
                if ($e->httpStatus === 404) {
                    continue;
                }
                throw $e;
            }
            if (!isset($item['file'])) {
                continue;
            }
            return [
                'siteId' => (string) $site['id'],
                'driveId' => (string) $drive['id'],
                'driveName' => (string) $drive['name'],
                'itemId' => (string) $item['id'],
                'name' => (string) $item['name'],
                'webUrl' => (string) ($item['webUrl'] ?? ''),
            ];
        }

        $names = implode(', ', array_map(static fn ($d) => '"' . $d['name'] . '"', $drives));
        throw new GraphException('No se encontró "' . implode('/', $segments) . '" en las bibliotecas del sitio: ' . $names . '.');
    }
}
