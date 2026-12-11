<?php
/** Desglose del coste de un icono: máquina de componentes vs render de la plantilla. */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Http\Kernel::class)->bootstrap();

$app->instance('request', Illuminate\Http\Request::create('/admin/calendario'));
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));

$attrs = [
    'name' => 'calendar',
    'size' => 14,
    'class' => '',
    'attributes' => new Illuminate\View\ComponentAttributeBag([]),
];

/* Plantilla suelta (sin componente). */
view()->share('errors', new Illuminate\Support\ViewErrorBag(new Illuminate\Support\MessageBag));
for ($i = 0; $i < 200; $i++) {
    view('components.admin.icon', $attrs)->render();
}
$n = 2000;
$t0 = hrtime(true);
for ($i = 0; $i < $n; $i++) {
    view('components.admin.icon', $attrs)->render();
}
$soloVista = (hrtime(true) - $t0) / 1e6;

/* Componente completo (lo que usa la app). */
for ($i = 0; $i < 200; $i++) {
    Illuminate\Support\Facades\Blade::render('<x-admin.icon name="calendar" :size="14" />');
}
$t0 = hrtime(true);
for ($i = 0; $i < $n; $i++) {
    Illuminate\Support\Facades\Blade::render('<x-admin.icon name="calendar" :size="14" />');
}
$componente = (hrtime(true) - $t0) / 1e6;

printf(
    "%d iconos · plantilla sola %.2f ms (%.3f ms/ud) · componente %.2f ms (%.3f ms/ud) · máquina de componentes %.3f ms/ud\n",
    $n,
    $soloVista,
    $soloVista / $n,
    $componente,
    $componente / $n,
    ($componente - $soloVista) / $n
);
