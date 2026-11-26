# Publicar IR Soluciones

Guía paso a paso para poner la web y el panel en internet.

## 1. Elegir dónde publicar

| Opción | Para quién | Costo aprox. | Comentario |
|---|---|---|---|
| **Laravel Cloud** | Quien no quiere administrar servidores | Desde ~USD 5–20/mes | Lo más simple: se conecta a GitHub y publica solo. Incluye base de datos y HTTPS. |
| **VPS + Ploi o Forge** (DigitalOcean, Hetzner, Vultr) | Quien quiere control y buen precio | VPS USD 6–12 + panel USD 8–12/mes | Ploi o Forge instalan PHP, MySQL, HTTPS y los despliegues automáticos. |
| **Hosting compartido con SSH** (Hostinger, DonWeb, Ferozo) | Presupuesto mínimo | ARS bajo, pago anual | Funciona si tiene **PHP 8.3+, SSH y Composer**. Más trabajo manual. |

**Recomendación:** Laravel Cloud para arrancar rápido, o VPS + Ploi si se busca el menor costo mensual con buena estabilidad.

Requisitos en todos los casos: PHP 8.3+ (extensiones `gd`, `intl`, `pdo_mysql`, `zip`, `exif`), MySQL 8 y HTTPS. Node 24 se usa solo para compilar los estilos.

## 2. Preparar el código

1. Subir el proyecto a un repositorio **privado** de GitHub (sin el archivo `.env`, que ya está ignorado).
2. Compilar los estilos en el deploy (`npm ci && npm run build`) o, en hostings sin Node, compilarlos en la compu y subir la carpeta `public/build`.

## 3. Variables de entorno (`.env` de producción)

```dotenv
APP_NAME="IR Soluciones"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tudominio.com.ar
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=irsoluciones
DB_USERNAME=irsoluciones
DB_PASSWORD=una-clave-larga

SESSION_SECURE_COOKIE=true

# Correo (Google Workspace, Zoho, Brevo, etc.)
MAIL_MAILER=smtp
MAIL_HOST=smtp.tu-proveedor.com
MAIL_PORT=587
MAIL_USERNAME=hola@tudominio.com.ar
MAIL_PASSWORD=clave-o-app-password
MAIL_FROM_ADDRESS=hola@tudominio.com.ar
MAIL_FROM_NAME="IR Soluciones"

# Datos del negocio
IRS_BUSINESS_NAME="IR Soluciones"
IRS_WHATSAPP=5491123456789
IRS_EMAIL=hola@tudominio.com.ar
IRS_COVERAGE="CABA y GBA"
IRS_HOURS="Lunes a viernes de 9 a 18 h"
IRS_NOTIFY_EMAIL=pedidos@tudominio.com.ar
IRS_LEGAL_REVIEWED=false
IRS_QUOTE_VALIDITY_DAYS=7
IRS_GA4_ID=
IRS_META_PIXEL_ID=
IRS_SAME_AS=
IRS_REQUIRE_ADMIN_MFA=true
```

`APP_KEY` se genera una sola vez con `php artisan key:generate` y **no se cambia nunca**: si se pierde, se cierran todas las sesiones.

## 4. Comandos del primer despliegue

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate          # solo la primera vez
php artisan migrate --force
php artisan db:seed --class=CatalogSeeder --force
php artisan db:seed --class=RolesSeeder --force
php artisan storage:link
php artisan optimize
php artisan make:filament-user    # usuario de la fundadora
php artisan shield:super-admin    # darle el rol Administración
```

### Despliegue automático en el VPS (GitHub Actions)

El repositorio es `irsoluciones/` (con `web/` y `mobile/`). Cada push a `main` que toque `web/` corre `.github/workflows/deploy.yml`:

1. **Tests y compilación** en GitHub: instala dependencias, compila los estilos con Node 24 y corre todos los tests. Si un test falla, no se publica nada.
2. **Deploy:** sube los estilos compilados al VPS, actualiza el código (`git reset --hard origin/main`) y ejecuta `web/scripts/deploy.sh`. Ese script pone la web en mantenimiento, instala dependencias, migra, actualiza catálogo y permisos, cachea, ajusta permisos de carpetas, recarga PHP-FPM y vuelve a ponerla en línea (aunque algo falle).

También se puede lanzar a mano desde GitHub → Actions → «Deploy IR Soluciones» → *Run workflow*.

**Secrets del repositorio** (Settings → Secrets and variables → Actions), los mismos que en portafolio:

| Secret | Valor |
|---|---|
| `SSH_HOST` | IP o dominio del VPS |
| `SSH_USERNAME` | Usuario que despliega (dueño de `/var/www/html/irsoluciones`) |
| `SSH_PRIVATE_KEY` | Clave privada cuya pública está en `~/.ssh/authorized_keys` de ese usuario |
| `SSH_PORT` | Opcional. Si no se carga, usa `2222` |

**Preparación del VPS (una sola vez):**

```bash
# 1. Clonar (con una deploy key de solo lectura del repo en GitHub)
cd /var/www/html
git clone git@github.com:USUARIO/irsoluciones.git
cd irsoluciones/web

