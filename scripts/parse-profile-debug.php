<?php
/** Analiza un cachegrind.out de Xdebug: suma de tiempo propio (self) por función y por archivo. */
$file = $argv[1] ?? null;
if (! $file) {
    $files = glob(__DIR__ . '/../storage/profiling/cachegrind.out.*');
    usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
    $file = $files[0] ?? null;
}
if (! $file) { fwrite(STDERR, "No hay cachegrind\n"); exit(1); }

$fh = fopen($file, 'r');
$self = [];      // fn id => [name, time]
$fileSelf = [];  // fl id => time
$flNames = [];
$fnNames = [];
$currentFn = null;
$currentFl = null;
$skip = 0;
$events = 'Time';

while (($line = fgets($fh)) !== false) {
    $line = rtrim($line, "\r\n");
    if ($skip > 0) { $skip--; continue; }
    if (str_starts_with($line, 'events:')) { $events = trim(substr($line, 7)); continue; }
    if (preg_match('/^fl=\((\d+)\)(?: (.*))?$/', $line, $m)) { $currentFl = (int) $m[1]; $flNames[$currentFl] = $m[2] ?? ''; continue; }
    if (preg_match('/^fn=\((\d+)\)(?: (.*))?$/', $line, $m)) {
        $currentFn = (int) $m[1];
        $fnNames[$currentFn] = $m[2] ?? '';
        $self[$currentFn] = ($self[$currentFn] ?? 0);
        continue;
    }
    if (preg_match('/^cfn=\((\d+)\)(?: (.*))?$/', $line, $m)) { $skip = 2; continue; } // cfn + calls + cost
    if (preg_match('/^(?:\d+|\?) (\d+)/', $line, $m)) {
        $cost = (int) $m[1];
        if ($currentFn !== null) $self[$currentFn] = ($self[$currentFn] ?? 0) + $cost;
        if ($currentFl !== null) $fileSelf[$currentFl] = ($fileSelf[$currentFl] ?? 0) + $cost;
        continue;
    }
}
fclose($fh);

$total = array_sum($self);
printf("Total (unidades %s): %s\n\n", $events, number_format($total));

arsort($self);
echo "== TOP 35 funciones por tiempo propio ==\n";
$i = 0;
foreach ($self as $id => $time) {
    if (++$i > 35) break;
    printf("%6.2f%% %10.1f ms  %s\n", $time / $total * 100, $time / 1e6, $fnNames[$id] ?? "?");
}

echo "\n== Por archivo ==\n";
arsort($fileSelf);
foreach ($fileSelf as $id => $time) {
    if ($time / $total < 0.005) break;
    printf("%6.2f%% %10.1f ms  %s\n", $time / $total * 100, $time / 1e6, $flNames[$id] ?? "?");
}
