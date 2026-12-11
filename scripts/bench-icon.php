<?php
/**
 * Mide el coste de renderizar el componente x-admin.icon a partir de un string
 * (compila en cada llamada: sirve para comparar caminos, no como coste real).
 * El coste real de una vista ya compilada está en scripts/bench-icon-compiled.php.
 *
 * Uso: php scripts/bench-icon.php
 */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$svg = '<x-admin.icon name="calendar" :size="14" />';
$raw = '<svg class="adm-icon" width="14" height="14" viewBox="0 0 24 24"></svg>';

/* Calentar: compilación de la plantilla y del componente. */
for ($i = 0; $i < 100; $i++) {
    Illuminate\Support\Facades\Blade::render($svg);
    Illuminate\Support\Facades\Blade::render($raw);
}

$n = 2000;

$t0 = hrtime(true);
for ($i = 0; $i < $n; $i++) {
    Illuminate\Support\Facades\Blade::render($svg);
}
$component = (hrtime(true) - $t0) / 1e6;

$t0 = hrtime(true);
for ($i = 0; $i < $n; $i++) {
    Illuminate\Support\Facades\Blade::render($raw);
}
$directo = (hrtime(true) - $t0) / 1e6;

printf(
    "%d renders · componente %.2f ms (%.3f ms/ud) · plantilla directa %.2f ms (%.3f ms/ud) · sobrecoste %.3f ms/ud\n",
    $n,
    $component,
    $component / $n,
    $directo,
    $directo / $n,
    ($component - $directo) / $n
);
