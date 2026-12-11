<?php
/** Cuenta iconos renderizados por pantalla y estima su coste. Uso: php scripts/count-icons.php */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$app->instance('request', Illuminate\Http\Request::create('/admin/calendario'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));
$user = App\Models\User::where('username', 'admin')->first();
app('auth')->guard('web')->login($user);

$cases = [
    'dashboard' => fn () => (new App\Http\Controllers\Admin\DashboardController())->index(Illuminate\Http\Request::create('/admin')),
    'calendario' => fn () => (new App\Http\Controllers\Admin\CalendarController())->index(Illuminate\Http\Request::create('/admin/calendario')),
    'clientes' => fn () => (new App\Http\Controllers\Admin\ClientController())->index(),
    'carta' => fn () => (new App\Http\Controllers\Admin\DishController())->index(Illuminate\Http\Request::create('/admin/platos')),
    'textos' => fn () => (new App\Http\Controllers\Admin\TextController())->edit(),
];

foreach ($cases as $label => $fn) {
    $html = $fn()->render();
    $icons = substr_count($html, 'class="adm-icon');
    printf("%-12s %4d iconos  antes ≈ %5.1f ms · ahora ≈ %4.2f ms  (ahorro %.1f ms)  ·  HTML %.0f KB\n",
        $label, $icons, $icons * 0.1005, $icons * 0.0028, $icons * (0.1005 - 0.0028), strlen($html) / 1024);
}

echo "\nCostes medidos con scripts/bench-icon-compiled.php (vista ya compilada):\n";
echo "  · componente anónimo + plantilla: 0,1005 ms/ud (antes)\n";
echo "  · inlinado AdminIcons::svg():     0,0028 ms/ud (ahora)\n";
