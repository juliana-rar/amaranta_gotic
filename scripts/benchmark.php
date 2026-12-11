<?php

/**
 * Benchmark interno de la aplicación (sin red):
 *  - tiempo medio de render por pantalla
 *  - número de consultas SQL por pantalla
 *  - tamaño de la respuesta HTML
 *  - número y peso de recursos referenciados por cada página
 *
 * Uso:  php -dxdebug.mode=off scripts/benchmark.php [iteraciones]
 * Guarda resultados en scripts/benchmark-results/<timestamp>.md
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
$iterations = max(1, (int) ($argv[1] ?? 5));

/** @var \Illuminate\Config\Repository $config */
$config = $app['config'];

$pages = [
    'Panel (dashboard)'      => '/admin',
    'Calendario'             => '/admin/calendario',
    'Clientes'               => '/admin/clientes',
    'Carta (platos)'         => '/admin/platos',
    'Configuración'          => '/admin/configuracion',
    'Galería'                => '/admin/galeria',
    'Opiniones'              => '/admin/testimonios',
    'Horarios'               => '/admin/horarios',
    'Contenido'              => '/admin/contenido',
    'Textos'                 => '/admin/textos',
    'Perfil'                 => '/admin/perfil',
    'Home (pública)'         => '/',
    'Menú (pública)'         => '/menu',
    'Reservar (pública)'     => '/reservar',
];

$cookies = [];

function makeRequest(string $uri, array $cookies, array $data = null): Symfony\Component\HttpFoundation\Response
{
    global $kernel;
    $server = ['HTTP_HOST' => 'localhost', 'HTTPS' => 'off'];
    $request = $data === null
        ? Illuminate\Http\Request::create('http://localhost:8000' . $uri, 'GET', [], $cookies, [], $server)
        : Illuminate\Http\Request::create('http://localhost:8000' . $uri, 'POST', $data, $cookies, [], $server);

    return $kernel->handle($request);
}

function collectCookies(Symfony\Component\HttpFoundation\Response $response, array $cookies): array
{
    foreach ($response->headers->getCookies() as $cookie) {
        if ($cookie->getValue() === null || $cookie->getValue() === '') {
            unset($cookies[$cookie->getName()]);
            continue;
        }
        $cookies[$cookie->getName()] = $cookie->getValue();
    }

    return $cookies;
}

// --- Login -----------------------------------------------------------------
$login = makeRequest('/login', []);
$cookies = collectCookies($login, $cookies);
$html = $responseHtml = method_exists($login, 'getContent') ? $login->getContent() : '';
preg_match('/name="_token" value="([^"]+)"/', $html, $m);
$token = $m[1] ?? '';

$loginPost = makeRequest('/login', $cookies, [
    '_token' => $token,
    'username' => 'admin',
    'password' => 'admin1234',
]);
$cookies = collectCookies($loginPost, $cookies);

if (str_contains($loginPost->getContent() ?? '', 'name="username"')) {
    fwrite(STDERR, "AVISO: login fallido, se miden páginas públicas sin sesión.\n");
}

// --- Medición --------------------------------------------------------------
$db = $app['db'];
$results = [];

foreach ($pages as $label => $uri) {
    $times = [];
    $queries = 0;
    $bytes = 0;
    $status = 0;

    // Warmup (compila vistas, abre sesiones, etc.)
    $warm = makeRequest($uri, $cookies);
    $cookies = collectCookies($warm, $cookies);
    $status = $warm->getStatusCode();

    for ($i = 0; $i < $iterations; $i++) {
        $db->enableQueryLog();
        $db->flushQueryLog();
        $start = hrtime(true);
        $response = makeRequest($uri, $cookies);
        $elapsed = (hrtime(true) - $start) / 1e6;
        $log = $db->getQueryLog();
        $db->disableQueryLog();
        $cookies = collectCookies($response, $cookies);

        $times[] = $elapsed;
        $queries = count($log);
        $bytes = strlen($response->getContent() ?? '');
        $status = $response->getStatusCode();
    }

    sort($times);
    $avg = array_sum($times) / count($times);
    $min = $times[0];
    $max = $times[count($times) - 1];

    // Recursos referenciados
    $body = $response->getContent() ?? '';
    preg_match_all('/(?:src|href)="([^"]+)"/', $body, $rm);
    $refs = array_values(array_unique(array_filter($rm[1], fn ($r) => !str_starts_with($r, '#') && !str_starts_with($r, 'data:'))));
    $localRefs = array_values(array_filter($refs, fn ($r) => str_starts_with($r, '/') && !str_starts_with($r, '//')));

    $results[] = [
        'label' => $label,
        'uri' => $uri,
        'status' => $status,
        'avg' => $avg,
        'min' => $min,
        'max' => $max,
        'queries' => $queries,
        'bytes' => $bytes,
        'refs' => count($localRefs),
        'refsList' => $localRefs,
    ];
}

// --- Recursos estáticos ----------------------------------------------------
$static = [];
foreach (['/css/admin.css', '/js/admin.js', '/css/app.css', '/js/app.js'] as $asset) {
    $file = public_path(ltrim($asset, '/'));
    if (is_file($file)) {
        $static[$asset] = filesize($file);
    }
}

// --- Informe ----------------------------------------------------------------
$dir = __DIR__ . '/benchmark-results';
if (! is_dir($dir)) mkdir($dir, 0777, true);
$stamp = date('Ymd-His');
$file = $dir . '/' . $stamp . '.md';

$md = "# Benchmark " . date('Y-m-d H:i:s') . "\n\n";
$md .= "- Iteraciones por pantalla: $iterations\n";
$md .= "- PHP " . PHP_VERSION . "\n";
$md .= "- Laravel " . app()->version() . "\n\n";
$md .= "| Pantalla | HTTP | Media (ms) | Mín (ms) | Máx (ms) | SQL | HTML (KB) | Recursos |\n";
$md .= "|---|---|---|---|---|---|---|---|\n";
foreach ($results as $r) {
    $md .= sprintf("| %s | %d | %.1f | %.1f | %.1f | %d | %.1f | %d |\n",
        $r['label'], $r['status'], $r['avg'], $r['min'], $r['max'], $r['queries'], $r['bytes'] / 1024, $r['refs']);
}
$md .= "\n## Recursos por pantalla\n\n";
foreach ($results as $r) {
    $md .= "- **{$r['label']}**: " . implode(', ', $r['refsList']) . "\n";
}
$md .= "\n## Activos estáticos (bytes sin comprimir)\n\n";
foreach ($static as $asset => $size) {
    $md .= "- $asset: " . number_format($size) . " B\n";
}

file_put_contents($file, $md);

// Consola
$w = 0;
foreach ($results as $r) $w = max($w, strlen($r['label']));
printf("%-{$w}s  %6s %9s %6s %8s %8s\n", 'Pantalla', 'HTTP', 'Media ms', 'SQL', 'HTML KB', 'Recursos');
foreach ($results as $r) {
    printf("%-{$w}s  %6d %9.1f %6d %8.1f %8d\n", $r['label'], $r['status'], $r['avg'], $r['queries'], $r['bytes'] / 1024, $r['refs']);
}
echo "\nInforme: $file\n";
