<?php
/**
 * Instantánea del HTML de cada pantalla del panel (para verificar que una
 * optimización no cambia ni un byte de la salida).
 *
 * Uso: php scripts/snapshot-pages.php <directorio>
 */
declare(strict_types=1);

$destino = $argv[1] ?? (__DIR__ . '/snapshots/' . date('Ymd-His'));
@mkdir($destino, 0777, true);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$pages = [
    'dashboard'    => '/admin',
    'calendario'   => '/admin/calendario',
    'clientes'     => '/admin/clientes',
    'carta'        => '/admin/platos',
    'config'       => '/admin/configuracion',
    'galeria'      => '/admin/galeria',
    'opiniones'    => '/admin/testimonios',
    'horarios'     => '/admin/horarios',
    'contenido'    => '/admin/contenido',
    'textos'       => '/admin/textos',
    'perfil'       => '/admin/perfil',
    'home'         => '/',
    'menu'         => '/menu',
    'reservar'     => '/reservar',
];

$cookies = [];

function pedir(string $uri, array $cookies, array $data = null): Symfony\Component\HttpFoundation\Response
{
    global $kernel;
    $server = ['HTTP_HOST' => 'localhost', 'HTTPS' => 'off'];
    $request = $data === null
        ? Illuminate\Http\Request::create('http://localhost:8000' . $uri, 'GET', [], $cookies, [], $server)
        : Illuminate\Http\Request::create('http://localhost:8000' . $uri, 'POST', $data, $cookies, [], $server);

    return $kernel->handle($request);
}

function cookiesDe(Symfony\Component\HttpFoundation\Response $response, array $cookies): array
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

// Login
$login = pedir('/login', []);
$cookies = cookiesDe($login, $cookies);
preg_match('/name="_token" value="([^"]+)"/', $login->getContent(), $m);
$loginPost = pedir('/login', $cookies, ['_token' => $m[1] ?? '', 'username' => 'admin', 'password' => 'admin1234']);
$cookies = cookiesDe($loginPost, $cookies);

$n = 0;
foreach ($pages as $slug => $uri) {
    $res = pedir($uri, $cookies);
    $cookies = cookiesDe($res, $cookies);
    $html = (string) $res->getContent();
    // El token CSRF cambia con la sesión: lo neutralizamos para poder comparar.
    $html = preg_replace('/(name="_token" value=")[^"]+(")/', '$1TOKEN$2', $html);
    $html = preg_replace('/(csrf-token" content=")[^"]+(")/', '$1TOKEN$2', $html);
    file_put_contents($destino . '/' . $slug . '.html', $html);
    printf("%-12s %s · %d · %.1f KB\n", $slug, $res->getStatusCode(), strlen($html), strlen($html) / 1024);
    $n++;
}

echo "\n$n instantáneas en $destino\n";
