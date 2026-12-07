<?php
declare(strict_types=1);

namespace LaUnica\Core;

/**
 * Constantes globales de entorno, zona horaria y cálculo de URL base sin dependencias de BD.
 */
final class Entorno
{
    public const ZONA_HORARIA = 'America/Bogota';
    public const STOCK_BAJO = 5;
    public const ENTERO_MAXIMO = 2147483647;
    public const RUTA_LOG_ERRORES = __DIR__ . '/../../logs/errores.log';

    /**
     * Configura la zona horaria oficial de la aplicación.
     */
    public static function inicializar(): void
    {
        date_default_timezone_set(self::ZONA_HORARIA);
    }

    /**
     * Determina la ruta base pública de la aplicación a partir de SCRIPT_NAME.
     */
    public static function baseUrl(): string
    {
        $scriptDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
        $base = preg_replace('#/php/[^/]+$#', '', $scriptDir);

        return rtrim((string)$base, '/.');
    }
}
