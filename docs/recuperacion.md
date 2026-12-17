# Recuperación y solución de problemas

## Volver a una versión anterior de los datos

```bash
sudo -u www-data php bin/rollback.php                         # lista versiones
sudo -u www-data php bin/rollback.php 20261217-164147-75c514  # la restaura
```

La restauración es atómica: el tablero ve la versión anterior completa o la nueva completa, nunca una mezcla.

## Restaurar el catálogo

Copie un respaldo sobre el vigente:

```bash
ls storage/catalogs/backups/
sudo -u www-data cp storage/catalogs/backups/catalogs-AAAAMMDD-HHMMSS-vN.json storage/catalogs/catalogs.json
```

## Mensajes frecuentes al actualizar

| Mensaje | Causa probable | Qué hacer |
|---|---|---|
| Microsoft rechazó las credenciales | Secreto vencido o Client ID incorrecto | Renovar el secreto (ver permisos-m365.md) |
| No tiene permiso de lectura sobre el sitio | Falta `Sites.Selected` o el permiso del sitio | Repetir los pasos 3 y 4 de permisos-m365.md |
| No se encontró el sitio, la biblioteca o el archivo | Se borró el archivo o se movió a otra biblioteca | Ejecutar `bin/resolve-sharepoint.php` y actualizar los IDs en `.env` |
| No se encontró la pestaña / Falta la columna | Cambió el nombre en el Excel | Corregir el Excel o agregar el alias en `config/schema.php` |
| La información se actualizó hace poco | Límite de 5 minutos | Esperar |
| Ya hay una actualización en curso | Otra persona presionó el botón | Esperar a que termine |
| La conexión con SharePoint aún no está configurada | Faltan variables en `.env` | Completar `.env` y correr `bin/check-env.php` |

El detalle técnico de cada error queda en `storage/logs/`.

## Si el tablero no carga

1. `sudo -u www-data php bin/check-env.php`
2. Revisar el log de errores de Apache (`/var/log/apache2/error.log`) y `storage/logs/`.
3. Verificar que `vendor/` exista (`composer install --no-dev`).
