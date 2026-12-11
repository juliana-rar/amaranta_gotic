<?php
$files = glob(__DIR__ . '/../storage/profiling/cachegrind.out.*');
usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
$fh = fopen($files[0], 'r');
$shown = 0;
while (($line = fgets($fh)) !== false) {
    if (str_starts_with($line, 'fn=')) {
        if (preg_match('/^fn=\((\d+)\)(?: (.*))?$/', rtrim($line, "\r\n"), $m) && ! isset($m[2])) {
            var_export($line);
            echo "\n--- hex: ";
            echo bin2hex(substr($line, 0, 120)) . "\n";
            if (++$shown >= 5) break;
        } elseif (! preg_match('/^fn=\((\d+)\)(?: (.*))?$/', rtrim($line, "\r\n"))) {
            echo "NO MATCH: ";
            var_export($line);
            echo "\n";
            if (++$shown >= 5) break;
        }
    }
}
fclose($fh);
