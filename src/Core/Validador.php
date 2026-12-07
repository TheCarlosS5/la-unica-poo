<?php
declare(strict_types=1);

namespace LaUnica\Core;

use DateTimeImmutable;

/**
 * Validación y lectura segura de entradas de formularios y parámetros HTTP.
 */
final class Validador
{
    private const PATRON_PRECIO_DECIMAL = '/^\d{1,8}(?:\.\d{1,2})?$/';

    /**
     * Lee un campo de texto recortado desde un arreglo de entrada ($_POST o $_GET).
     * Devuelve cadena vacía si falta o si recibe un tipo no escalar (por ejemplo, arreglos anidados).
     *
     * @param array<string, mixed> $origen
     */
    public static function leerTexto(array $origen, string $campo): string
    {
        return isset($origen[$campo]) && is_string($origen[$campo]) ? trim($origen[$campo]) : '';
    }

    /**
     * Valida un entero dentro del rango [$minimo, Entorno::ENTERO_MAXIMO].
     */
    public static function entero(mixed $valor, int $minimo = 0): ?int
    {
        if (is_bool($valor) || is_array($valor) || is_object($valor)) {
            return null;
        }

        $numero = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => $minimo, 'max_range' => Entorno::ENTERO_MAXIMO]]
        );

        return $numero === false ? null : (int)$numero;
    }

    /**
     * Valida un identificador o documento numérico positivo dentro de INT de MySQL.
     */
    public static function id(mixed $valor): ?int
    {
        return self::entero($valor, 1);
    }

    /**
     * Verifica fechas reales en formato estricto YYYY-MM-DD.
     */
    public static function fecha(mixed $valor): bool
    {
        if (!is_string($valor) || $valor === '') {
            return false;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }

    /**
     * Cuenta los caracteres de un texto en UTF-8.
     */
    public static function longitud(mixed $valor): int
    {
        return mb_strlen((string)$valor, 'UTF-8');
    }

    /**
     * Valida precios decimales compatibles con DECIMAL(10,2) positivo (hasta 8 enteros y 2 decimales).
     */
    public static function precioDecimal(string $valor): bool
    {
        return preg_match(self::PATRON_PRECIO_DECIMAL, $valor) === 1;
    }
}
