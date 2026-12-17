<?php

declare(strict_types=1);

namespace Insef\Graph;

/**
 * Cliente mínimo de Microsoft Graph con el flujo OAuth 2.0 client credentials.
 * El token vive solo en memoria durante la petición; nunca se guarda ni se envía al navegador.
 */
final class GraphClient
{
    private const GRAPH = 'https://graph.microsoft.com/v1.0';
    private ?string $token = null;
    private int $tokenExpires = 0;

    public function __construct(
        private readonly string $tenantId,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly int $timeout = 60,
    ) {
        if (!preg_match('/^[0-9a-fA-F-]{36}$/', $tenantId) || !preg_match('/^[0-9a-fA-F-]{36}$/', $clientId)) {
            throw new GraphException('El Tenant ID o el Client ID no tienen el formato esperado.');
        }
    }

    private function accessToken(): string
    {
        if ($this->token !== null && time() < $this->tokenExpires - 60) {
            return $this->token;
        }
        [$status, $body] = $this->http('POST', 'https://login.microsoftonline.com/' . rawurlencode($this->tenantId) . '/oauth2/v2.0/token', [
            'Content-Type: application/x-www-form-urlencoded',
        ], http_build_query([
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope' => 'https://graph.microsoft.com/.default',
            'grant_type' => 'client_credentials',
        ]));
        $data = json_decode($body, true);
        if ($status !== 200 || !is_array($data) || empty($data['access_token'])) {
            throw GraphException::fromResponse($status ?: 401, $body);
        }
        $this->token = (string) $data['access_token'];
        $this->tokenExpires = time() + (int) ($data['expires_in'] ?? 3000);
        return $this->token;
    }

    /** @return array<string,mixed> */
    public function getJson(string $path): array
    {
        [$status, $body] = $this->http('GET', self::GRAPH . $path, [
            'Authorization: Bearer ' . $this->accessToken(),
            'Accept: application/json',
        ]);
        if ($status !== 200) {
            throw GraphException::fromResponse($status, $body);
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new GraphException('Respuesta inesperada de Microsoft Graph.');
        }
        return $data;
    }

    /**
     * Descarga el contenido de un archivo. Graph responde con una redirección a una URL
     * prefirmada; esa segunda petición se hace SIN el token, para no enviarlo a otro host.
     */
    public function download(string $driveId, string $itemId, string $dest, int $maxBytes): void
    {
        [$status, , $headers] = $this->http('GET', self::GRAPH . '/drives/' . rawurlencode($driveId) . '/items/' . rawurlencode($itemId) . '/content', [
            'Authorization: Bearer ' . $this->accessToken(),
        ], null, null, false);
        if ($status !== 302 || empty($headers['location'])) {
            throw GraphException::fromResponse($status === 200 ? 500 : $status, '');
        }
        $location = $headers['location'];
        if (!str_starts_with($location, 'https://')) {
            throw new GraphException('URL de descarga no segura.');
        }
        $fh = fopen($dest, 'wb');
        if ($fh === false) {
            throw new GraphException('No se pudo crear el archivo temporal.');
        }
        try {
            [$status2] = $this->http('GET', $location, [], null, $fh, false, $maxBytes);
        } finally {
            fclose($fh);
        }
        if ($status2 !== 200) {
            @unlink($dest);
            throw GraphException::fromResponse($status2, '');
        }
        if (filesize($dest) > $maxBytes) {
            @unlink($dest);
            throw new GraphException('El archivo excede el tamaño máximo permitido.');
        }
    }

    /**
     * @param list<string> $headers
     * @param resource|null $sink
     * @return array{0:int,1:string,2:array<string,string>}
     */
    private function http(string $method, string $url, array $headers, ?string $body = null, $sink = null, bool $follow = false, int $maxBytes = 0): array
    {
        $ch = curl_init($url);
        $responseHeaders = [];
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        if ($sink !== null) {
            $opts[CURLOPT_FILE] = $sink;
            if ($maxBytes > 0) {
                $opts[CURLOPT_MAXFILESIZE_LARGE] = $maxBytes;
            }
        } else {
            $opts[CURLOPT_RETURNTRANSFER] = true;
        }
        curl_setopt_array($ch, $opts);
        $result = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        if ($errno !== 0) {
            throw new GraphException($errno === CURLE_FILESIZE_EXCEEDED
                ? 'El archivo excede el tamaño máximo permitido.'
                : 'No se pudo conectar con Microsoft (error de red ' . $errno . ').');
        }
        return [$status, is_string($result) ? $result : '', $responseHeaders];
    }
}
