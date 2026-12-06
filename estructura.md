# Estructura del proyecto — Amaranta Gótico

Documento de referencia rápida de la organización del repositorio.

## 1. Resumen

El proyecto es una aplicación web para el restaurante **Amaranta Gótico** compuesta por:

- Una **web pública** (inicio, carta, grupos, ubicación, contacto y reservas).
- Un **panel de administración** protegido con login para gestionar platos, reservas, galería, opiniones, horarios, contenido y textos.
- Una base de datos **SQLite** con contenido editable desde el panel.

Stack principal:

| Capa | Tecnología |
| --- | --- |
| Backend | PHP 8.2+ / Laravel 12 |
| Plantillas | Blade |
| Base de datos | SQLite (`database/database.sqlite`) |
| Estilos | CSS propio (público y panel) |
| JavaScript | Vanilla JS (sin framework) |
| Build opcional | Vite + Tailwind 4 (andamiaje, no usado por los layouts actuales) |
| Tests | PHPUnit 11 |
| Idioma | Español (`es`) |
| Zona horaria | `Europe/Madrid` |

> La aplicación activa es la de Laravel. En el repositorio conviven además carpetas heredadas o auxiliares (`src/PosReserva.Web`, `media/cartaweb_extracted`, `carta/`) que **no forman parte del flujo actual** de la web.

---

## 2. Árbol general

```text
amaranta_gotic/
├── app/                      # Código PHP de la aplicación
│   ├── helpers.php           # Funciones globales (textos, contenido, horarios, subidas)
│   ├── Http/
│   │   ├── Controllers/      # Controladores de la web pública
│   │   │   ├── AuthController.php
│   │   │   ├── HomeController.php
│   │   │   ├── MenuController.php
│   │   │   ├── PageController.php
│   │   │   ├── ReservationController.php
│   │   │   ├── Controller.php
│   │   │   └── Admin/        # Controladores del panel
│   ├── Models/               # Modelos Eloquent
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Support/
│       └── SiteTextCatalog.php
├── bootstrap/                # Arranque de Laravel y cachés de framework
├── carta/                    # Carpeta vacía (sin archivos)
├── config/                   # Configuración de Laravel
├── database/
│   ├── database.sqlite       # Base de datos local
│   ├── factories/
│   ├── migrations/           # Esquema de tablas
│   └── seeders/              # Datos iniciales
├── media/                    # Fotografías originales y material histórico
│   ├── carta_scribus.py
│   └── cartaweb_extracted/   # Antigua app Django de carta (heredada)
├── public/                   # Document root del servidor
│   ├── css/
│   ├── js/
│   ├── images/
│   ├── fonts/
│   ├── uploads/              # Imágenes subidas desde el panel
│   ├── index.php
│   ├── .htaccess
│   ├── favicon.ico / favicon.png
│   ├── robots.txt
│   └── hot                   # Marcador de Vite en desarrollo
├── resources/
│   ├── css/                  # CSS de Vite (no referenciado por los layouts)
│   ├── js/                   # JS de Vite (no referenciado por los layouts)
│   └── views/                # Plantillas Blade
├── routes/
│   ├── web.php               # Todas las rutas web
│   └── console.php
├── src/
│   └── PosReserva.Web/       # Implementación heredada en .NET 9 Blazor
├── storage/                  # Logs, sesiones, caché y vistas compiladas
├── tests/
│   ├── Feature/
│   └── Unit/
├── vendor/                   # Dependencias PHP (Composer)
├── node_modules/             # Dependencias JS (npm)
├── artisan
├── composer.json
├── package.json
├── phpunit.xml
├── vite.config.js
├── .env / .env.example
└── estructura.md
```

---

## 3. Backend Laravel (`app/`)

### 3.1 Controladores públicos

| Archivo | Responsabilidad |
| --- | --- |
| `app/Http/Controllers/HomeController.php` | Carga platos destacados, opiniones y galería para la portada. |
| `app/Http/Controllers/MenuController.php` | Agrupa los platos por categoría para `/menu`. |
| `app/Http/Controllers/PageController.php` | Sirve las páginas estáticas: grupos, ubicación y contacto. |
| `app/Http/Controllers/ReservationController.php` | Asistente de reservas por pasos, validación y guardado de la reserva. |
| `app/Http/Controllers/AuthController.php` | Login, registro con código de invitación y logout. |

### 3.2 Controladores del panel (`app/Http/Controllers/Admin/`)

