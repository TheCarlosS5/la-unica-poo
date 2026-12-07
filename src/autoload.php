<?php
/**
 * Autocargador PSR-4 nativo (sin Composer) para el namespace LaUnica\.
 */

declare(strict_types=1);

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'LaUnica\\';
    $longitud = strlen($prefijo);

    if (strncmp($prefijo, $clase, $longitud) !== 0) {
        return;
    }

    $rutaRelativa = str_replace('\\', DIRECTORY_SEPARATOR, substr($clase, $longitud));
    $archivo = __DIR__ . DIRECTORY_SEPARATOR . $rutaRelativa . '.php';

    if (is_file($archivo)) {
        require_once $archivo;
    }
});
