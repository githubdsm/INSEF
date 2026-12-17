# Operación

## Actualizar la información

1. Guarde el Excel en SharePoint.
2. En el tablero, presione **Actualizar información**.
3. El resultado aparece en un aviso y en **Estado de actualización**:
   - **Exitosa**: se publicaron los datos nuevos.
   - **Exitosa con advertencias**: se publicaron, pero el reporte de calidad tiene puntos por revisar (con número de renglón de Excel).
   - **Fallida**: no se publicó nada y se siguen mostrando los datos anteriores. El reporte dice por qué.

Solo se permite una actualización a la vez y una cada 5 minutos (`REFRESH_MIN_INTERVAL_SECONDS`). No hay actualizaciones automáticas.

Desde la terminal, con la misma lógica y sin el límite de 5 minutos:

```bash
sudo -u www-data php bin/refresh.php
sudo -u www-data php bin/refresh.php --file=/ruta/Historial.xlsx   # desde un archivo local
```

## Reglas del Excel

- Las cuatro pestañas y sus encabezados son obligatorios. El sistema tolera mayúsculas, acentos y espacios de más (“Bróker”, “BROKER”, “Broker ”).
- Si cambia el nombre de un encabezado, agregue la nueva escritura en `aliases` dentro de `config/schema.php`. No hace falta tocar el Excel.
- Mes: ENERO, Ene o 1. Porcentajes en decimal (0.32 = 32%). Un porcentaje escrito como 32 se reporta, pero no se corrige automáticamente.
- Las celdas vacías, con guion o con “N/D” se muestran como N/D, nunca como cero.
- Con fórmulas, se usa el resultado que Excel guardó en el archivo. Guarde el archivo después de recalcular.
- Si una fila no tiene año, mes o algún código de dimensión, se excluye y se reporta.
- Los duplicados (según la clave de negocio de cada pestaña) se reportan y no se borran.
- Un concepto nuevo en Bancos se muestra con su total y se avisa que no tiene fórmula. Para incluirlo en alguna tasa hay que agregarlo en `config/kpis.php` y en `public/assets/js/views/bancos.js`.

## Catálogos

En **Catálogos**, inicie sesión con la contraseña de administrador, escriba el nombre real junto a cada código y presione **Guardar cambios**.

- Cada guardado crea un respaldo (se conservan 30). **Descargar respaldo** baja el catálogo vigente.
- Un código sin nombre se muestra tal cual. No se permiten dos códigos con el mismo nombre dentro de una dimensión.
- La sesión de administrador se cierra tras 30 minutos sin actividad. Después de 5 contraseñas incorrectas, el acceso desde esa dirección se bloquea 15 minutos.

Para cambiar la contraseña, ejecute `php bin/set-admin-password.php` y reemplace `ADMIN_PASSWORD_HASH` en `.env`.

## Dónde están los archivos

| Ruta | Contenido |
|---|---|
| `storage/data/current.json` | Versión vigente que ve el tablero |
| `storage/data/history/` | Últimas 10 versiones válidas |
| `storage/reports/` | Reporte de cada intento de actualización (últimos 50) |
| `storage/catalogs/` | Catálogo y sus respaldos |
| `storage/logs/app-AAAA-MM.log` | Log técnico (sin secretos) |
| `storage/state/status.json` | Última actualización exitosa y último intento |
