<?php
// Autocargador PSR-4 para las clases del namespace LaUnica.

declare(strict_types=1);

spl_autoload_register(function (string $clase): void {
    $prefijo = 'LaUnica\\';

    if (!str_starts_with($clase, $prefijo)) {
        return;
    }

    $rutaClase = substr($clase, strlen($prefijo));
    $rutaRelativa = str_replace('\\', DIRECTORY_SEPARATOR, $rutaClase);
    $archivo = __DIR__ . DIRECTORY_SEPARATOR . $rutaRelativa . '.php';

    if (is_file($archivo)) {
        require_once $archivo;
    }
});
