# IR Soluciones · Plataforma web y panel

Plataforma para recibir pedidos de servicios para el hogar, la empresa o la inmobiliaria, coordinar prestadores independientes y medir el negocio.

- **Web pública** (pensada para el celular): catálogo de 31 categorías con buscador, selección de varios servicios, solicitud con fotos y seguimiento del pedido.
- **Panel de administración** (`/admin`): solicitudes, prestadores con ficha de verificación, catálogo e indicadores.

Stack: Laravel 13 · Filament 5 · Livewire 4 · Tailwind CSS 4 · SQLite (desarrollo) o MySQL (producción).

---

## E. Instalación y puesta en marcha

Requisitos: PHP 8.3+, Composer, Node 24 (`nvm use`).

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed        # crea las tablas y carga el catálogo oficial
npm install && npm run build
php artisan make:filament-user    # crea el usuario de la administradora
php artisan shield:super-admin    # le da el rol Administración (elegí el usuario)
php artisan serve
```

- Web: http://localhost:8000
- Panel: http://localhost:8000/admin

Para desarrollar con recarga automática: `composer run dev`.

### App móvil (Expo)

Está en `../mobile` y usa la API `/api/v1` de este mismo proyecto (catálogo, búsqueda, envío de solicitudes con fotos y seguimiento).

```bash
cd ../mobile
nvm use                      # Node 24
npm install
php ../web/artisan serve --host=0.0.0.0 --port=8010   # en otra terminal: la API tiene que verse desde el celular
npx expo start               # escanear el QR con Expo Go
```

Sin configurar nada, la app busca la API en la misma compu que corre Expo, en el puerto 8010. Para otro servidor, crear `mobile/.env` con `EXPO_PUBLIC_API_URL=https://tudominio.com.ar`. Para publicar en las tiendas se usa EAS (`npx eas-cli@latest build`), que necesita una cuenta de Expo y las cuentas de Google Play y App Store.

### Tests

```bash
php artisan test
```

Los tests cubren las pruebas obligatorias que se pueden automatizar: las 31 categorías, el buscador con y sin tilde («canilla», «gotera»), la selección de varios servicios, las validaciones, las fotos, el ID único, el aviso a la administración, la protección del panel y de las fotos, y la activación o desactivación de servicios.

### Publicar en producción

La guía completa (opciones de hosting, variables, backups y checklist de lanzamiento) está en **[DEPLOY.md](DEPLOY.md)**. Resumen:

