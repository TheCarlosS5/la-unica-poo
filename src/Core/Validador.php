<?php
// Validación y lectura segura de datos de formularios y parámetros HTTP.

declare(strict_types=1);

namespace LaUnica\Core;

use DateTimeImmutable;

final class Validador
{
    public static function leerTexto(array $origen, string $campo, string $defecto = ''): string
    {
        if (!isset($origen[$campo]) || !is_string($origen[$campo])) {
            return $defecto;
        }

        $valor = trim($origen[$campo]);
        if ($valor === '') {
            return $defecto;
        }

        return $valor;
    }

    public static function entero(mixed $valor, int $minimo = 0): ?int
    {
        if (is_bool($valor) || is_array($valor) || is_object($valor)) {
            return null;
        }

        $opciones = [
            'options' => [
                'min_range' => $minimo,
                'max_range' => Entorno::ENTERO_MAXIMO,
            ],
        ];

        $numero = filter_var($valor, FILTER_VALIDATE_INT, $opciones);
        if ($numero === false) {
            return null;
        }

        return (int)$numero;
    }

    public static function id(mixed $valor): ?int
    {
        return self::entero($valor, 1);
    }

    public static function fecha(mixed $valor): bool
    {
        if (!is_string($valor) || $valor === '') {
            return false;
        }

        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        if ($fecha === false) {
            return false;
        }

        return $fecha->format('Y-m-d') === $valor;
    }

    public static function longitud(mixed $valor): int
    {
        return mb_strlen((string)$valor, 'UTF-8');
    }

    public static function precioDecimal(string $valor): bool
    {
        return preg_match('/^\d{1,8}(\.\d{1,2})?$/', $valor) === 1;
    }
}