| Archivo | Responsabilidad |
| --- | --- |
| `DashboardController.php` | Métricas, gráfico de 7 días, reservas de hoy, próximas reservas, actividad y salud del sitio. |
| `DishController.php` | Listado, creación, edición y borrado de platos. |
| `ReservationController.php` | Listado de reservas, cambio de estado y borrado. |
| `ProfileController.php` | Edición del perfil del usuario y cambio opcional de contraseña. |
| `GalleryController.php` | Subida, edición y borrado de imágenes de galería. |
| `TestimonialController.php` | Gestión de opiniones de clientes. |
| `HourController.php` | Horarios de apertura por día y turnos. |
| `ContentController.php` | Edición del contenido general del sitio (`site_contents`). |
| `TextController.php` | Edición de textos cortos de la interfaz (`site_texts`). |

### 3.3 Modelos

| Modelo | Tabla | Campos principales |
| --- | --- | --- |
| `User` | `users` | `username`, `name`, `email`, `password` (cast `hashed`) |
| `Dish` | `dishes` | `title`, `description`, `image_url`, `category`, `price_text`, `show_on_home`, `display_order` |
| `Reservation` | `reservations` | `customer_name`, `phone`, `date`, `time`, `party_size`, `children_count`, `high_chair_count`, `comments`, `status` |
| `GalleryImage` | `gallery_images` | `image_url`, `caption`, `display_order` |
| `Testimonial` | `testimonials` | `author_name`, `quote`, `display_order` |
| `BusinessHour` | `business_hours` | `day_order`, `is_open`, `shift1_start`, `shift1_end`, `shift2_start`, `shift2_end` |
| `SiteContent` | `site_contents` | Portada, estadísticas, bloques, historia, ubicación y contacto |
| `SiteText` | `site_texts` | `key` (clave primaria), `value` |

Estados de reserva: `pendiente`, `confirmada`, `cancelada`, `completada`.

### 3.4 Helpers y soporte

`app/helpers.php` (autoload de Composer) define:

- `t($key)` → texto de interfaz desde `site_texts` (cacheado).
- `site_content()` → contenido global desde `site_contents` (cacheado).
- `business_hours()` → horarios ordenados (cacheados).
- `day_names()` → nombres de los días en español.
- `hours_text($hour)` → resumen legible de un horario.
- `address_lines($address)` → divide una dirección en líneas.
- `reservation_slots($period)` → franjas de 30 minutos para comida/cena.
- `upload_image($file, $folder)` → guarda una imagen en `public/uploads/{folder}`.

`app/Support/SiteTextCatalog.php` contiene el catálogo de textos editables (clave, grupo, etiqueta, valor por defecto y si es multilínea).

`app/Providers/AppServiceProvider.php` registra un **view composer** para `layouts.admin` que entrega el número de reservas pendientes y las últimas notificaciones a la barra superior del panel.

---

## 4. Rutas (`routes/web.php`)

### 4.1 Web pública

| Método | URL | Acción | Nombre |
| --- | --- | --- | --- |
| GET | `/` | `HomeController@index` | `home` |
| GET | `/menu` | `MenuController@index` | `menu` |
| GET | `/grupos` | `PageController@grupos` | `grupos` |
| GET | `/ubicacion` | `PageController@ubicacion` | `ubicacion` |
| GET | `/contacto` | `PageController@contacto` | `contacto` |
| GET | `/reservar` | `ReservationController@create` | `reservar` |
| POST | `/reservar` | `ReservationController@store` | `reservar.store` |
| GET | `/media/{file}` | Sirve imágenes de `media/` con validación de nombre y extensión | — |

### 4.2 Autenticación

| Método | URL | Acción | Nombre |
| --- | --- | --- | --- |
| GET | `/login` | `AuthController@showLogin` | `login` |
| POST | `/login` | `AuthController@login` | `login.store` |
| GET | `/register` | `AuthController@showRegister` | `register` |
| POST | `/register` | `AuthController@register` | `register.store` |
| POST | `/logout` | `AuthController@logout` | `logout` |

El registro requiere el código `ADMIN_INVITE_CODE` definido en `.env`.

### 4.3 Panel de administración (`middleware('auth')`, prefijo `/admin`)

