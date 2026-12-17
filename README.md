# INSEF — Sistema de Inteligencia Comercial · Seguros y Financiamiento

Tablero ejecutivo con cuatro módulos (Bancos, Créditos por carrocería, Seguros y BH&BB) que lee un único Excel alojado en SharePoint. No usa base de datos: el backend en PHP valida el Excel y publica un JSON privado, y el navegador calcula filtros, indicadores y gráficas.

```
Excel en SharePoint ──(botón “Actualizar información”)──► PHP + Microsoft Graph ──► validación ──► JSON privado ──► navegador
```

- **Actualización solo manual**, con candado y límite de una vez cada 5 minutos. Si algo crítico falla, se conserva la última versión válida.
- **Filtros en cascada** con selección múltiple y búsqueda. Solo se ofrecen combinaciones que existen en el Excel, y la vista filtrada se puede compartir como enlace.
- **Catálogos** para traducir códigos (B1, M1, ASEG1…) a nombres reales sin tocar el Excel ni el código. Se editan con una contraseña de administrador.
- **Reporte de calidad** con número de renglón de Excel: vacíos, duplicados, porcentajes que no cuadran con su definición y acumulados que bajan.
- **Exportación** a CSV, Excel e impresión/PDF, siempre con los mismos filtros que se ven en pantalla.

## Estructura

| Carpeta | Contenido |
|---|---|
| `public/` | Lo único que publica Apache en `/INSEF`: `index.php`, `api/` y `assets/` (CSS y JavaScript sin librerías externas) |
| `src/` | Backend: Graph, lectura del Excel (OpenSpout), validación, almacenamiento atómico, catálogos y autenticación |
| `config/` | `schema.php` (pestañas, columnas, alias y reglas), `kpis.php` y el ejemplo de configuración de Apache |
| `bin/` | Herramientas de terminal: actualizar, resolver SharePoint, contraseña, verificación y restauración |
| `storage/` | Datos, catálogos, logs y reportes (fuera de Git y fuera de la carpeta pública) |
| `tests/` | Pruebas con el Excel de ejemplo |
| `docs/` | Instalación, operación, indicadores, permisos de Microsoft 365 y recuperación |

## Inicio rápido

Ver [docs/instalacion.md](docs/instalacion.md). En resumen:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env            # completar valores en el servidor
php bin/set-admin-password.php  # genera ADMIN_PASSWORD_HASH
php bin/resolve-sharepoint.php  # obtiene los IDs del archivo
php bin/check-env.php --graph   # verifica todo
php bin/refresh.php             # primera carga
```

## Pruebas

```bash
php tests/run.php                  # backend (37 pruebas)
node --test tests/model.test.mjs   # filtros y fórmulas (11 pruebas)
```

## Seguridad

- Los secretos solo existen en `.env` en el servidor. `.env`, `storage/` y `vendor/` están en `.gitignore`.
- El token de Microsoft se pide en cada actualización y nunca llega al navegador. La aplicación tiene permiso **Sites.Selected** de solo lectura sobre un sitio.
- La consulta es pública para quien tenga el enlace. Actualizar exige CSRF y respeta un límite de frecuencia, y editar catálogos exige la contraseña de administrador (Argon2id, con bloqueo tras 5 intentos).
- Encabezados de seguridad (CSP, X-Frame-Options, noindex) y cookies `Secure; HttpOnly; SameSite=Strict`.
