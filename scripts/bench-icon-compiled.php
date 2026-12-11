<?php
/**
 * Coste real de los iconos en una página:
 * una plantilla con N <x-admin.icon> ya compilada vs la misma salida generada sin componentes.
 */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$app->instance('request', Illuminate\Http\Request::create('/admin/calendario'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));

$nombres = ['calendar', 'users', 'utensils', 'cog', 'search', 'plus', 'edit', 'trash', 'check', 'xmark'];
$n = 200;

/* Plantilla A: componentes reales (lo que hace la app). */
$tags = [];
for ($i = 0; $i < $n; $i++) {
    $tags[] = sprintf('<x-admin.icon name="%s" :size="%d" />', $nombres[$i % count($nombres)], 14 + ($i % 3));
}
file_put_contents(__DIR__ . '/../resources/views/__bench_a.blade.php', implode("\n", $tags));

/* Plantilla B: misma salida esperada, sin componentes (render directo de la plantilla del icono). */
$directos = [];
for ($i = 0; $i < $n; $i++) {
    $directos[] = sprintf(
        '@include(\'components.admin.icon\', ["name" => "%s", "size" => %d, "attributes" => new Illuminate\View\ComponentAttributeBag([])])',
        $nombres[$i % count($nombres)],
        14 + ($i % 3)
    );
}
file_put_contents(__DIR__ . '/../resources/views/__bench_b.blade.php', implode("\n", $directos));

/* Plantilla C: cero trabajo (líneas vacías) para el suelo de referencia. */
file_put_contents(__DIR__ . '/../resources/views/__bench_c.blade.php', str_repeat("\n", $n));

$medias = [];
foreach (['A componentes' => '__bench_a', 'B include' => '__bench_b', 'C vacío' => '__bench_c'] as $label => $vista) {
    view($vista)->render();                       // compila
    $t0 = hrtime(true);
    $rondas = 20;
    for ($i = 0; $i < $rondas; $i++) {
        view($vista)->render();
    }
    $ms = (hrtime(true) - $t0) / 1e6 / $rondas;
    $medias[$label] = $ms;
    printf("%-14s %7.3f ms/página  (%.4f ms/icono)\n", $label, $ms, $ms / $n);
}

printf("\nCoste neto de %d componentes: %.3f ms → %.4f ms/ud\n", $n, $medias['A componentes'] - $medias['C vacío'], ($medias['A componentes'] - $medias['C vacío']) / $n);
printf("Coste neto de %d includes:    %.3f ms → %.4f ms/ud\n", $n, $medias['B include'] - $medias['C vacío'], ($medias['B include'] - $medias['C vacío']) / $n);

@unlink(__DIR__ . '/../resources/views/__bench_a.blade.php');
@unlink(__DIR__ . '/../resources/views/__bench_b.blade.php');
@unlink(__DIR__ . '/../resources/views/__bench_c.blade.php');
