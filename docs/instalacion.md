# Instalación en el servidor

Servidor de referencia: Ubuntu con Apache 2.4 y PHP 8.3. La aplicación queda en `https://www.amecah.com.mx/INSEF`.

## 1. Requisitos

```bash
php -v                     # 8.2 o superior
php -m | grep -E 'curl|dom|fileinfo|mbstring|openssl|xmlreader|zip'
composer --version
```

Si falta alguna extensión: `sudo apt install php8.3-curl php8.3-xml php8.3-mbstring php8.3-zip`.

## 2. Código

```bash
sudo git clone https://github.com/githubdsm/INSEF.git /var/www/insef
cd /var/www/insef
sudo composer install --no-dev --optimize-autoloader
```

El repositorio es privado, así que el servidor necesita una *deploy key* de solo lectura o un token para clonar.

`composer install` crea `composer.lock` en la primera instalación. Conviene subir ese archivo al repositorio para que las siguientes instalaciones usen exactamente las mismas versiones.

## 3. Permisos de carpetas

```bash
sudo chown -R root:www-data /var/www/insef
sudo chown -R www-data:www-data /var/www/insef/storage
sudo chmod -R 750 /var/www/insef/storage
```

## 4. Archivo .env

```bash
sudo cp .env.example .env
sudo chown root:www-data .env && sudo chmod 640 .env
sudo nano .env
```

Complete:

| Variable | Valor |
|---|---|
| `MICROSOFT_TENANT_ID` | Tenant ID de Entra ID |
| `MICROSOFT_CLIENT_ID` | Client ID de la aplicación registrada |
| `MICROSOFT_CLIENT_SECRET` | El secreto (solo aquí; nunca en Git, chat ni correo) |
| `SHAREPOINT_SITE_URL` | URL del sitio, p. ej. `https://empresa.sharepoint.com/sites/INSEF` |
| `SHAREPOINT_FILE_PATH` | Ruta dentro del sitio, p. ej. `Docuinsef/Historial_indicadores.xlsx` |

Contraseña de administrador:

```bash
php bin/set-admin-password.php
# copie la línea ADMIN_PASSWORD_HASH='...' en .env
```

Identificadores del archivo:

```bash
php bin/resolve-sharepoint.php
# copie SHAREPOINT_SITE_ID, SHAREPOINT_DRIVE_ID y SHAREPOINT_ITEM_ID en .env
```

## 5. Apache

Agregue el contenido de `config/apache-insef.conf.example` dentro del `<VirtualHost *:443>` de www.amecah.com.mx (normalmente en `/etc/apache2/sites-available/`).

```bash
sudo a2enmod headers alias
sudo apachectl configtest
sudo systemctl reload apache2
```

## 6. Verificación y primera carga

```bash
sudo -u www-data php bin/check-env.php --graph   # todo debe salir OK
sudo -u www-data php bin/refresh.php             # primera lectura del Excel
```

Ejecute siempre los scripts como `www-data`, para que los archivos de `storage/` queden con el dueño correcto.

Abra `https://www.amecah.com.mx/INSEF`, revise el panel general y la pestaña **Estado de actualización**.

## 7. Actualizar el código más adelante

```bash
cd /var/www/insef
sudo git pull
sudo composer install --no-dev --optimize-autoloader
```

`.env` y `storage/` no se tocan con `git pull`.
