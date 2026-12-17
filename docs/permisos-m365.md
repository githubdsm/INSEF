# Permisos de Microsoft 365

La aplicación lee el Excel de SharePoint por su cuenta, con el flujo OAuth 2.0 *client credentials*, sin que ningún usuario inicie sesión. Solo puede **leer** un sitio.

## Configuración en Entra ID

1. **Registro de aplicación**: “INSEF Dashboard – lectura”, un solo inquilino, sin URI de redirección.
2. **Credencial**: secreto de cliente, en Certificados y secretos. Anote su fecha de vencimiento.
3. **Permiso de API**: Microsoft Graph → Permisos de aplicación → `Sites.Selected` → *Conceder consentimiento de administrador*. Por sí solo no da acceso a nada.
4. **Acceso al sitio**: el administrador de SharePoint otorga lectura solo sobre el sitio del Excel:

```powershell
Connect-PnPOnline -Url "https://TUEMPRESA.sharepoint.com" -Interactive
Grant-PnPAzureADAppSitePermission -AppId "CLIENT-ID" -DisplayName "INSEF Dashboard" `
  -Site "https://TUEMPRESA.sharepoint.com/sites/INSEF" -Permissions Read
```

Alternativa con Graph Explorer (requiere una cuenta con `Sites.FullControl.All`):

```http
POST https://graph.microsoft.com/v1.0/sites/{site-id}/permissions
{ "roles": ["read"], "grantedToIdentities": [{ "application": { "id": "CLIENT-ID", "displayName": "INSEF Dashboard" } }] }
```

El permiso cubre todo el sitio. Conviene que ese sitio contenga solo el Excel de indicadores.

## Vencimiento del secreto

El secreto de cliente vence (máximo 24 meses). Antes de esa fecha:

1. En Entra ID, cree un secreto nuevo.
2. Reemplace `MICROSOFT_CLIENT_SECRET` en `.env` del servidor.
3. Ejecute `sudo -u www-data php bin/check-env.php --graph`.
4. Elimine el secreto anterior en Entra ID.

Si vence sin renovarse, el botón **Actualizar información** fallará con el mensaje “Microsoft rechazó las credenciales…”. Los datos anteriores siguen visibles.

## Qué hace la aplicación con Graph

| Llamada | Para qué |
|---|---|
| `POST login.microsoftonline.com/{tenant}/oauth2/v2.0/token` | Token de aplicación (unos 60 minutos, solo en memoria) |
| `GET /sites/{host}:/sites/{ruta}` y `/sites/{id}/drives` | Solo al resolver el archivo (`bin/resolve-sharepoint.php`) |
| `GET /drives/{drive}/items/{item}` | Nombre, tamaño y fecha de modificación del archivo |
| `GET /drives/{drive}/items/{item}/content` | Descarga del Excel; la segunda petición, a la URL prefirmada, va sin token |
