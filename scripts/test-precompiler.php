<?php
/** Prueba unitaria rápida del precompilador de iconos. */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$archivos = glob(__DIR__ . '/../resources/views/**/*.blade.php') ?: [];
$archivos = array_merge($archivos, glob(__DIR__ . '/../resources/views/*.blade.php') ?: []);

$total = 0;
$inlinados = 0;
$fallidos = [];

foreach ($archivos as $archivo) {
    $src = file_get_contents($archivo);
    if (! str_contains($src, '<x-admin.icon')) {
        continue;
    }
    $tags = preg_match_all('/<x-admin\.icon\b[^>]*>/', $src, $m) ?: 0;
    $out = App\Support\AdminIcons::precompile($src);
    $dentro = preg_match_all('/AdminIcons::svg\(/', $out) ?: 0;
    $total += $tags;
    $inlinados += $dentro;
    if ($dentro !== $tags) {
        $fallidos[] = sprintf('%s: %d tags, %d inlinados', basename($archivo), $tags, $dentro);
    }
}

printf("Tags: %d · inlinados: %d\n", $total, $inlinados);
foreach ($fallidos as $f) {
    echo "  - $f\n";
}
