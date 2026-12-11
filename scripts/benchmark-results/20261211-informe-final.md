# Informe final de rendimiento — 2026-12-11

Auditoría y optimización del panel de Amaranta Gótico (Laravel 12 + Blade + Turbo Drive).
Mediciones con `XDEBUG_MODE=off`, PHP 8.2.12, SQLite, servidor `php artisan serve`.

## Fases aplicadas

| Fase | Qué | Dónde |
|---|---|---|
| 1 | Auditoría y baseline | `scripts/benchmark.php`, `scripts/profile-view.php` |
| 2 | **Turbo Drive** para navegar sin recargas completas | `public/vendor/turbo.min.js`, `layouts/admin.blade.php`, `public/js/admin.js` |
| 3a | **OPcache** habilitado (TTFB 500-700 ms → 60-130 ms) | `C:\xampp\php\php.ini` (backup `php.ini.bak-opcache-20261209`) |
| 3b | **Iconos del panel sin vista por icono** (151 llamadas) | `app/Support/AdminIcons.php`, `app/Support/icon-data.php`, `icon.blade.php`, `AppServiceProvider` |
| 4 | **Caché + gzip de estáticos** (`Cache-Control: immutable`, 304, gzip) | `server.php` (router de `artisan serve`) |

## 3b · Iconos: de una vista por icono a una llamada PHP

**Problema:** cada `<x-admin.icon>` creaba y renderizaba una vista completa
(componente anónimo + plantilla + `@switch` de 353 líneas). Medido con
`scripts/bench-icon-compiled.php` sobre una plantilla ya compilada:

| Antes | Después |
|---|---|
| 0,1005 ms por icono | **0,0028 ms por icono** (36×) |
| 200 iconos = 20,1 ms | 200 iconos = **0,56 ms** |

**Cómo funciona:**

1. `scripts/generate-admin-icons.php` volcó la plantilla original
   (guardada como referencia en `scripts/fixtures/icon-original.blade.php`)
   a `app/Support/icon-data.php`, verificando **byte a byte** las 74 salidas.
2. `App\Support\AdminIcons::svg()` reconstruye el SVG en PHP puro.
3. `Blade::prepareStringsForCompilationUsing()` inlina en la vista compilada
   `<?php echo AdminIcons::svg('calendar', 14, ''); ?>` cuando los atributos
   son literales (**147 de 151** llamadas). Las 4 dinámicas
   (`name="{{ … }}"`) siguen resolviéndose en tiempo de ejecución.
4. `resources/views/components/admin/icon.blade.php` queda como envoltorio
   del componente, para los usos dinámicos y por compatibilidad.

Si cambias un icono, edita **`app/Support/icon-data.php` regenerándolo**
(`php scripts/generate-admin-icons.php`); no hay caché intermedia: el PHP se
recarga en cada petición.

## Resultados por pantalla (ms, media)

| Pantalla | Baseline 09/12 | Post-OPcache 10/12 | **Final 11/12** | Δ vs baseline |
|---|---:|---:|---:|---:|
| Panel (dashboard) | 40,5 | 15,2 | **12,4** | −69 % |
| Calendario | 135,4 | 52,0 | **35,5** | −74 % |
| Clientes | 72,0 | 23,2 | **13,4** | −81 % |
| Carta (platos) | 57,7 | 14,5 | **8,8** | −85 % |
| Configuración | 62,2 | 12,4 | **12,0** | −81 % |
| Galería | 31,2 | 14,9 | **6,6** | −79 % |
| Opiniones | 34,2 | 17,0 | **6,4** | −81 % |
| Horarios | 46,7 | 18,9 | **7,0** | −85 % |
| Contenido | 65,8 | 16,8 | **9,3** | −86 % |
| Textos | 114,5 | 20,4 | **9,8** | −91 % |
| Perfil | 42,0 | 15,1 | **6,6** | −84 % |
| Home (pública) | 26,5 | 29,9 | **13,0** | −51 % |
| Menú (pública) | 21,9 | 17,3 | **12,3** | −44 % |
| Reservar (pública) | 20,9 | 23,1 | **9,2** | −56 % |

Informes crudos: `20261209-201705.md` (baseline), `20261210-202512.md` (post-OPcache),
`20261211-232002.md` (final).

### Desglose controlador vs vista (`scripts/profile-view.php`)

| Pantalla | Antes (ctrl / vista) | **Ahora (ctrl / vista)** |
|---|---|---|
| Calendario | 12,06 / 38,98 ms | **10,17 / 28,07 ms** |
| Textos | 0,64 / 15,74 ms | **0,65 / 10,23 ms** |
| Dashboard | 5,21 / 9,97 ms | **5,15 / 5,38 ms** |
| Clientes | 2,76 / 20,78 ms | **1,35 / 4,75 ms** |

El ahorro está en la vista (iconos); el controlador no se tocó.

## Navegación entre pantallas (`scripts/benchmark-nav.mjs 3`)

| Modo | Antes | **Ahora** |
|---|---:|---:|
| Recarga completa | 371 ms · 11 peticiones · 235 KB | **202 ms · 11 peticiones · 235 KB** |
| **Turbo (sin recarga)** | 114 ms · 3 peticiones · 0 KB | **69 ms · 3 peticiones · 0 KB** |

Por pantalla en modo Turbo: Panel 52 ms · Calendario 92 ms · Clientes 77 ms ·
Carta 70 ms · Configuración 54 ms.

## Verificación (todo sigue funcionando)

- **Salida idéntica:** `scripts/snapshot-pages.php` compara el HTML de las 14
  pantallas antes/después → **byte a byte igual** en 13; la única diferencia es
  “3 días” → “4 días” en el panel, por el paso del tiempo entre capturas.
  Instantáneas en `scripts/snapshots/{before,after}`.
- **E2E (`node scripts/e2e-turbo.mjs`): 22/22 PASS** (navegación, filtros,
  atrás/adelante, POST sin recarga, logout, cero errores de consola).
- **Tests (`php artisan test`): 3 failed / 12 passed**, idéntico al baseline
  (los 3 fallos son preexistentes en `SmokeTest`, de rutas antiguas).
- **`php artisan view:cache`** compila todas las vistas con el nuevo hook.
- Consultas SQL por pantalla **sin cambios** (mismo nº que en el baseline).

## Cómo reproducir las mediciones

```bash
php scripts/benchmark.php 7              # tiempos + SQL + KB por pantalla
node scripts/benchmark-nav.mjs 3         # recarga vs Turbo
node scripts/e2e-turbo.mjs               # 22 comprobaciones E2E
php artisan test                         # tests
php scripts/profile-view.php             # controlador vs vista
php scripts/bench-icon-compiled.php      # coste por icono
php scripts/snapshot-pages.php <dir>     # instantáneas HTML para comparar
php scripts/generate-admin-icons.php     # regenera icon-data.php
```

## Pendiente (no abordado por riesgo/bajo retorno)

- `DashboardController`: 10 consultas → agregado en una sola.
- View composer de `layouts.admin`: 2 consultas por página → caché.
- `storage/profiling/` (19 MB) es un artefacto de perfiles sin ignorar en git.
