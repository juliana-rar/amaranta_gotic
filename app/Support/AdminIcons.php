<?php

namespace App\Support;

/**
 * Renderizado de los iconos del panel (x-admin.icon).
 *
 * El HTML se construye en PHP puro a partir de app/Support/icon-data.php
 * (generado desde la plantilla original), evitando el coste de crear y renderizar
 * una vista por cada icono: en pantallas como el Calendario hay más de 100.
 *
 * La plantilla resources/views/components/admin/icon.blade.php sigue existiendo
 * como envoltorio para los usos dinámicos (nombres calculados en tiempo de
 * ejecución) y para mantener la compatibilidad con cualquier código existente.
 */
final class AdminIcons
{
    /** Nombre del icono que se pinta cuando el nombre no existe. */
    public const DEFAULT = '__default__';

    /** @var array{prefix: string, suffix: string, inner: array<string, string>}|null */
    private static ?array $data = null;

    /**
     * Cabecera <svg> idéntica a la de la plantilla original.
     */
    public static function header(int|string $size, string $class): string
    {
        $iconClass = trim('adm-icon ' . $class);

        return '<svg class="' . e($iconClass) . '" width="' . e($size) . '" height="' . e($size) . '" viewBox="0 0 24 24" fill="none"'
            . "\n     stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\""
            . "\n     aria-hidden=\"true\" focusable=\"false\">\n    ";
    }

    /**
     * SVG completo de un icono (byte a byte igual al de la plantilla original).
     */
    public static function svg(string|int $name, int|string $size = 20, string $class = ''): string
    {
        $data = self::data();
        $nombre = (string) $name;
        $inner = $data['inner'][$nombre] ?? $data['inner'][self::DEFAULT];

        return self::header($size, $class) . $inner . $data['suffix'];
    }

    /**
     * Nombres disponibles (incluido el caso por defecto).
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_values(array_diff(array_keys(self::data()['inner']), [self::DEFAULT]));
    }

    /**
     * Inlina los <x-admin.icon ...> con atributos literales para que la vista
     * compilada genere el SVG directamente, sin crear un componente por icono.
     *
     * Los iconos con valores dinámicos (p. ej. name="{{ ... }}") se dejan
     * intactos y siguen resolviéndose en tiempo de ejecución.
     */
    public static function precompile(string $template): string
    {
        $pattern = '/<x-admin\.icon\s+(?:[a-zA-Z0-9\-:.]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?\s*)+\/>/';

        return preg_replace_callback($pattern, function (array $m): string {
            $attrs = self::parseAttributes($m[0]);

            if ($attrs === null) {
                return $m[0];
            }

            return sprintf(
                '<?php echo \\App\\Support\\AdminIcons::svg(%s, %s, %s); ?>',
                var_export($attrs['name'], true),
                var_export($attrs['size'], true),
                var_export($attrs['class'], true)
            );
        }, $template);
    }

    /**
     * @return array{name: string, size: int, class: string}|null null si el tag
     *                  usa valores dinámicos o atributos que no conocemos.
     */
    private static function parseAttributes(string $tag): ?array
    {
        $cuerpo = substr($tag, strlen('<x-admin.icon'), -2); // quita '<' inicial y '/>'

        $resultado = ['name' => null, 'size' => 20, 'class' => ''];
        $encontrados = [];
        $offset = 0;

        while (preg_match('/\G\s*([a-zA-Z0-9\-:.]+)\s*=\s*("([^"]*)"|\'([^\']*)\'|[^\s"\'=<>`]+)/', $cuerpo, $m, 0, $offset)) {
            $clave = $m[1];
            $valor = $m[3] !== '' ? $m[3] : ($m[4] ?? '');

            // Valores dinámicos: fuera de la inlinación.
            if (str_contains($valor, '{{') || str_contains($valor, '{!!')) {
                return null;
            }

            $encontrados[$clave] = $valor;
            $offset += strlen($m[0]);
        }

        // Sobran cosas que no sabemos interpretar (atributos sin valor, extra…).
        if (trim(substr($cuerpo, $offset)) !== '' || $encontrados === []) {
            return null;
        }

        $permitidos = ['name', 'size', ':size', 'class', ':class'];
        if (array_diff(array_keys($encontrados), $permitidos) !== []) {
            return null;
        }

        if (! array_key_exists('name', $encontrados)) {
            return null;
        }
        $resultado['name'] = $encontrados['name'];

        foreach (['size', ':size'] as $clave) {
            if (array_key_exists($clave, $encontrados)) {
                if (! preg_match('/^\d+$/', $encontrados[$clave])) {
                    return null;
                }
                $resultado['size'] = (int) $encontrados[$clave];
            }
        }

        foreach (['class', ':class'] as $clave) {
            if (array_key_exists($clave, $encontrados)) {
                $valor = $encontrados[$clave];
                // :class="'foo'" → literal entre comillas simples o dobles.
                if ($clave === ':class' && preg_match('/^([\'"])(.*)\1$/s', $valor, $m)) {
                    $valor = $m[2];
                } elseif ($clave === ':class') {
                    return null;
                }
                $resultado['class'] = $valor;
            }
        }

        return $resultado;
    }

    /**
     * @return array{prefix: string, suffix: string, inner: array<string, string>}
     */
    private static function data(): array
    {
        if (self::$data === null) {
            self::$data = require __DIR__ . '/icon-data.php';
        }

        return self::$data;
    }
}