# 2. Base de datos MySQL y .env de producción (ver sección 3)
cp .env.example .env && nano .env
composer install --no-dev --optimize-autoloader
php artisan key:generate

# 3. Primer deploy manual (después lo hace GitHub). Los estilos se suben solos en el primer push;
#    para tenerlos antes, compilarlos en la compu y copiar web/public/build al VPS.
bash scripts/deploy.sh
php artisan make:filament-user    # usuario de la fundadora
php artisan shield:super-admin    # darle el rol Administración
```

- **Apache:** VirtualHost en `/etc/apache2/sites-available/irsoluciones.conf` con `DocumentRoot /var/www/html/irsoluciones/web/public` y `AllowOverride All` (la compresión y caché ya están en `public/.htaccess`); `sudo a2enmod rewrite headers deflate expires && sudo a2ensite irsoluciones.conf && sudo systemctl reload apache2`, y HTTPS con `sudo certbot --apache -d tudominio.com.ar -d www.tudominio.com.ar`. Con Nginx: `root /var/www/html/irsoluciones/web/public;` y `certbot --nginx` (bloques de la sección 5).
- **Lectura de PDF** para «Catálogo → Importar listado»: `sudo apt install -y poppler-utils` (instala `pdftotext`). Sin esto, Excel, CSV y texto pegado funcionan igual.
- **Cron** del usuario que despliega: `* * * * * cd /var/www/html/irsoluciones/web && php artisan schedule:run >> /dev/null 2>&1`.
- **Permisos sin contraseña** para que el script ajuste carpetas y recargue PHP (en `/etc/sudoers.d/irsoluciones`, cambiando `deploy` por el usuario):
  `deploy ALL=(root) NOPASSWD: /usr/bin/chown, /usr/bin/chmod, /usr/bin/systemctl reload php8.3-fpm`
  Si no se configura, el deploy igual termina; solo hay que recargar PHP-FPM a mano cuando algo no se actualice.

En los siguientes despliegues manuales (sin GitHub Actions; Ploi, Forge y Laravel Cloud lo hacen solos):

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=CatalogSeeder --force   # actualiza el catálogo sin duplicar
php artisan db:seed --class=RolesSeeder --force     # crea permisos nuevos; no pisa los roles ya ajustados
php artisan optimize
```

## 5. Permisos y carpetas

- El servidor web apunta a la carpeta **`public/`**, nunca a la raíz del proyecto.
- `storage/` y `bootstrap/cache/` tienen que tener permiso de escritura para el usuario del servidor web.
- Las fotos de los clientes se guardan en `storage/app/private` y **no son públicas**: solo se ven con sesión en el panel.

### Velocidad: compresión y caché

- **Apache / hosting compartido:** ya viene resuelto en `public/.htaccess` (compresión y caché de un año para `/build/assets`).
- **Nginx (VPS con Ploi o Forge):** agregar dentro del bloque `server`:

```nginx
gzip on;
gzip_types text/plain text/css text/markdown application/javascript application/json application/xml application/manifest+json image/svg+xml;

location /build/assets/ {
    expires 1y;
    add_header Cache-Control "public, max-age=31536000, immutable";
}
location /brand/ {
    expires 7d;
}
location = /sw.js {
    add_header Cache-Control "no-cache";
}
```

- **Laravel Cloud:** sirve los estáticos por CDN con compresión; no hace falta configurar nada.
- En producción (`APP_DEBUG=false`) Livewire usa su versión minificada del script.