| Método | URL | Acción | Nombre |
| --- | --- | --- | --- |
| GET | `/admin` | `DashboardController@index` | `admin.dashboard` |
| GET | `/admin/platos` | `DishController@index` | `admin.dishes` |
| POST | `/admin/platos` | `DishController@store` | `admin.dishes.store` |
| DELETE | `/admin/platos/{dish}` | `DishController@destroy` | `admin.dishes.destroy` |
| GET | `/admin/reservas` | `ReservationController@index` | `admin.reservations` |
| PATCH | `/admin/reservas/{reservation}/estado` | `ReservationController@updateStatus` | `admin.reservations.status` |
| DELETE | `/admin/reservas/{reservation}` | `ReservationController@destroy` | `admin.reservations.destroy` |
| GET | `/admin/perfil` | `ProfileController@edit` | `admin.profile` |
| POST | `/admin/perfil` | `ProfileController@update` | `admin.profile.update` |
| GET | `/admin/galeria` | `GalleryController@index` | `admin.gallery` |
| POST | `/admin/galeria` | `GalleryController@store` | `admin.gallery.store` |
| DELETE | `/admin/galeria/{galleryImage}` | `GalleryController@destroy` | `admin.gallery.destroy` |
| GET | `/admin/testimonios` | `TestimonialController@index` | `admin.testimonials` |
| POST | `/admin/testimonios` | `TestimonialController@store` | `admin.testimonials.store` |
| DELETE | `/admin/testimonios/{testimonial}` | `TestimonialController@destroy` | `admin.testimonials.destroy` |
| GET | `/admin/horarios` | `HourController@edit` | `admin.hours` |
| POST | `/admin/horarios` | `HourController@update` | `admin.hours.update` |
| GET | `/admin/contenido` | `ContentController@edit` | `admin.content` |
| POST | `/admin/contenido` | `ContentController@update` | `admin.content.update` |
| GET | `/admin/textos` | `TextController@edit` | `admin.texts` |
| POST | `/admin/textos` | `TextController@update` | `admin.texts.update` |

> Compatibilidad: los enlaces antiguos `/admin?edit=ID` redirigen a `/admin/platos?edit=ID`.

---

## 5. Base de datos (`database/`)

### 5.1 Migraciones

