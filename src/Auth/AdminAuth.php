<?php

declare(strict_types=1);

namespace Insef\Auth;

use Insef\Config\AppConfig;
use Insef\Config\Env;
use Insef\Log\Logger;
use Insef\Storage\JsonStore;

/**
 * Acceso de administrador con una sola contraseña (hash Argon2id en .env).
 * Bloqueo de 15 minutos por IP tras 5 intentos fallidos.
 */
final class AdminAuth
{
    private const MAX_FAILS = 5;
    private const LOCK_SECONDS = 900;
    private const IDLE_SECONDS = 1800;
    private const ABSOLUTE_SECONDS = 28800;

    public function __construct(private readonly AppConfig $config, private readonly Logger $log)
    {
    }

    public function isConfigured(): bool
    {
        return str_starts_with((string) Env::get('ADMIN_PASSWORD_HASH', ''), '$argon2') || str_starts_with((string) Env::get('ADMIN_PASSWORD_HASH', ''), '$2y$');
    }

    public function isAdmin(): bool
    {
        $s = $_SESSION['admin'] ?? null;
        if (!is_array($s)) {
            return false;
        }
        $now = time();
        if ($now - (int) $s['last'] > self::IDLE_SECONDS || $now - (int) $s['since'] > self::ABSOLUTE_SECONDS) {
            unset($_SESSION['admin']);
            return false;
        }
        $_SESSION['admin']['last'] = $now;
        return true;
    }

    /** @return array{ok:bool, reason?:string, retryAfter?:int} */
    public function login(string $password, string $ip): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'reason' => 'not_configured'];
        }
        $file = $this->config->path('state/login-attempts.json');
        $fh = fopen($file, 'c+');
        if ($fh === false) {
            return ['ok' => false, 'reason' => 'error'];
        }
        flock($fh, LOCK_EX);
        try {
            $raw = stream_get_contents($fh);
            $data = $raw ? (json_decode($raw, true) ?: []) : [];
            $now = time();
            foreach ($data as $k => $v) {
                if (($v['until'] ?? 0) < $now && ($v['first'] ?? 0) < $now - self::LOCK_SECONDS) {
                    unset($data[$k]);
                }
            }
            $key = hash('sha256', $ip);
            $entry = $data[$key] ?? ['fails' => 0, 'first' => $now, 'until' => 0];
            if ($entry['until'] > $now) {
                return ['ok' => false, 'reason' => 'locked', 'retryAfter' => $entry['until'] - $now];
            }
            $ok = $password !== '' && strlen($password) <= 256 && password_verify($password, (string) Env::get('ADMIN_PASSWORD_HASH'));
            if ($ok) {
                unset($data[$key]);
                session_regenerate_id(true);
                $_SESSION['admin'] = ['since' => $now, 'last' => $now];
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $this->log->info('admin.login', ['ip' => $ip]);
            } else {
                $entry['fails']++;
                if ($entry['fails'] >= self::MAX_FAILS) {
                    $entry['until'] = $now + self::LOCK_SECONDS;
                    $entry['fails'] = 0;
                    $this->log->warning('admin.locked', ['ip' => $ip]);
                } else {
                    $this->log->warning('admin.login_failed', ['ip' => $ip]);
                }
                $data[$key] = $entry;
            }
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode($data));
            return $ok ? ['ok' => true] : (($entry['until'] ?? 0) > $now
                ? ['ok' => false, 'reason' => 'locked', 'retryAfter' => self::LOCK_SECONDS]
                : ['ok' => false, 'reason' => 'invalid']);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    public function logout(): void
    {
        unset($_SESSION['admin']);
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}
