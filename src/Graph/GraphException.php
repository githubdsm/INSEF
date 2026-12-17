<?php

declare(strict_types=1);

namespace Insef\Graph;

use RuntimeException;

/** Error de Microsoft Graph con un mensaje apto para el usuario (sin datos sensibles). */
final class GraphException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 0,
        public readonly string $graphCode = '',
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(int $status, string $body): self
    {
        $code = '';
        $desc = '';
        $data = json_decode($body, true);
        if (is_array($data)) {
            $err = $data['error'] ?? '';
            $code = is_array($err) ? (string) ($err['code'] ?? '') : (string) $err;
            $desc = (string) ($data['error_description'] ?? (is_array($err) ? ($err['message'] ?? '') : ''));
        }
        $message = match (true) {
            str_contains($desc, 'AADSTS7000222') => 'El secreto de la aplicación venció. Genere uno nuevo en Entra ID y actualice .env.',
            str_contains($desc, 'AADSTS7000215') => 'El secreto de la aplicación no es válido (revise MICROSOFT_CLIENT_SECRET).',
            str_contains($desc, 'AADSTS700016') => 'No existe una aplicación con ese Client ID en el inquilino.',
            str_contains($desc, 'AADSTS90002') => 'El Tenant ID no es válido.',
            $code === 'invalid_client' => 'Microsoft rechazó las credenciales de la aplicación (Client ID o secreto incorrecto o vencido).',
            $status === 401 => 'Microsoft rechazó la autenticación de la aplicación.',
            $status === 403 => 'La aplicación no tiene permiso de lectura sobre el sitio de SharePoint (revise Sites.Selected y el permiso del sitio).',
            $status === 404 => 'No se encontró el sitio, la biblioteca o el archivo en SharePoint.',
            $status === 429 => 'Microsoft limitó temporalmente las solicitudes. Intente de nuevo en unos minutos.',
            $status >= 500 => 'Microsoft Graph no está disponible en este momento.',
            default => 'Error al comunicarse con Microsoft Graph (HTTP ' . $status . ($code !== '' ? ', ' . $code : '') . ').',
        };
        return new self($message, $status, $code);
    }
}
