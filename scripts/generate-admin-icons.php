<?php
/**
 * Genera app/Support/icon-data.php a partir de la plantilla original del
 * componente de iconos (scripts/fixtures/icon-original.blade.php), que actúa
 * como referencia byte a byte.
 *
 * Uso: php scripts/generate-admin-icons.php
 */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();
$app->instance('request', Illuminate\Http\Request::create('/admin'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));
app('auth')->guard('web')->login(App\Models\User::where('username', 'admin')->first());

use App\Support\AdminIcons;

/* Vistas de referencia: la plantilla original (fixture) y la nueva. */
view()->addLocation(__DIR__ . '/fixtures');
view()->addLocation(__DIR__ . '/../resources/views/components/admin');

$fixture = file_get_contents(__DIR__ . '/fixtures/icon-original.blade.php');

/* Nombres declarados en la plantilla. */
preg_match_all("/@case\('([^']+)'\)/", $fixture, $m);
$nombres = array_values(array_unique($m[1]));
sort($nombres);

const SIZE = 13;
const CLASE = '__GENERADOR__';

$prefix = AdminIcons::header(SIZE, CLASE);
$restos = [];

$render = fn (string $name): string => view('icon-original', [
    'name' => $name, 'size' => SIZE, 'class' => CLASE,
    'attributes' => new Illuminate\View\ComponentAttributeBag([]),
])->render();

foreach ($nombres as $name) {
    $salida = $render($name);
    if (! str_starts_with($salida, $prefix)) {
        fwrite(STDERR, "FALLO: la salida de '$name' no empieza por la cabecera esperada.\n");
        fwrite(STDERR, "esperado: " . var_export($prefix, true) . "\n");
        fwrite(STDERR, "obtenido: " . var_export(substr($salida, 0, 120), true) . "\n");
        exit(1);
    }
    $restos[$name] = substr($salida, strlen($prefix));
}

/* Caso por defecto (nombre desconocido). */
$salidaDefecto = $render('__no_existe__');
if (! str_starts_with($salidaDefecto, $prefix)) {
    fwrite(STDERR, "FALLO: la salida por defecto no empieza por la cabecera esperada.\n");
    exit(1);
}
$restos['__default__'] = substr($salidaDefecto, strlen($prefix));

/* Sufijo común (cierre </svg>). */
$sufijo = '';
$min = min(array_map('strlen', $restos));
for ($i = 1; $i <= $min; $i++) {
    $trozo = substr(end($restos), -$i);
    foreach ($restos as $resto) {
        if (! str_ends_with($resto, $trozo)) {
            break 2;
        }
    }
    $sufijo = $trozo;
}

$inner = [];
foreach ($restos as $name => $resto) {
    $inner[$name] = substr($resto, 0, strlen($resto) - strlen($sufijo));
}

/* Verificación: reconstruir cada salida y comparar byte a byte. */
$errores = 0;
$comprobaciones = [];
foreach ($nombres as $name) {
    $comprobaciones[$name] = $name;
}
$comprobaciones['__no_existe__'] = '__default__';

foreach ($comprobaciones as $nombreRender => $claveInner) {
    if ($prefix . $inner[$claveInner] . $sufijo !== $render($nombreRender)) {
        $errores++;
        fwrite(STDERR, "FALLO de reconstrucción en '$nombreRender'\n");
    }
}
if ($errores > 0) {
    fwrite(STDERR, "$errores fallos; no se escribe el fichero.\n");
    exit(1);
}

/* Escritura del fichero de datos. */
$varExport = function ($valor) {
    return var_export($valor, true);
};

$lineas = "<?php\n\n";
$lineas .= "/**\n";
$lineas .= " * Datos de los iconos del panel: generado por scripts/generate-admin-icons.php\n";
$lineas .= " * a partir de scripts/fixtures/icon-original.blade.php. NO editar a mano.\n";
$lineas .= " *\n * @internal\n */\n";
$lineas .= "return [\n";
$lineas .= "    'prefix' => " . $varExport($prefix) . ",\n";
$lineas .= "    'suffix' => " . $varExport($sufijo) . ",\n";
$lineas .= "    'inner' => [\n";
ksort($inner);
foreach ($inner as $name => $html) {
    $lineas .= '        ' . $varExport($name) . ' => ' . $varExport($html) . ",\n";
}
$lineas .= "    ],\n];\n";

$destino = __DIR__ . '/../app/Support/icon-data.php';
file_put_contents($destino, $lineas);

printf("OK: %d iconos + defecto · prefijo %d B · sufijo %d B · fichero %s (%d B)\n",
    count($nombres), strlen($prefix), strlen($sufijo), basename($destino), strlen($lineas));
