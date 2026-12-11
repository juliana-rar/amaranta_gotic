<?php
/** Dump de consultas SQL de una pantalla concreta. Uso: php scripts/queries.php /admin/calendario */
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$uri = $argv[1] ?? '/admin/calendario';
$cookies = [];

$handle = function (string $uri, array $cookies, array $data = null) use ($kernel) {
    $server = ['HTTP_HOST' => 'localhost'];
    $req = $data === null
        ? Illuminate\Http\Request::create('http://localhost:8000' . $uri, 'GET', [], $cookies, [], $server)
        : Illuminate\Http\Request::create('http://localhost:8000' . $uri, 'POST', $data, $cookies, [], $server);
    return $kernel->handle($req);
};

$r = $handle('/login', []);
foreach ($r->headers->getCookies() as $c) $cookies[$c->getName()] = $c->getValue();
preg_match('/name="_token" value="([^"]+)"/', $r->getContent(), $m);
$r = $handle('/login', $cookies, ['_token' => $m[1] ?? '', 'username' => 'admin', 'password' => 'admin1234']);
foreach ($r->headers->getCookies() as $c) $cookies[$c->getName()] = $c->getValue();

$handle($uri, $cookies); // warmup

$db = $app['db'];
$db->enableQueryLog();
$r = $handle($uri, $cookies);
$log = $db->getQueryLog();
$db->disableQueryLog();

printf("%s -> HTTP %d, %d consultas, %.1f KB\n\n", $uri, $r->getStatusCode(), count($log), strlen($r->getContent()) / 1024);

foreach ($log as $i => $q) {
    printf("#%02d [%6.2f ms] %s%s\n", $i + 1, $q['time'],
        preg_replace('/\s+/', ' ', $q['query']),
        isset($q['bindings']) && $q['bindings'] ? '  -- ' . json_encode($q['bindings']) : '');
}