## 6. Copias de seguridad (obligatorio)

Hay que respaldar dos cosas: la **base de datos** y las **fotos** (`storage/app/private`).

- **Laravel Cloud / Ploi / Forge:** activar los backups automáticos de la base desde su panel, y además copiar `storage/app/private` a un almacenamiento externo (S3, Backblaze o Google Drive).
- **VPS manual:** tarea diaria en cron:

```bash
# /etc/cron.d/irsoluciones-backup — todos los días a las 3:00
0 3 * * * deploy mysqldump -u irsoluciones -p'CLAVE' irsoluciones | gzip > /home/deploy/backups/db-$(date +\%F).sql.gz && tar czf /home/deploy/backups/fotos-$(date +\%F).tgz -C /home/deploy/irsoluciones/storage/app private && find /home/deploy/backups -mtime +30 -delete
```

Probar al menos una vez que el backup **se puede restaurar**.

### Seguridad

- **Segundo factor:** la primera vez que Administración entra al panel, tiene que activar el código de una app (Google Authenticator, Authy o similar) desde «Mi perfil». Guardar los códigos de recuperación en un lugar seguro.
- **Tarea programada:** agregar en el cron del servidor `* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1` (Ploi, Forge y Laravel Cloud lo traen). Borra los registros de accesos de más de 90 días.
- **Ocultar la versión de PHP:** `expose_php = Off` en el `php.ini` del servidor.
- **Cloudflare (recomendado):** poner el dominio detrás de Cloudflare (plan gratis) para frenar bots y ataques masivos antes de que lleguen al servidor. Si se usa, configurar `TrustProxies` para que Laravel vea la IP real del visitante.
- **Accesos:** Configuración → Accesos muestra cada ingreso al panel, los intentos fallidos y los bloqueos. Una cuenta se bloquea 15 minutos tras 10 contraseñas incorrectas y Administración recibe un aviso.

## 7. Errores y monitoreo

- `APP_DEBUG=false` siempre en producción.
- Revisar `storage/logs/laravel.log` o conectar un servicio de alertas (Laravel Cloud y Ploi traen uno; también sirven Sentry o Flare).
- Si un correo al cliente falla, queda registrado como **incidencia** en el historial de la solicitud.

## 8. Checklist antes de lanzar

- [ ] Catálogo completo cargado (`php artisan db:seed --class=CatalogSeeder`): el panel muestra «404 / 404».
- [ ] Datos del negocio completos en `.env` (WhatsApp, correo, cobertura, horario).
- [ ] Correo probado: hacer una solicitud con tu correo y verificar que llega la confirmación.
- [ ] Textos legales revisados y `IRS_LEGAL_REVIEWED=true`.
- [ ] Compromisos de la web confirmados por la fundadora (presupuesto sin cargo, gestión de reclamos).
- [ ] Prestadores reales cargados con su ficha de verificación.
- [ ] HTTPS activo y `APP_URL` con `https://`.
- [ ] Backups configurados y restauración probada.
- [ ] Usuario del panel con contraseña segura y segundo factor activado. Operadores creados desde Configuración → Usuarios.
- [ ] (Opcional) GA4 / píxel de Meta configurados y evento «Lead» verificado con una solicitud de prueba.
- [ ] Sitio dado de alta en **Google Search Console** y `https://tudominio.com.ar/sitemap.xml` enviado.
- [ ] Datos estructurados verificados con la [Prueba de resultados enriquecidos](https://search.google.com/test/rich-results) en el inicio, una categoría y un servicio.
- [ ] `https://tudominio.com.ar/llms.txt` abre y muestra el catálogo con los datos del negocio.
- [ ] Velocidad medida con [PageSpeed Insights](https://pagespeed.web.dev/) desde el celular.
- [ ] Perfil de **Google Business** creado con el link a la web (clave para búsquedas locales).
- [ ] Probar el flujo completo desde un celular: buscar, elegir servicios, adjuntar fotos, enviar, seguir el pedido.

Notas:
- El `robots.txt` se abre a Google solo con `APP_ENV=production`. En cualquier otro entorno bloquea la indexación.
- El comando `php artisan irs:demo` (datos de prueba) **no funciona en producción**, por seguridad.
