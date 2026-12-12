<?php
// Escape HTML, formato de moneda COP y formato de fechas.

declare(strict_types=1);

namespace LaUnica\Core;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class Formateador
{
    public static function escapar(mixed $valor): string
    {
        return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function monedaCop(mixed $valor): string
    {
        return '$' . number_format((float)$valor, 2, ',', '.') . ' COP';
    }

    public static function esFechaDeHoy(string $fechaHora): bool
    {
        $zona = new DateTimeZone(Entorno::ZONA_HORARIA);
        $hoy = (new DateTimeImmutable('now', $zona))->format('Y-m-d');

        return substr($fechaHora, 0, 10) === $hoy;
    }

    public static function fechaHora(mixed $valor, string $textoVacio = 'Sin fecha registrada'): string
    {
        if (!is_string($valor)) {
            return $textoVacio;
        }

        $texto = trim($valor);
        if ($texto === '') {
            return $textoVacio;
        }

        try {
            $fecha = new DateTimeImmutable($texto);
            return $fecha->format('d/m/Y H:i');
        } catch (Throwable $e) {
            return $texto;
        }
    }
}
