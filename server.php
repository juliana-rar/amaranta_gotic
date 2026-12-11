<?php

/**
 * Router del servidor de desarrollo (`php artisan serve`).
 *
 * Laravel usa este archivo si existe en la raíz del proyecto (véase
 * Illuminate\Foundation\Console\ServeCommand::serverCommand). Sirve los
 * archivos estáticos de /public con las cabeceras que por defecto el
 * servidor integrado de PHP no envía:
 *
 *   · Cache-Control  → el navegador no vuelve a descargar admin.js,
 *                      admin.css o turbo.min.js en cada navegación.
 *   · Last-Modified  → revalidación con 304 cuando el archivo cambia.
 *   · Content-Encoding: gzip → admin.css (147 KB) viaja ~25 KB.
 *
 * Los recursos se piden con `?v=filemtime`, así que una caché larga
 * nunca sirve una versión antigua. El resto de respuestas (Laravel)
 * se delegan sin tocar en public/index.php.
 */

$publicPath = getcwd();
$uriPath = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$uriQuery = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_QUERY) ?: '';

/* Sólo archivos reales dentro de /public (nada de rutas escapadas). */
if ($uriPath !== '/' && $uriPath !== '') {
    $file = realpath($publicPath.$uriPath);
    $root = realpath($publicPath);

    if ($file !== false && $root !== false && is_file($file)
        && str_starts_with($file, $root.DIRECTORY_SEPARATOR)
        && $file !== realpath($publicPath.DIRECTORY_SEPARATOR.'index.php')) {
        $staticMimeTypes = [
            'css'  => 'text/css; charset=UTF-8',
            'js'   => 'application/javascript; charset=UTF-8',
            'mjs'  => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'ico'  => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2'=> 'font/woff2',
            'ttf'  => 'font/ttf',
            'txt'  => 'text/plain; charset=UTF-8',
            'xml'  => 'application/xml; charset=UTF-8',
            'pdf'  => 'application/pdf',
        ];

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = $staticMimeTypes[$extension] ?? (function_exists('mime_content_type') ? mime_content_type($file) : null)
            ?: 'application/octet-stream';

        $modified = filemtime($file);
        $size = filesize($file);

        header('Content-Type: '.$mime);
        header('Last-Modified: '.gmdate('D, d M Y H:i:s', $modified).' GMT');
        /* Con `?v=` el nombre cambia al editar el archivo: caché larga.
           Sin versión: caché corta para no congelar imágenes subidas. */
        header('Cache-Control: '.(str_contains($uriQuery, 'v=')
            ? 'public, max-age=31536000, immutable'
            : 'public, max-age=600'));

        $ifModifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? null;
        if ($ifModifiedSince !== null && strtotime($ifModifiedSince) >= $modified) {
            http_response_code(304);
            exit;
        }

        $compressible = str_starts_with($mime, 'text/')
            || in_array($mime, ['application/javascript; charset=UTF-8', 'application/json; charset=UTF-8', 'image/svg+xml', 'application/xml; charset=UTF-8'], true);
        $acceptsGzip = str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');
        $body = file_get_contents($file);

        if ($compressible && $acceptsGzip && $size > 1024 && function_exists('gzencode')) {
            $body = gzencode($body, 6);
            header('Content-Encoding: gzip');
            header('Vary: Accept-Encoding');
        }

        header('Content-Length: '.strlen($body));

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            exit;
        }

        echo $body;
        exit;
    }
}

/* Todo lo demás (rutas de Laravel) pasa tal cual. */
require $publicPath.DIRECTORY_SEPARATOR.'index.php';
