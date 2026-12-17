#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Obtiene los identificadores del archivo en SharePoint y los muestra para copiarlos a .env.
 * Usa SHAREPOINT_SITE_URL y SHAREPOINT_FILE_PATH de .env, o argumentos:
 *   php bin/resolve-sharepoint.php "https://empresa.sharepoint.com/sites/INSEF" "Docuinsef/Historial_indicadores.xlsx"
 */

use Insef\Config\Env;
use Insef\Graph\GraphClient;
use Insef\Graph\GraphException;
use Insef\Graph\SharePointResolver;

require dirname(__DIR__) . '/src/bootstrap.php';

$site = $argv[1] ?? Env::get('SHAREPOINT_SITE_URL');
$path = $argv[2] ?? Env::get('SHAREPOINT_FILE_PATH');
$missing = Env::missing(['MICROSOFT_TENANT_ID', 'MICROSOFT_CLIENT_ID', 'MICROSOFT_CLIENT_SECRET']);
if ($missing || !$site || !$path) {
    fwrite(STDERR, "Faltan datos: " . implode(', ', array_merge($missing, $site ? [] : ['SHAREPOINT_SITE_URL'], $path ? [] : ['SHAREPOINT_FILE_PATH'])) . "\n");
    exit(2);
}

try {
    $graph = new GraphClient((string) Env::get('MICROSOFT_TENANT_ID'), (string) Env::get('MICROSOFT_CLIENT_ID'), (string) Env::get('MICROSOFT_CLIENT_SECRET'));
    $r = (new SharePointResolver($graph))->resolve($site, $path);
} catch (GraphException $e) {
    fwrite(STDERR, "No se pudo resolver: " . $e->getMessage() . "\n");
    exit(1);
}

echo "Archivo encontrado: {$r['name']} (biblioteca \"{$r['driveName']}\")\n\n";
echo "Copie estas líneas en .env:\n";
echo "SHAREPOINT_SITE_ID={$r['siteId']}\n";
echo "SHAREPOINT_DRIVE_ID={$r['driveId']}\n";
echo "SHAREPOINT_ITEM_ID={$r['itemId']}\n";