| Migración | Tabla |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | `users`, reset de contraseñas y sesiones |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` |
| `2026_01_01_000001_create_site_contents_table.php` | `site_contents` |
| `2026_01_01_000002_create_site_texts_table.php` | `site_texts` |
| `2026_01_01_000003_create_dishes_table.php` | `dishes` |
| `2026_01_01_000004_create_gallery_images_table.php` | `gallery_images` |
| `2026_01_01_000005_create_testimonials_table.php` | `testimonials` |
| `2026_01_01_000006_create_business_hours_table.php` | `business_hours` |
| `2026_01_01_000007_create_reservations_table.php` | `reservations` |
| `2026_11_22_000001_add_admin_nav_hours_text.php` | Ajustes de navegación/horarios/textos |

### 5.2 Seeders

`DatabaseSeeder` ejecuta, en orden:

1. `SiteContentSeeder` — contenido inicial de la portada, historia y contacto.
2. `SiteTextSeeder` — textos de navegación y secciones.
3. `DishSeeder` — carta inicial.
4. `GallerySeeder` — imágenes de galería.
5. `TestimonialSeeder` — opiniones.
6. `BusinessHourSeeder` — horarios de los 7 días.
7. `AdminUserSeeder` — usuario administrador local.

El usuario por defecto del seeder es `admin` / `admin1234` (la contraseña puede sobrescribirse con `ADMIN_PASSWORD` en `.env`). **Cambiar en producción.**

---

## 6. Vistas Blade (`resources/views/`)

```text
resources/views/
├── layouts/
│   ├── public.blade.php      # Layout de la web pública
│   ├── admin.blade.php       # Layout premium del panel (sidebar, topbar, paleta, toasts...)
│   └── auth.blade.php        # Layout de login/registro
├── partials/
│   ├── header.blade.php
│   └── footer.blade.php
├── components/
│   ├── field.blade.php       # Campo genérico (web pública)
│   └── admin/
│       ├── icon.blade.php    # Iconos SVG tipo Lucide
│       ├── page-head.blade.php
│       ├── field.blade.php
│       ├── status.blade.php
│       └── empty.blade.php
├── auth/
│   ├── login.blade.php
│   └── register.blade.php
├── admin/
│   ├── dashboard.blade.php
│   ├── dishes.blade.php
│   ├── reservations.blade.php
│   ├── profile.blade.php
│   ├── gallery.blade.php
│   ├── testimonials.blade.php
│   ├── hours.blade.php
│   ├── content.blade.php
│   └── texts.blade.php
├── home.blade.php
├── menu.blade.php
├── grupos.blade.php
├── ubicacion.blade.php
├── contacto.blade.php
├── reservar.blade.php
└── welcome.blade.php
```

### Páginas públicas

| Vista | URL | Contenido |
| --- | --- | --- |
| `home.blade.php` | `/` | Portada con hero, platos, galería y opiniones. Usa CSS legacy adicional. |
| `menu.blade.php` | `/menu` | Carta agrupada por categorías. |
| `grupos.blade.php` | `/grupos` | Menús y eventos para grupos. |
| `ubicacion.blade.php` | `/ubicacion` | Mapa Leaflet y datos de localización. |
| `contacto.blade.php` | `/contacto` | Datos de contacto. |
| `reservar.blade.php` | `/reservar` | Asistente de reserva por pasos. |

### Páginas del panel

| Vista | URL | Función |
| --- | --- | --- |
| `dashboard.blade.php` | `/admin` | Resumen general, gráfico, reservas y accesos rápidos. |
| `dishes.blade.php` | `/admin/platos` | Tabla de platos + formulario de alta/edición. |
| `reservations.blade.php` | `/admin/reservas` | Tabla de reservas, filtros y cambio de estado. |
| `profile.blade.php` | `/admin/perfil` | Datos del usuario y contraseña. |
| `gallery.blade.php` | `/admin/galeria` | Subida y gestión de fotos. |
| `testimonials.blade.php` | `/admin/testimonios` | Alta/edición de opiniones. |
| `hours.blade.php` | `/admin/horarios` | Horarios semanales y turnos. |
| `content.blade.php` | `/admin/contenido` | Bloques de contenido de la web. |
| `texts.blade.php` | `/admin/textos` | Textos cortos agrupados por sección. |

---

## 7. Frontend y assets (`public/`)

```text
public/
├── css/
│   ├── app.css               # Estilos de la web pública
│   ├── legacy-base.css       # Base del diseño antiguo (solo home)
│   ├── legacy-site.css       # Cabecera/footer del diseño antiguo (solo home)
│   ├── legacy-home.css       # Estilos específicos de la portada antigua
│   └── admin.css             # Sistema de diseño del panel
├── js/
│   ├── app.js                # Interacciones de la web pública
│   └── admin.js              # Interacciones del panel
├── images/                   # Logotipo y fotos principales
├── fonts/                    # Inter Inter variable (woff2)
├── uploads/
│   ├── dishes/               # Imágenes subidas de platos
│   └── gallery/              # Imágenes subidas de galería
├── index.php
├── .htaccess
├── favicon.ico
├── favicon.png
├── robots.txt
└── hot                       # Archivo de Vite en modo desarrollo
```

### `public/css/admin.css`

Sistema visual del panel:

- Tema oscuro carbón con acento cobre.
- Sidebar fija/colapsable (272 px / 88 px) y drawer móvil.
- Topbar, breadcrumbs, tarjetas de estadísticas, gráficos, tablas, formularios, modales, toasts, badges y estados vacíos.
- Breakpoints responsive (escritorio, tablet y móvil).

### `public/js/admin.js`

Interacciones sin dependencias:

- Persistencia del estado del sidebar en `localStorage`.
- Drawer móvil con backdrop.
- Popovers de notificaciones y menú de usuario.
- Paleta de comandos (`Ctrl/Cmd + K`).
- Búsqueda, filtro y ordenación de tablas.
- Búsqueda de galería y filtrado de textos.
- Scrollspy en la página de contenido.
- Toggles de horarios (abierto/cerrado y segundo turno).
- Modal de confirmación para acciones destructivas.
- Toasts de éxito/error.
- Autosubmit de formularios.
- Vista previa de imágenes antes de subir.
- Aviso de cambios sin guardar en formularios largos.
- Estado de carga en botones al enviar.

### Vite

Existen `vite.config.js`, `resources/css/app.css` y `resources/js/app.js`, pero **los layouts actuales no usan Vite**: cargan directamente `/css/...` y `/js/...` desde `public/`. Vite queda como andamiaje opcional.

---

## 8. Autenticación y permisos

- Login por **nombre de usuario** y contraseña (`username`), no por email.
- Rutas del panel protegidas por el middleware `auth`.
- Todos los usuarios autenticados tienen acceso completo al panel; no hay roles adicionales implementados.
- El registro público está limitado por `ADMIN_INVITE_CODE`.
- La contraseña se cifra mediante el cast `hashed` del modelo `User`.
- El perfil permite cambiar nombre, usuario, email y, opcionalmente, contraseña (validando la contraseña actual).

---

## 9. Configuración y entorno

Variables relevantes de `.env`:

| Variable | Uso |
| --- | --- |
| `APP_NAME` | Nombre de la aplicación. |
| `APP_URL` | URL base (`http://localhost:8000` en local). |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | Idioma (`es`). |
| `DB_CONNECTION` / `DB_DATABASE` | SQLite y ruta de `database.sqlite`. |
| `SESSION_DRIVER` | `file`. |
| `CACHE_STORE` | `file`. |
| `QUEUE_CONNECTION` | `sync`. |
| `MAIL_MAILER` | `log` en local. |
| `ADMIN_PASSWORD` | Contraseña del usuario admin creado por el seeder. |
| `ADMIN_INVITE_CODE` | Código necesario para registrar nuevos usuarios. |

