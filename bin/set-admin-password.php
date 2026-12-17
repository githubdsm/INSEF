#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Genera el hash Argon2id de la contraseña de administrador.
 * La contraseña se escribe sin mostrarse y no queda en el historial de la terminal.
 * Copie la línea resultante en .env (ADMIN_PASSWORD_HASH=...).
 */

if (!defined('PASSWORD_ARGON2ID')) {
    fwrite(STDERR, "Esta instalación de PHP no tiene Argon2id; se usará bcrypt.\n");
}

function ask(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $tty = stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $value = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return $value;
}

$p1 = ask('Nueva contraseña de administrador (mínimo 12 caracteres): ');
if (mb_strlen($p1) < 12) {
    fwrite(STDERR, "Demasiado corta.\n");
    exit(1);
}
$p2 = ask('Repítala: ');
if (!hash_equals($p1, $p2)) {
    fwrite(STDERR, "No coinciden.\n");
    exit(1);
}
$hash = password_hash($p1, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
echo "\nCopie esta línea en .env (entre comillas simples):\n";
echo "ADMIN_PASSWORD_HASH='{$hash}'\n";
