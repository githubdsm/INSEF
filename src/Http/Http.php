<?php

declare(strict_types=1);

namespace Insef\Http;

use Insef\Config\AppConfig;

/** Respuestas JSON, encabezados de seguridad, sesión y CSRF. */
final class Http
{
    public static function securityHeaders(bool $html = false): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('X-Robots-Tag: noindex, nofollow');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        if (!$html) {
            header('Cache-Control: no-store');
        }
    }

    /** @param array<string,mixed>|list<mixed> $data */
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        self::securityHeaders();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION);
        exit;
    }

    public static function error(int $status, string $code, string $message, array $extra = []): never
    {
        self::json(['error' => $code, 'message' => $message] + $extra, $status);
    }

    public static function requireMethod(string $method): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
            header('Allow: ' . $method);
            self::error(405, 'METHOD_NOT_ALLOWED', 'Método no permitido.');
        }
    }

    /** @return array<string,mixed> */
    public static function jsonBody(int $maxBytes = 65536): array
    {
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($len > $maxBytes) {
            self::error(413, 'TOO_LARGE', 'La solicitud es demasiado grande.');
        }
        $raw = (string) file_get_contents('php://input', false, null, 0, $maxBytes + 1);
        if (strlen($raw) > $maxBytes) {
            self::error(413, 'TOO_LARGE', 'La solicitud es demasiado grande.');
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            self::error(400, 'BAD_REQUEST', 'Solicitud inválida.');
        }
        return $data;
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function startSession(AppConfig $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '28800');
        // Ubuntu desactiva la limpieza automática de sesiones; en esta carpeta propia la hace PHP.
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_save_path($config->path('sessions'));
        session_name('INSEFSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => ($config->basePath === '' ? '' : $config->basePath) . '/',
            'secure' => $config->isProduction() || self::isHttps(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf'];
    }

    /** Exige el token CSRF y que la petición venga del mismo sitio. */
    public static function requireCsrf(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
        if ($origin !== null && $origin !== '') {
            $host = parse_url($origin, PHP_URL_HOST);
            if ($host === null || strcasecmp((string) $host, (string) parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) !== 0) {
                self::error(403, 'BAD_ORIGIN', 'Origen no permitido.');
            }
        }
        $sent = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($sent === '' || empty($_SESSION['csrf']) || !hash_equals((string) $_SESSION['csrf'], $sent)) {
            self::error(403, 'CSRF', 'La sesión expiró. Recargue la página e intente de nuevo.');
        }
    }

    public static function clientIp(): string
    {
        // REMOTE_ADDR es el único dato no falsificable por el cliente.
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
