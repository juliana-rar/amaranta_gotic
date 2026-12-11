<?php
/**
 * Parsea el perfil cachegrind más reciente de scripts/profiles y muestra
 * las funciones con más coste propio (tiempo, unidades de 10 ns).
 *
 * Uso: php scripts/parse-profile.php [ruta-perfil]
 */
declare(strict_types=1);

$perfil = null;
$filtro = null;
foreach (array_slice($argv, 1) as $arg) {
    if (is_file($arg)) {
        $perfil = $arg;
    } else {
        $filtro = $arg;
    }
}
$perfil = $perfil ?? (glob(__DIR__ . '/profiles/*.xdg')[0] ?? null);
if (! $perfil || ! is_file($perfil)) {
    fwrite(STDERR, "No hay perfil. Ejecuta primero scripts/profile-icons.php\n");
    exit(1);
}

$nombres = [];
$actualId = null;
$auto = [];
$flId = null;
$flNombres = [];
$porArchivo = [];
$lineas = 0;
$fp = fopen($perfil, 'rb');
while (($linea = fgets($fp)) !== false) {
    $lineas++;
    if (str_starts_with($linea, 'fl=')) {
        if (preg_match('/^\((\d+)\)(?:\s+(.*))?$/', trim(substr($linea, 3)), $m)) {
            $flId = $m[1];
            if (($m[2] ?? '') !== '') {
                $flNombres[$flId] = $m[2];
            }
        } else {
            $flId = null;
        }
        continue;
    }
    if (str_starts_with($linea, 'fn=')) {
        if (preg_match('/^\((\d+)\)(?:\s+(.*))?$/', trim(substr($linea, 3)), $m)) {
            $actualId = $m[1];
            if (($m[2] ?? '') !== '') {
                $nombres[$actualId] = $m[2];
            }
        } else {
            $actualId = null;
        }
        continue;
    }
    if ($actualId !== null && preg_match('/^\s*\d+\s+(-?\d+)/', $linea, $m)) {
        $coste = (int) $m[1];
        $auto[$actualId] = ($auto[$actualId] ?? 0) + $coste;
        if ($flId !== null) {
            $porArchivo[$flId] = ($porArchivo[$flId] ?? 0) + $coste;
        }
    }
}
fclose($fp);

$porNombre = [];
foreach ($auto as $id => $coste) {
    $nombre = $nombres[$id] ?? "fn#{$id}";
    $porNombre[$nombre] = ($porNombre[$nombre] ?? 0) + $coste;
}
arsort($porNombre);
$total = array_sum($porNombre);

printf("Perfil: %s · %.1f MB · %d líneas · coste total %.0f ms\n\n",
    basename($perfil), filesize($perfil) / 1048576, $lineas, $total / 1e5);

if ($filtro === '--archivos') {
    $porNombreArchivo = [];
    foreach ($porArchivo as $id => $coste) {
        $ruta = $flNombres[$id] ?? "fl#{$id}";
        $porNombreArchivo[$ruta] = ($porNombreArchivo[$ruta] ?? 0) + $coste;
    }
    arsort($porNombreArchivo);
    printf("%-90s %12s %8s\n", 'ARCHIVO (coste propio)', 'SELF (ms)', '%');
    foreach (array_slice($porNombreArchivo, 0, 30, true) as $ruta => $coste) {
        printf("%-90s %12.3f %7.1f%%\n", substr($ruta, -90), $coste / 1e5, 100 * $coste / max(1, $total));
    }
    exit(0);
}

if ($filtro !== null) {
    $filtrado = array_filter($porNombre, fn ($k) => stripos($k, $filtro) !== false, ARRAY_FILTER_USE_KEY);
    arsort($filtrado);
    printf("Filtro '%s' → %.3f ms (%.1f%% del total) en %d funciones\n\n", $filtro, array_sum($filtrado) / 1e5, 100 * array_sum($filtrado) / max(1, $total), count($filtrado));
    foreach (array_slice($filtrado, 0, 40, true) as $fn => $coste) {
        printf("%-66s %12.3f %7.1f%%\n", substr($fn, 0, 66), $coste / 1e5, 100 * $coste / max(1, $total));
    }
    exit(0);
}

printf("%-66s %12s %8s\n", 'FUNCIÓN', 'SELF (ms)', '%');
foreach (array_slice($porNombre, 0, 35, true) as $fn => $coste) {
    printf("%-66s %12.3f %7.1f%%\n", substr($fn, 0, 66), $coste / 1e5, 100 * $coste / max(1, $total));
}