1. Servidor con PHP 8.3+, MySQL 8 y HTTPS (por ejemplo Laravel Cloud, Forge o un VPS).
2. En `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`, datos de MySQL (`DB_CONNECTION=mysql`, ...) y correo (`MAIL_*`).
3. `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
4. `php artisan migrate --force && php artisan db:seed --class=CatalogSeeder --force`
5. `php artisan optimize`
6. Las fotos se guardan en `storage/app/private`: incluí esa carpeta en los backups.

### Cargar o actualizar el catálogo

El catálogo está en `database/data/catalogo.php`. Para sumar servicios, agregalos en la lista `services` de su categoría y corré:

```bash
php artisan db:seed --class=CatalogSeeder
```

Es idempotente: no duplica servicios ni cambia los que se activaron o desactivaron desde el panel. También se pueden cargar a mano desde **Panel → Catálogo → Servicios**.

---

## F. Configuración pendiente (a completar por la fundadora)

| Dato | Dónde se completa | Estado |
|---|---|---|
| **Listado de los 404 servicios** | `database/data/catalogo.php` | ⚠️ Cargados 11 de 404 (solo los confirmados en las capturas) |
| Nombre definitivo | `.env` → `IRS_BUSINESS_NAME` | «IR Soluciones» |
| Logotipo | `public/brand/` | ✅ Recortado del archivo recibido. Conviene pedir el original en SVG o PNG transparente |
| Dominio | `.env` → `APP_URL` + hosting | Pendiente |
| WhatsApp del negocio | `.env` → `IRS_WHATSAPP` (ej. `5491123456789`) | Pendiente. Sin este dato se ocultan los botones de WhatsApp |
| Correo empresarial | `.env` → `IRS_EMAIL`, `MAIL_*` | Pendiente |
| Correo que recibe avisos de pedidos | `.env` → `IRS_NOTIFY_EMAIL` | Pendiente |
| Localidades cubiertas | `.env` → `IRS_COVERAGE` | Pendiente |
| Horario de atención | `.env` → `IRS_HOURS` | Pendiente |
| Validez del presupuesto | `.env` → `IRS_QUOTE_VALIDITY_DAYS` (ej. `7`) | Pendiente. Sin este dato no se imprime fecha de vencimiento |
| Redes y perfiles oficiales | `.env` → `IRS_SAME_AS` (links separados por coma: Instagram, Facebook, Google Business) | Opcional. Ayuda a Google y a los asistentes de IA a reconocer la marca |
| Google Analytics 4 / píxel de Meta | `.env` → `IRS_GA4_ID`, `IRS_META_PIXEL_ID` | Opcional. Sin ID no se carga ningún script |
| Usuarios del panel | Panel → Configuración → Usuarios | Crear operadores con rol «Operador» |
| Servicios activos | Panel → Servicios (activar/desactivar) | Todos activos por defecto |
| Prestadores disponibles | Panel → Prestadores | Vacío: no se cargaron prestadores ficticios |
| Identidad visual | `resources/css/app.css` (`@theme`) | ✅ Paleta y tipografías del manual de marca |
| Textos legales revisados | `resources/views/pages/privacy.blade.php`, `terms.blade.php` | Borrador. Cuando estén revisados: `IRS_LEGAL_REVIEWED=true` |
| Compromisos comerciales | Inicio y Ayuda | Confirmar: «presupuesto sin cargo», «presupuesto antes de empezar» y «nos ocupamos del reclamo» |
| Pagos (Mercado Pago) y WhatsApp Business API | — | Etapa 3 |

---

## G. Registro de limitaciones

### Funciona de verdad
- Catálogo con 31 categorías, buscador sin tildes y con sinónimos, «Desplegar todas» y selección múltiple que se conserva al navegar.
- Advertencias de seguridad por categoría (gas, electricidad, altura).
- Solicitud con validaciones, hasta 5 fotos (se pueden quitar antes de enviar), consentimiento de privacidad, límite de envíos por conexión e ID único (`SOL-AAAA-000001`).
- Aviso a la administración: notificación en el panel y, si se configura `IRS_NOTIFY_EMAIL`, por correo.
- Seguimiento del pedido con número y teléfono. La página de estado no muestra teléfono, correo ni dirección.
- Páginas indexables por categoría (`/servicios/{categoria}`) y por servicio (`/servicios/{categoria}/{servicio}`), con `sitemap.xml`, `robots.txt` (abierto solo en producción), datos estructurados para Google y vista previa al compartir en WhatsApp y redes.
- «Otro trabajo / no encuentro mi servicio» en cada categoría: consulta general por rubro, también en las categorías que todavía no tienen servicios cargados.
- Las fotos se achican y convierten a JPG en el celular antes de subirlas. Si el navegador no puede convertir un HEIC, se guarda el original y en el panel se ofrece para descargar.
- Protección contra envíos abusivos: campo trampa para bots y límite de 5 solicitudes por hora por teléfono (30 por IP, porque muchos celulares comparten IP).
- Historial de cada solicitud (recepción, cambios de estado, asignaciones, mensajes de WhatsApp, notas e incidencias), con el usuario y la fecha.
- Mensajes de WhatsApp listos según el momento del pedido (primer contacto, pedir datos, presupuesto, confirmar visita, seguimiento) y uno para el prestador **sin los datos del cliente**. Las plantillas se editan en `app/Support/WhatsAppTemplates.php`.
- Teléfonos argentinos normalizados (+549…), aunque el cliente escriba 0, 15 o +54, para que WhatsApp siempre funcione.
- Correos al cliente (si dejó correo): confirmación al recibir la solicitud y aviso en cada cambio de estado. Quedan registrados en el historial; las solicitudes de prueba nunca envían correos.
- Páginas `/empresas` e `/inmobiliarias` con formulario comercial (empresa, cargo, cantidad de propiedades, zonas, tipo de servicio y rubros). Entra al mismo embudo con su segmento.
- **Clientes:** se crean solos con cada solicitud, agrupados por teléfono. La ficha muestra todas sus solicitudes, lo facturado y notas internas; hay filtro de clientes recurrentes.
- **Prestadores sugeridos:** al asignar, primero aparecen los del rubro del pedido, ordenados por zona y verificación.
- Panel protegido con estados (Nuevo → Cotizado → Confirmado → Cerrado / Cancelado), segmento (Hogar / Empresa / Inmobiliaria), asignación de prestador, montos, notas e incidencias, y botón de WhatsApp al cliente.
- Prestadores con rubros, zonas y la ficha de verificación de 8 puntos.
- **Presupuesto imprimible:** detalle por concepto (el total se calcula solo) y observaciones. El cliente lo abre desde su seguimiento, el correo o el WhatsApp, y lo guarda en PDF desde el navegador. No muestra teléfono, correo ni dirección.
- **Tablero** (Operación → Tablero): columnas por estado y tarjetas que se arrastran. En el celular se usa el menú «Mover a…». Al pasar a Cotizado pide el monto, al Cerrar pide lo cobrado y lo pagado, y al Cancelar pide el motivo.
- **Rentabilidad** (Reportes → Rentabilidad): facturado, costo y margen por rubro y por prestador, por período. Los trabajos con varios rubros se reparten en partes iguales.
- **Roles y permisos con Filament Shield** (Configuración → Roles y Usuarios):
  - **Administración** (`super_admin`): acceso total.
  - **Operador:** gestiona solicitudes, clientes y prestadores. No ve costos, márgenes ni rentabilidad, no modifica el catálogo y no borra.
  - **Técnico:** usuario vinculado a un prestador. Ve solo «Mis trabajos» (los asignados a él), marca el avance (Confirmado / Cerrado) y carga notas o incidencias en el historial. No ve montos ni notas internas.
  - **Cliente:** usuario vinculado a una ficha de cliente. Ve solo «Mis pedidos», en modo lectura, con su estado y su presupuesto.
  - Los permisos de cada rol se pueden ajustar con casillas desde Configuración → Roles. El permiso «Ver costos, márgenes y facturación» controla los montos internos.
  - `php artisan irs:demo` crea un usuario de prueba por rol (operador, técnico y cliente) y muestra sus datos de acceso.
- **Medición:** GA4 y píxel de Meta opcionales, con eventos de solicitud enviada (`generate_lead` / `Lead`) y clic en WhatsApp (`contact` / `Contact`). La política de privacidad lo informa sola cuando se activan.
- **SEO y GEO (búsquedas en Google y en asistentes de IA):**
  - Datos estructurados: empresa y sitio con buscador (inicio), colección de servicios (categorías), servicio con preguntas frecuentes (cada servicio), preguntas frecuentes (Ayuda) y migas de pan.
  - Cada servicio tiene preguntas frecuentes visibles, armadas solo con datos reales (cobertura, disponibilidad y cómo se pide). Las preguntas generales están en `app/Support/Faq.php`, así la Ayuda, las páginas de servicio y `/llms.txt` siempre dicen lo mismo.
  - `/llms.txt`: resumen del negocio y del catálogo completo en texto simple, para que ChatGPT, Perplexity, Claude o Gemini puedan citarlo bien. Se actualiza solo con el catálogo.
  - El pie de página enlaza las 31 categorías en todas las páginas, también en el celular. Las páginas privadas (perfil, solicitud, seguimiento, presupuesto y 404) no se indexan.
- **Rendimiento:** tipografías servidas desde el propio sitio, precargadas y con fuentes de respaldo de igual medida (sin Google Fonts y sin saltos del texto), logo del encabezado en WebP de 9 KB (antes 261 KB), precarga de la página siguiente al apoyar el dedo en un enlace y caché larga de estilos, scripts y fuentes (ver DEPLOY.md).
- **App móvil (Expo SDK 58, Android, iOS y web):** las mismas cinco secciones que la web. Catálogo guardado en el celular (abre al instante y funciona sin conexión), búsqueda igual a la web, varios servicios por pedido, formulario con las mismas validaciones, fotos de la cámara o la galería achicadas antes de subir, seguimiento por número y teléfono, presupuesto y WhatsApp. Las solicitudes entran con origen «App».
- **API `/api/v1`** (pública, con límite de 120 consultas por minuto): `bootstrap`, `categories`, `search`, `requests` (enviar), `requests/lookup` y `requests/{token}`. Nunca devuelve teléfono, correo, dirección ni montos internos.
- **Modo app (PWA):** se puede instalar en el celular y muestra una página propia cuando no hay conexión.
- Indicadores calculados con datos reales: solicitudes del mes, pendientes y urgentes, conversión, facturación y margen, y consultas frente a trabajos por segmento.
- Fotos en almacenamiento privado: solo las ve quien puede ver esa solicitud (técnico, sus trabajos; cliente, sus pedidos). Los enlaces de WhatsApp con datos del cliente son solo para Administración y Operador.
- **Seguridad del panel:** bloqueo de una cuenta por 15 minutos tras 10 contraseñas incorrectas (aunque vengan de IPs distintas) con aviso a Administración, registro de ingresos en Configuración → Accesos (se guarda 90 días), segundo factor con app obligatorio para Administración (`IRS_REQUIRE_ADMIN_MFA`) y opcional para el resto.
- **Protección contra abusos:** límite de 300 consultas por minuto por IP (o por usuario con sesión) en la web y el panel, cabeceras de seguridad (marcos, tipo de contenido, referer, permisos y CSP básica) y sin la versión de PHP en las respuestas.

### Prototipo o parcial
- **Catálogo:** faltan 393 servicios. Las categorías vacías solo ofrecen la consulta general del rubro.
- **Páginas por servicio:** sin descripción propia muestran un texto genérico. Para posicionar mejor en Google conviene cargar una descripción por servicio desde el panel.
- **WhatsApp:** se usan enlaces `wa.me` con el mensaje armado. No hay envío automático.
- **Perfil del cliente:** los datos se guardan solo en el celular (localStorage). No hay cuentas de cliente.
- **Panel:** un usuario creado con `make:filament-user` no tiene rol y no puede entrar hasta asignarle uno (`shield:super-admin` o desde Usuarios). Técnicos y clientes entran al mismo panel con vistas limitadas; todavía no hay registro propio de clientes ni portal separado.
- **Presupuesto en PDF:** se genera con «Guardar como PDF» del navegador, no como archivo adjunto automático.
- **Textos legales:** borrador para revisar con un profesional.

### Falta para uso comercial (Etapa 2 y 3)
- Mensajes automáticos (WhatsApp Business API o correo al cliente cuando cambia el estado).
- Pagos integrados (Mercado Pago).
- Portal y app para prestadores, disponibilidad, reputación, contratos de mantenimiento, varias ciudades y rutas.
- App móvil: publicada en las tiendas (requiere cuentas de Expo, Google Play y App Store). Notificaciones push del estado del pedido.