La zona horaria se define en `config/app.php` como `Europe/Madrid`.

### Caché de contenido

Los helpers `t()`, `site_content()` y `business_hours()` guardan datos con `rememberForever`. Los controladores del panel invalidan las claves (`site.texts`, `site.content`, `site.hours`) al guardar cambios.

---

## 10. Tests (`tests/`)

| Archivo | Cobertura |
| --- | --- |
| `tests/Feature/SmokeTest.php` | Páginas públicas, login, render de todas las páginas del panel, guardado de horarios, gestión de reservas, actualización de perfil/contraseña y asistente de reservas. |
| `tests/Feature/ExampleTest.php` | Respuesta correcta de la aplicación. |
| `tests/Unit/ExampleTest.php` | Prueba unitaria básica. |

`phpunit.xml` configura las pruebas con SQLite en memoria (`:memory:`), caché y sesión en array, y mail en array, por lo que no tocan la base de datos local.

---

## 11. Directorios heredados o auxiliares

| Ruta | Descripción |
| --- | --- |
| `src/PosReserva.Web/` | Implementación alternativa/heredada en **.NET 9 Blazor** (páginas, servicios y SQLite propios). No es la aplicación Laravel activa. |
| `media/` | Fotografías originales, logotipos y material de diseño. Las imágenes de `media/` se sirven mediante la ruta `/media/{file}`. |
| `media/cartaweb_extracted/` | Antigua aplicación **Django** para gestionar/exportar la carta. Material histórico. |
| `media/carta_scribus.py` | Script auxiliar de maquetación de carta con Scribus. |
| `carta/` | Carpeta vacía, sin archivos. |
| `public/_*.html` | Archivos temporales de depuración visual. No forman parte de la aplicación y no deberían desplegarse. |
| `resources/css/` y `resources/js/` | Assets de Vite no utilizados por los layouts actuales. |
| `welcome.blade.php` | Vista por defecto de Laravel, no usada por las rutas actuales. |

---

## 12. Comandos útiles

```bash
# Dependencias
composer install
npm install

# Entorno
copy .env.example .env        # Windows
php artisan key:generate

# Base de datos
php artisan migrate --seed
# o recrear desde cero:
php artisan migrate:fresh --seed

# Servidor de desarrollo
php artisan serve
npm run dev                   # opcional (Vite)

# Build de producción
npm run build

# Tests
php artisan test

# Limpieza de cachés
php artisan view:clear
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

---

## 13. Flujo de una petición

### Web pública

```text
Navegador
  → routes/web.php
  → Controlador (Home/Menu/Page/Reservation)
  → Modelo Eloquent + helpers cacheados
  → resources/views/layouts/public.blade.php
  → public/css/app.css + public/js/app.js
```

### Panel de administración

```text
Navegador autenticado
  → middleware auth
  → routes/web.php (prefijo /admin)
  → Controlador Admin\...
  → Modelo Eloquent
  → resources/views/layouts/admin.blade.php
  → resources/views/admin/*.blade.php
  → public/css/admin.css + public/js/admin.js
```

---

## 14. Notas de mantenimiento

- Las rutas del panel están centralizadas en `routes/web.php`.
- La carta se gestiona en `/admin/platos`; `/admin` es el dashboard.
- Los textos de interfaz se editan en `/admin/textos` y se leen con `t('clave')`.
- El contenido largo de la web se edita en `/admin/contenido` y se lee con `site_content()`.
- Las imágenes subidas desde el panel se guardan en `public/uploads/dishes` y `public/uploads/gallery`.
- No se deben borrar ni sobrescribir sin revisar los archivos con cambios locales en `public/css/app.css`, `public/css/legacy-home.css` y `resources/views/home.blade.php`.
- Para producción: cambiar la contraseña del admin, definir `ADMIN_INVITE_CODE`, desactivar `APP_DEBUG` y configurar correctamente `APP_URL` y el servidor web apuntando a `public/`.
