<?php
// Constantes globales, zona horaria y URL base de la aplicación.

declare(strict_types=1);

namespace LaUnica\Core;

final class Entorno
{
    public const ZONA_HORARIA = 'America/Bogota';
    public const STOCK_BAJO = 5;
    public const ENTERO_MAXIMO = 2147483647;
    public const RUTA_LOG_ERRORES = __DIR__ . '/../../logs/errores.log';

    public static function inicializar(): void
    {
        date_default_timezone_set(self::ZONA_HORARIA);
    }

    public static function baseUrl(): string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
        $carpetaScript = str_replace('\\', '/', dirname((string)$scriptName));
        $posicionPhp = strpos($carpetaScript, '/php/');

        if ($posicionPhp !== false) {
            $carpetaScript = substr($carpetaScript, 0, $posicionPhp);
        }

        return rtrim($carpetaScript, '/.');
    }
}
