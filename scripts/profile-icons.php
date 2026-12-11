<?php
/**
 * Genera un perfil Xdebug del render de una vista (solo genera; el parser va aparte).
 *
 * Uso:
 *   php -d xdebug.mode=profile -d xdebug.start_with_request=yes ^
 *       -d xdebug.output_dir=C:\...\scripts\profiles -d xdebug.profiler_output_name=icons.%p.xdg ^
 *       scripts/profile-icons.php calendario [repeticiones]
 *
 * Después: php scripts/parse-profile.php
 */
declare(strict_types=1);

$caso = $argv[1] ?? 'calendario';
$repeticiones = (int) ($argv[2] ?? 5);
$dir = __DIR__ . '/profiles';
@mkdir($dir, 0777, true);
foreach (glob($dir . '/*.xdg') ?: [] as $f) {
    @unlink($f);
}

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();
$app->instance('request', Illuminate\Http\Request::create('/admin/calendario'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));
app('auth')->guard('web')->login(App\Models\User::where('username', 'admin')->first());

$controllers = [
    'calendario' => fn () => (new App\Http\Controllers\Admin\CalendarController())->index(app('request')),
    'clientes'   => fn () => (new App\Http\Controllers\Admin\ClientController())->index(),
    'dashboard'  => fn () => (new App\Http\Controllers\Admin\DashboardController())->index(app('request')),
    'textos'     => fn () => (new App\Http\Controllers\Admin\TextController())->index(),
];

if (! isset($controllers[$caso])) {
    fwrite(STDERR, "Caso desconocido: {$caso} (" . implode(', ', array_keys($controllers)) . ")\n");
    exit(1);
}

$view = $controllers[$caso]();
$view->render();   // compila (queda fuera de la media si queréis, pero se perfila igual)

$t0 = hrtime(true);
for ($i = 0; $i < $repeticiones; $i++) {
    $view = $controllers[$caso]();
    $view->render();
}
printf("%s × %d renders: %.2f ms (media %.2f ms)\n", $caso, $repeticiones, (hrtime(true) - $t0) / 1e6, (hrtime(true) - $t0) / 1e6 / $repeticiones);
