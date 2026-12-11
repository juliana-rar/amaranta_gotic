<?php
/** Perfil rápido: separa tiempo de controlador vs render de vista. Uso: php scripts/profile-view.php */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

function bench(string $label, callable $controller): void
{
    $view = $controller(); // warmup
    $view->render();
    $ctrl = [];
    $rend = [];
    $html = '';
    for ($i = 0; $i < 5; $i++) {
        $t0 = hrtime(true);
        $view = $controller();
        $t1 = hrtime(true);
        $html = $view->render();
        $t2 = hrtime(true);
        $ctrl[] = ($t1 - $t0) / 1e6;
        $rend[] = ($t2 - $t1) / 1e6;
    }
    printf("%-34s controlador %7.2f ms | vista %7.2f ms | total %7.2f ms | HTML %s\n",
        $label,
        array_sum($ctrl) / count($ctrl),
        array_sum($rend) / count($rend),
        (array_sum($ctrl) + array_sum($rend)) / count($ctrl),
        number_format(strlen($html) / 1024, 1) . ' KB');
}

// Login para tener usuario autenticado en controladores que lo necesitan
$app->instance('request', Illuminate\Http\Request::create('/admin/calendario'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));
$user = App\Models\User::where('username', 'admin')->first();
app('auth')->guard('web')->login($user);

$cases = [
    'CalendarController@index' => function () {
        $req = Illuminate\Http\Request::create('/admin/calendario');
        $view = (new App\Http\Controllers\Admin\CalendarController())->index($req);
        return $view;
    },
    'TextController@edit' => function () {
        $view = (new App\Http\Controllers\Admin\TextController())->edit();
        return $view;
    },
    'DashboardController@index' => function () {
        $req = Illuminate\Http\Request::create('/admin');
        $view = (new App\Http\Controllers\Admin\DashboardController())->index($req);
        return $view;
    },
    'ClientController@index' => function () {
        $view = (new App\Http\Controllers\Admin\ClientController())->index();
        return $view;
    },
];

foreach ($cases as $label => $fn) {
    bench($label, $fn);
}
