<?php
/** Perfila UNA pantalla: php scripts/profile-one.php text|calendar|dashboard|clients */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$app->instance('request', Illuminate\Http\Request::create('/admin/calendario'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));
$user = App\Models\User::where('username', 'admin')->first();
app('auth')->guard('web')->login($user);

$cases = [
    'text' => fn () => (new App\Http\Controllers\Admin\TextController())->edit(),
    'calendar' => fn () => (new App\Http\Controllers\Admin\CalendarController())->index(Illuminate\Http\Request::create('/admin/calendario')),
    'dashboard' => fn () => (new App\Http\Controllers\Admin\DashboardController())->index(Illuminate\Http\Request::create('/admin')),
    'clients' => fn () => (new App\Http\Controllers\Admin\ClientController())->index(),
];

$key = $argv[1] ?? 'calendar';
$view = $cases[$key]();
$view->render();

$t = [];
for ($i = 0; $i < 5; $i++) {
    $t0 = hrtime(true);
    $cases[$key]()->render();
    $t[] = (hrtime(true) - $t0) / 1e6;
}
printf("%s: media %.2f ms\n", $key, array_sum($t) / count($t));
