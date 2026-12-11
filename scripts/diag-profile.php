<?php
/* Diagnóstico: ¿qué crece al parsear el perfil? */
$f = $argv[1];
$fp = fopen($f, 'rb');
$ids = [];
$nombres = 0;
$lineas = 0;
$fnLines = 0;
$maxId = 0;
$t0 = microtime(true);
while (($l = fgets($fp)) !== false) {
    $lineas++;
    if ($l[0] === 'f' && $l[1] === 'n' && $l[2] === '=') {
        $fnLines++;
        if (preg_match('/^\((\d+)\)/', substr($l, 3), $m)) {
            $ids[$m[1]] = 1;
            $id = (int) $m[1];
            if ($id > $maxId) {
                $maxId = $id;
            }
        }
        continue;
    }
    if ($lineas % 5000000 === 0) {
        printf("lineas %dM · ids únicos %d · maxId %d · mem %.0f MB · %.1fs\n", (int) ($lineas / 1e6), count($ids), $maxId, memory_get_usage(true) / 1048576, microtime(true) - $t0);
    }
}
printf("TOTAL lineas %d · fn= %d · ids únicos %d · maxId %d · mem %.1f MB\n", $lineas, $fnLines, count($ids), $maxId, memory_get_usage(true) / 1048576);
